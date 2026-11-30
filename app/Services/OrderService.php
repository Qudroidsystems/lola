<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Stock;
use App\Models\User;
use App\Support\Store;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class OrderService
{
    public function __construct(private CartService $cart)
    {
    }

    /**
     * Turn the current cart into an order. Stock is checked and reserved
     * inside a transaction with row locks so two shoppers can't buy the last item.
     *
     * @throws \RuntimeException
     */
    public function placeFromCart(User $user, array $customer, string $paymentMethod): Order
    {
        $lines = $this->cart->lines();
        if ($lines->isEmpty()) {
            throw new \RuntimeException('Your cart is empty.');
        }

        return DB::transaction(function () use ($user, $customer, $paymentMethod, $lines) {
            $products = Product::whereIn('id', $lines->pluck('product_id'))->lockForUpdate()->get()->keyBy('id');

            $subtotal = 0;
            $items = [];
            foreach ($lines as $line) {
                $product = $products[$line->product_id] ?? null;
                if (!$product || !$product->is_published) {
                    throw new \RuntimeException(($line->product->name ?? 'A product') . ' is no longer available.');
                }
                if ((int) $product->stock < $line->quantity) {
                    throw new \RuntimeException("Only {$product->stock} of {$product->name} left in stock. Please update your cart.");
                }
                $price = $product->price; // always re-priced from the database
                $subtotal += $price * $line->quantity;
                $items[] = [
                    'product'  => $product,
                    'quantity' => $line->quantity,
                    'price'    => $price,
                ];
            }

            $subtotal = round($subtotal, 2);
            $shipping = Store::shippingFor($subtotal);
            $tax = round($subtotal * Store::taxRate() / 100, 2);
            $total = round($subtotal + $shipping + $tax, 2);

            // Shopper pays in the currency they are browsing in, at today's rate (frozen on the order).
            $currency = Store::displayCurrency();

            $order = Order::create([
                'user_id'        => $user->id,
                'subtotal'       => $subtotal,
                'shipping'       => $shipping,
                'tax'            => $tax,
                'discount'       => 0,
                'total'          => $total,
                'currency'       => $currency,
                'base_currency'  => Store::currency(),
                'exchange_rate'  => Store::rate($currency),
                'charged_total'  => Store::convert($total, $currency),
                'status'         => 'pending',
                'payment_status' => in_array($paymentMethod, ['paystack', 'stripe'], true) ? 'pending' : 'unpaid',
                'payment_method' => $paymentMethod,
                'name'           => $customer['name'],
                'email'          => $customer['email'],
                'phone'          => $customer['phone'],
                'address'        => $customer['address'] ?? null,
                'city'           => $customer['city'] ?? null,
                'state'          => $customer['state'] ?? null,
                'country'        => $customer['country'] ?? null,
                'postal_code'    => $customer['postal_code'] ?? null,
                'notes'          => $customer['notes'] ?? null,
            ]);

            foreach ($items as $item) {
                /** @var Product $product */
                $product = $item['product'];
                $order->items()->create([
                    'product_id'   => $product->id,
                    'product_name' => $product->name,
                    'sku'          => $product->sku,
                    'quantity'     => $item['quantity'],
                    'price'        => $item['price'],
                    'cost_price'   => $product->cost_price,
                ]);
                $product->decrement('stock', $item['quantity']);
                $this->logStock($product->id, -$item['quantity'], 'Reduction', 'Order ' . $order->order_number, $user->id);
            }

            $this->history($order, 'pending', 'Order placed by customer', $user->id);
            $this->cart->clear();

            return $order->fresh(['items']);
        });
    }

    /**
     * In-store (POS) sale: priced from the database, stock deducted, paid immediately.
     *
     * @param array<int, array{product_id:int, quantity:int}> $lines
     * @throws \RuntimeException
     */
    public function placePos(User $cashier, array $lines, array $customer, string $channel, float $discount = 0): Order
    {
        return DB::transaction(function () use ($cashier, $lines, $customer, $channel, $discount) {
            $wanted = collect($lines)->groupBy('product_id')->map(fn ($g) => (int) $g->sum('quantity'))->filter(fn ($q) => $q > 0);
            if ($wanted->isEmpty()) {
                throw new \RuntimeException('Add at least one product.');
            }
            $products = Product::whereIn('id', $wanted->keys())->lockForUpdate()->get()->keyBy('id');

            $subtotal = 0;
            foreach ($wanted as $id => $qty) {
                $p = $products[$id] ?? null;
                if (!$p) {
                    throw new \RuntimeException('A product in the sale no longer exists.');
                }
                if ((int) $p->stock < $qty) {
                    throw new \RuntimeException("Only {$p->stock} of {$p->name} in stock.");
                }
                $subtotal += $p->price * $qty;
            }
            $subtotal = round($subtotal, 2);
            $discount = round(min(max($discount, 0), $subtotal), 2);
            $tax = round(($subtotal - $discount) * Store::taxRate() / 100, 2);
            $total = round($subtotal - $discount + $tax, 2);

            $order = Order::create([
                'user_id'        => $cashier->id,
                'subtotal'       => $subtotal,
                'discount'       => $discount,
                'tax'            => $tax,
                'shipping'       => 0,
                'total'          => $total,
                'currency'       => Store::currency(),
                'base_currency'  => Store::currency(),
                'exchange_rate'  => 1,
                'charged_total'  => $total,
                'status'         => 'completed',
                'payment_status' => 'paid',
                'payment_method' => 'pos',
                'paid_at'        => now(),
                'name'           => ($customer['name'] ?? null) ?: 'Walk-in customer',
                'email'          => $customer['email'] ?? null,
                'phone'          => $customer['phone'] ?? null,
                'notes'          => $customer['notes'] ?? null,
            ]);

            foreach ($wanted as $id => $qty) {
                $p = $products[$id];
                $order->items()->create([
                    'product_id' => $p->id, 'product_name' => $p->name, 'sku' => $p->sku,
                    'quantity' => $qty, 'price' => $p->price, 'cost_price' => $p->cost_price,
                ]);
                $p->decrement('stock', $qty);
                $this->logStock($p->id, -$qty, 'Reduction', 'POS sale ' . $order->order_number, $cashier->id);
            }

            Payment::create([
                'order_id' => $order->id, 'user_id' => $cashier->id, 'payment_method' => 'pos',
                'reference' => 'POS-' . $order->id . '-' . now()->format('His'), 'amount' => $total, 'base_amount' => $total,
                'currency' => Store::currency(), 'status' => 'success', 'channel' => $channel, 'paid_at' => now(),
            ]);
            $this->history($order, 'completed', 'In-store sale (' . $channel . ')', $cashier->id);

            return $order;
        });
    }

    /**
     * Mark an order paid. Safe to call more than once (callback + webhook).
     */
    public function markPaid(Order $order, array $payment): Order
    {
        return DB::transaction(function () use ($order, $payment) {
            $order = Order::whereKey($order->id)->lockForUpdate()->first();

            $record = null;
            if (!empty($payment['reference'])) {
                $record = Payment::where('reference', $payment['reference'])->first();
            }
            $record ??= new Payment(['order_id' => $order->id, 'reference' => $payment['reference'] ?? null]);
            $record->fill([
                'order_id'         => $order->id,
                'user_id'          => $order->user_id,
                'payment_method'   => $payment['method'] ?? $order->payment_method,
                'transaction_id'   => $payment['transaction_id'] ?? $record->transaction_id,
                'amount'           => $payment['amount'] ?? $order->chargeAmount(),
                'base_amount'      => $order->total,
                'currency'         => $payment['currency'] ?? $order->charge_currency,
                'status'           => 'success',
                'channel'          => $payment['channel'] ?? $record->channel,
                'gateway_response' => isset($payment['raw']) ? json_encode($payment['raw']) : $record->gateway_response,
                'paid_at'          => $record->paid_at ?? now(),
            ])->save();

            if ($order->isPaid()) {
                return $order;
            }

            // If the order had been cancelled (e.g. late payment), take the stock back out.
            if ($order->stock_restored) {
                $this->reserveStock($order);
            }

            $order->forceFill([
                'payment_status' => 'paid',
                'paid_at'        => now(),
                'status'         => in_array($order->status, ['pending', 'failed', 'cancelled'], true) ? 'processing' : $order->status,
                'payment_intent' => $payment['reference'] ?? $order->payment_intent,
            ])->save();

            $this->history($order, $order->status, 'Payment confirmed via ' . ($record->method_label ?? 'gateway'));
            Log::info('Order paid', ['order' => $order->order_number, 'reference' => $payment['reference'] ?? null]);

            return $order;
        });
    }

    public function markPaymentFailed(Order $order, ?string $reference, string $reason = 'Payment failed'): void
    {
        if ($reference) {
            Payment::where('reference', $reference)->where('status', '!=', 'success')
                ->update(['status' => 'failed', 'gateway_response' => $reason]);
        }
        if (!$order->isPaid()) {
            $order->forceFill(['payment_status' => 'failed'])->save();
            $this->history($order, $order->status, $reason);
        }
    }

    /**
     * Change fulfilment status, returning or re-reserving stock as needed.
     */
    public function changeStatus(Order $order, string $status, ?string $note = null, ?int $userId = null): Order
    {
        return DB::transaction(function () use ($order, $status, $note, $userId) {
            $order = Order::whereKey($order->id)->lockForUpdate()->first();
            if ($order->status === $status) {
                return $order;
            }

            $releasing = in_array($status, Order::RELEASED_STATUSES, true);
            if ($releasing && !$order->stock_restored) {
                $this->restoreStock($order);
            } elseif (!$releasing && $order->stock_restored) {
                $this->reserveStock($order);
            }

            $order->status = $status;
            if ($status === 'refunded' && $order->payment_status === 'paid') {
                $order->payment_status = 'refunded';
            }
            $order->save();

            $this->history($order, $status, $note, $userId);
            return $order;
        });
    }

    private function restoreStock(Order $order): void
    {
        foreach ($order->items as $item) {
            if ($item->product_id && Product::whereKey($item->product_id)->exists()) {
                Product::whereKey($item->product_id)->increment('stock', $item->quantity);
                $this->logStock($item->product_id, $item->quantity, 'Addition', 'Released from order ' . $order->order_number);
            }
        }
        $order->stock_restored = true;
        $order->save();
    }

    private function reserveStock(Order $order): void
    {
        foreach ($order->items as $item) {
            $product = Product::whereKey($item->product_id)->lockForUpdate()->first();
            if (!$product) {
                continue;
            }
            if ((int) $product->stock < $item->quantity) {
                throw new \RuntimeException("Not enough stock of {$product->name} to re-open this order (only {$product->stock} left).");
            }
            $product->decrement('stock', $item->quantity);
            $this->logStock($product->id, -$item->quantity, 'Reduction', 'Re-reserved for order ' . $order->order_number);
        }
        $order->stock_restored = false;
        $order->save();
    }

    public function history(Order $order, string $status, ?string $note = null, ?int $userId = null): void
    {
        if (Schema::hasTable('order_status_histories')) {
            OrderStatusHistory::create([
                'order_id' => $order->id,
                'status'   => $status,
                'note'     => $note,
                'user_id'  => $userId ?? auth()->id(),
            ]);
        }
    }

    private function logStock(int $productId, int $qty, string $type, string $reason, ?int $userId = null): void
    {
        try {
            Stock::create([
                'product_id' => $productId,
                'quantity'   => $qty,
                'type'       => $type,
                'reason'     => $reason,
                'user_id'    => $userId ?? auth()->id(),
            ]);
        } catch (\Throwable $e) {
            // stock log is informational only
        }
    }
}
