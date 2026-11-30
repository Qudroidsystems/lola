<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Sales figures. "Revenue" always means PAID orders that were not cancelled,
 * failed or refunded — so the numbers match money actually received.
 */
class ReportService
{
    public static function range(?string $preset, ?string $from = null, ?string $to = null): array
    {
        $now = Carbon::now();
        return match ($preset) {
            'today'      => [$now->copy()->startOfDay(), $now->copy()->endOfDay(), 'Today'],
            'yesterday'  => [$now->copy()->subDay()->startOfDay(), $now->copy()->subDay()->endOfDay(), 'Yesterday'],
            '7d'         => [$now->copy()->subDays(6)->startOfDay(), $now->copy()->endOfDay(), 'Last 7 days'],
            'this_month' => [$now->copy()->startOfMonth(), $now->copy()->endOfDay(), 'This month'],
            'last_month' => [$now->copy()->subMonthNoOverflow()->startOfMonth(), $now->copy()->subMonthNoOverflow()->endOfMonth(), 'Last month'],
            '90d'        => [$now->copy()->subDays(89)->startOfDay(), $now->copy()->endOfDay(), 'Last 90 days'],
            '12m'        => [$now->copy()->subMonths(11)->startOfMonth(), $now->copy()->endOfDay(), 'Last 12 months'],
            'year'       => [$now->copy()->startOfYear(), $now->copy()->endOfDay(), 'This year'],
            'custom'     => [
                Carbon::parse($from ?: $now->copy()->subDays(29))->startOfDay(),
                Carbon::parse($to ?: $now)->endOfDay(),
                'Custom range',
            ],
            default      => [$now->copy()->subDays(29)->startOfDay(), $now->copy()->endOfDay(), 'Last 30 days'],
        };
    }

    public function revenueQuery(Carbon $from, Carbon $to)
    {
        return Order::query()->revenue()->whereBetween(DB::raw('COALESCE(paid_at, created_at)'), [$from, $to]);
    }

    /** Headline numbers for a period, with % change vs the previous period of equal length. */
    public function summary(Carbon $from, Carbon $to): array
    {
        $days = max(1, $from->diffInDays($to) + 1);
        $prevFrom = $from->copy()->subDays($days);
        $prevTo = $from->copy()->subSecond();

        $calc = function (Carbon $a, Carbon $b) {
            $paid = $this->revenueQuery($a, $b);
            $revenue = (float) (clone $paid)->sum('total');
            $paidCount = (int) (clone $paid)->count();
            $orders = (int) Order::whereBetween('created_at', [$a, $b])->count();
            $items = (int) OrderItem::whereIn('order_id', (clone $paid)->select('id'))->sum('quantity');
            $customers = (int) User::customers()->whereBetween('created_at', [$a, $b])->count();
            return [
                'revenue'     => $revenue,
                'orders'      => $orders,
                'paid_orders' => $paidCount,
                'aov'         => $paidCount ? $revenue / $paidCount : 0,
                'items'       => $items,
                'customers'   => $customers,
            ];
        };

        $cur = $calc($from, $to);
        $prev = $calc($prevFrom, $prevTo);

        $change = [];
        foreach ($cur as $k => $v) {
            $p = $prev[$k];
            $change[$k] = $p > 0 ? round((($v - $p) / $p) * 100, 1) : ($v > 0 ? 100.0 : 0.0);
        }

        return ['current' => $cur, 'previous' => $prev, 'change' => $change];
    }

    /**
     * Revenue + order count per bucket (day, or month for ranges over ~3 months).
     */
    public function series(Carbon $from, Carbon $to): array
    {
        $monthly = $from->diffInDays($to) > 92;
        $fmtKey = $monthly ? 'Y-m' : 'Y-m-d';
        $fmtLabel = $monthly ? 'M Y' : 'd M';

        $buckets = [];
        $period = $monthly
            ? CarbonPeriod::create($from->copy()->startOfMonth(), '1 month', $to)
            : CarbonPeriod::create($from->copy()->startOfDay(), '1 day', $to);
        foreach ($period as $d) {
            $buckets[$d->format($fmtKey)] = ['label' => $d->format($fmtLabel), 'revenue' => 0.0, 'orders' => 0, 'paid' => 0];
        }

        $paid = $this->revenueQuery($from, $to)->get(['total', 'paid_at', 'created_at']);
        foreach ($paid as $o) {
            $k = ($o->paid_at ?? $o->created_at)->format($fmtKey);
            if (isset($buckets[$k])) {
                $buckets[$k]['revenue'] += (float) $o->total;
                $buckets[$k]['paid']++;
            }
        }
        $all = Order::whereBetween('created_at', [$from, $to])->get(['created_at']);
        foreach ($all as $o) {
            $k = $o->created_at->format($fmtKey);
            if (isset($buckets[$k])) {
                $buckets[$k]['orders']++;
            }
        }

        return [
            'labels'  => array_column($buckets, 'label'),
            'revenue' => array_map(fn ($b) => round($b['revenue'], 2), array_values($buckets)),
            'orders'  => array_column($buckets, 'orders'),
            'paid'    => array_column($buckets, 'paid'),
            'monthly' => $monthly,
        ];
    }

    public function topProducts(Carbon $from, Carbon $to, int $limit = 5): Collection
    {
        return OrderItem::query()
            ->whereIn('order_id', $this->revenueQuery($from, $to)->select('id'))
            ->select('product_id', DB::raw('MAX(product_name) as product_name'), DB::raw('SUM(quantity) as qty'), DB::raw('SUM(quantity * price) as revenue'))
            ->groupBy('product_id')
            ->orderByDesc('revenue')
            ->limit($limit)
            ->with('product:id,name,thumbnail,stock')
            ->get();
    }

    public function salesByCategory(Carbon $from, Carbon $to): array
    {
        $rows = DB::table('order_items')
            ->join('product_category', 'product_category.product_id', '=', 'order_items.product_id')
            ->join('categories', 'categories.id', '=', 'product_category.category_id')
            ->whereIn('order_items.order_id', $this->revenueQuery($from, $to)->select('id'))
            ->groupBy('categories.name')
            ->orderByDesc('total')
            ->get(['categories.name', DB::raw('SUM(order_items.quantity * order_items.price) as total')]);

        return ['labels' => $rows->pluck('name')->all(), 'values' => $rows->pluck('total')->map(fn ($v) => round((float) $v, 2))->all()];
    }

    public function byPaymentMethod(Carbon $from, Carbon $to): Collection
    {
        return $this->revenueQuery($from, $to)
            ->select('payment_method', DB::raw('COUNT(*) as orders'), DB::raw('SUM(total) as revenue'))
            ->groupBy('payment_method')
            ->orderByDesc('revenue')
            ->get();
    }

    public function statusBreakdown(Carbon $from, Carbon $to): Collection
    {
        return Order::whereBetween('created_at', [$from, $to])
            ->select('status', DB::raw('COUNT(*) as c'))
            ->groupBy('status')
            ->pluck('c', 'status');
    }

    /** Gross profit where cost prices are known. */
    public function profit(Carbon $from, Carbon $to): ?float
    {
        $row = OrderItem::query()
            ->whereIn('order_id', $this->revenueQuery($from, $to)->select('id'))
            ->whereNotNull('cost_price')
            ->selectRaw('SUM(quantity * (price - cost_price)) as p, COUNT(*) as n')
            ->first();
        return $row && $row->n ? round((float) $row->p, 2) : null;
    }
}
