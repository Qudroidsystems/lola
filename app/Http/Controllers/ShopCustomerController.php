<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;

/** Registered shoppers (users without staff roles). */
class ShopCustomerController extends Controller
{
    public function index(Request $request)
    {
        $q = User::customers()
            ->withCount('orders')
            ->withSum(['orders as spent' => fn ($o) => $o->revenue()], 'total')
            ->withMax('orders as last_order_at', 'created_at');

        if ($request->filled('q')) {
            $term = '%' . trim($request->q) . '%';
            $q->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('email', 'like', $term)->orWhere('phone', 'like', $term));
        }
        if ($request->query('filter') === 'buyers') {
            $q->has('orders');
        } elseif ($request->query('filter') === 'google') {
            $q->whereNotNull('google_id');
        }

        match ($request->query('sort', 'newest')) {
            'spent'  => $q->orderByDesc('spent'),
            'orders' => $q->orderByDesc('orders_count'),
            'name'   => $q->orderBy('name'),
            default  => $q->latest(),
        };

        $customers = $q->paginate(20)->withQueryString();
        $stats = [
            'total'      => User::customers()->count(),
            'this_month' => User::customers()->where('created_at', '>=', now()->startOfMonth())->count(),
            'buyers'     => User::customers()->has('orders')->count(),
            'google'     => User::customers()->whereNotNull('google_id')->count(),
        ];

        return view('shop-customers.index', compact('customers', 'stats'));
    }

    public function show(User $user)
    {
        abort_if($user->isStaff(), 404);
        $orders = $user->orders()->withCount('items')->latest()->paginate(15);
        $stats = [
            'orders' => $user->orders()->count(),
            'spent'  => (float) $user->orders()->revenue()->sum('total'),
            'aov'    => (float) $user->orders()->revenue()->avg('total'),
            'last'   => $user->orders()->latest()->value('created_at'),
        ];
        $billing = $user->billingAddress;
        return view('shop-customers.show', compact('user', 'orders', 'stats', 'billing'));
    }

    public function toggle(User $user)
    {
        abort_if($user->isStaff(), 404);
        $user->forceFill(['is_active' => !$user->is_active])->save();
        return back()->with('success', $user->is_active ? 'Customer re-activated.' : 'Customer deactivated — they can no longer sign in.');
    }
}
