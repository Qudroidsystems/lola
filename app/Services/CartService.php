<?php

namespace App\Services;

use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use App\Support\Store;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

/**
 * One cart API for guests (session) and signed-in customers (cart_items table).
 * Lines are always identified by product id.
 */
class CartService
{
    public const SESSION_KEY = 'guest_cart';

    private ?Collection $cache = null;

    private function user(): ?User
    {
        return Auth::user();
    }

    /** @return array<int,int> product_id => quantity */
    private function guestRaw(): array
    {
        return array_filter((array) Session::get(self::SESSION_KEY, []), fn ($q) => (int) $q > 0);
    }

    private function saveGuestRaw(array $raw): void
    {
        Session::put(self::SESSION_KEY, $raw);
        $this->cache = null;
    }

    /**
     * Cart lines: objects with product, product_id, quantity, price, line_total.
     */
    public function lines(): Collection
    {
        if ($this->cache !== null) {
            return $this->cache;
        }

        if ($user = $this->user()) {
            $rows = CartItem::with('product')->where('user_id', $user->id)->get();
            $pairs = $rows->mapWithKeys(fn ($r) => [$r->product_id => (int) $r->quantity])->all();
            $products = $rows->pluck('product', 'product_id');
        } else {
            $pairs = $this->guestRaw();
            $products = Product::whereIn('id', array_keys($pairs))->get()->keyBy('id');
        }

        $lines = collect();
        foreach ($pairs as $productId => $qty) {
            $product = $products[$productId] ?? null;
            if (!$product) {
                continue; // product was deleted
            }
            $price = $product->price;
            $lines->push((object) [
                'product_id' => (int) $productId,
                'product'    => $product,
                'quantity'   => (int) $qty,
                'price'      => $price,
                'line_total' => round($price * (int) $qty, 2),
                'in_stock'   => $product->inStock((int) $qty),
            ]);
        }

        return $this->cache = $lines;
    }

    public function count(): int
    {
        return (int) $this->lines()->sum('quantity');
    }

    public function isEmpty(): bool
    {
        return $this->lines()->isEmpty();
    }

    public function quantityOf(int $productId): int
    {
        return (int) optional($this->lines()->firstWhere('product_id', $productId))->quantity;
    }

    /**
     * Add qty of a product. Returns the quantity now in the cart.
     * @throws \RuntimeException when the product cannot be bought
     */
    public function add(Product $product, int $qty = 1): int
    {
        $qty = max(1, $qty);
        if (!$product->is_published) {
            throw new \RuntimeException('This product is not available.');
        }
        $current = $this->quantityOf($product->id);
        $wanted = $current + $qty;
        if ((int) $product->stock <= 0) {
            throw new \RuntimeException("{$product->name} is out of stock.");
        }
        if ($wanted > (int) $product->stock) {
            throw new \RuntimeException("Only {$product->stock} of {$product->name} available" . ($current ? " (you already have {$current} in your cart)." : '.'));
        }
        $this->setQuantity($product->id, $wanted);
        return $wanted;
    }

    /**
     * Set an exact quantity (0 removes the line). Returns the quantity stored.
     * @throws \RuntimeException when not enough stock
     */
    public function update(int $productId, int $qty): int
    {
        if ($qty <= 0) {
            $this->remove($productId);
            return 0;
        }
        $product = Product::findOrFail($productId);
        if ($qty > (int) $product->stock) {
            throw new \RuntimeException("Only {$product->stock} of {$product->name} available.");
        }
        $this->setQuantity($productId, $qty);
        return $qty;
    }

    private function setQuantity(int $productId, int $qty): void
    {
        if ($user = $this->user()) {
            CartItem::updateOrCreate(
                ['user_id' => $user->id, 'product_id' => $productId],
                ['quantity' => $qty]
            );
        } else {
            $raw = $this->guestRaw();
            $raw[$productId] = $qty;
            $this->saveGuestRaw($raw);
        }
        $this->cache = null;
    }

    public function remove(int $productId): void
    {
        if ($user = $this->user()) {
            CartItem::where('user_id', $user->id)->where('product_id', $productId)->delete();
        } else {
            $raw = $this->guestRaw();
            unset($raw[$productId]);
            $this->saveGuestRaw($raw);
        }
        $this->cache = null;
    }

    public function clear(): void
    {
        if ($user = $this->user()) {
            CartItem::where('user_id', $user->id)->delete();
        }
        Session::forget(self::SESSION_KEY);
        $this->cache = null;
    }

    /**
     * Move the guest session cart into the user's saved cart (called on login).
     */
    public function mergeGuestInto(User $user): void
    {
        $raw = $this->guestRaw();
        if (!$raw) {
            return;
        }
        $products = Product::whereIn('id', array_keys($raw))->get()->keyBy('id');
        foreach ($raw as $productId => $qty) {
            $product = $products[$productId] ?? null;
            if (!$product) {
                continue;
            }
            $existing = CartItem::where('user_id', $user->id)->where('product_id', $productId)->first();
            $newQty = min(((int) optional($existing)->quantity) + (int) $qty, max((int) $product->stock, 0));
            if ($newQty <= 0) {
                continue;
            }
            CartItem::updateOrCreate(['user_id' => $user->id, 'product_id' => $productId], ['quantity' => $newQty]);
        }
        Session::forget(self::SESSION_KEY);
        $this->cache = null;
    }

    /**
     * Fix lines that no longer have enough stock. Returns human messages for what changed.
     */
    public function reconcileStock(): array
    {
        $messages = [];
        foreach ($this->lines() as $line) {
            $stock = (int) $line->product->stock;
            if (!$line->product->is_published || $stock <= 0) {
                $this->remove($line->product_id);
                $messages[] = "{$line->product->name} is no longer available and was removed from your cart.";
            } elseif ($line->quantity > $stock) {
                $this->setQuantity($line->product_id, $stock);
                $messages[] = "Only {$stock} of {$line->product->name} left — we updated your cart.";
            }
        }
        $this->cache = null;
        return $messages;
    }

    public function subtotal(): float
    {
        return round((float) $this->lines()->sum('line_total'), 2);
    }

    /** @return array{subtotal: float, shipping: float, tax: float, discount: float, total: float} */
    public function totals(): array
    {
        $subtotal = $this->subtotal();
        $shipping = Store::shippingFor($subtotal);
        $tax = round($subtotal * Store::taxRate() / 100, 2);
        return [
            'subtotal' => $subtotal,
            'shipping' => $shipping,
            'tax'      => $tax,
            'discount' => 0.0,
            'total'    => round($subtotal + $shipping + $tax, 2),
        ];
    }

    public function forget(): void
    {
        $this->cache = null;
    }
}
