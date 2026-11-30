<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Store upgrade: adds what checkout, payments, reporting and Google login need.
 * Every column is guarded with hasColumn() so it is safe to run on a database
 * that was already patched by hand.
 */
return new class extends Migration
{
    private function addColumns(string $table, array $columns): void
    {
        foreach ($columns as $name => $definer) {
            if (!Schema::hasColumn($table, $name)) {
                Schema::table($table, function (Blueprint $t) use ($definer) {
                    $definer($t);
                });
            }
        }
    }

    public function up(): void
    {
        // ---------- users ----------
        $this->addColumns('users', [
            'google_id'     => fn (Blueprint $t) => $t->string('google_id')->nullable()->index(),
            'phone'         => fn (Blueprint $t) => $t->string('phone', 50)->nullable(),
            'is_active'     => fn (Blueprint $t) => $t->boolean('is_active')->default(true),
            'last_login_at' => fn (Blueprint $t) => $t->timestamp('last_login_at')->nullable(),
        ]);

        // ---------- orders ----------
        $this->addColumns('orders', [
            'order_number'   => fn (Blueprint $t) => $t->string('order_number', 40)->nullable()->unique(),
            'name'           => fn (Blueprint $t) => $t->string('name')->nullable(),
            'email'          => fn (Blueprint $t) => $t->string('email')->nullable(),
            'phone'          => fn (Blueprint $t) => $t->string('phone', 50)->nullable(),
            'address'        => fn (Blueprint $t) => $t->string('address')->nullable(),
            'city'           => fn (Blueprint $t) => $t->string('city')->nullable(),
            'state'          => fn (Blueprint $t) => $t->string('state')->nullable(),
            'country'        => fn (Blueprint $t) => $t->string('country')->nullable(),
            'postal_code'    => fn (Blueprint $t) => $t->string('postal_code', 30)->nullable(),
            'notes'          => fn (Blueprint $t) => $t->text('notes')->nullable(),
            'subtotal'       => fn (Blueprint $t) => $t->decimal('subtotal', 12, 2)->default(0),
            'discount'       => fn (Blueprint $t) => $t->decimal('discount', 12, 2)->default(0),
            'tax'            => fn (Blueprint $t) => $t->decimal('tax', 12, 2)->default(0),
            'currency'       => fn (Blueprint $t) => $t->string('currency', 10)->nullable(),
            'payment_method' => fn (Blueprint $t) => $t->string('payment_method', 40)->nullable(),
            'payment_status' => fn (Blueprint $t) => $t->string('payment_status', 20)->default('unpaid')->index(),
            'paid_at'        => fn (Blueprint $t) => $t->timestamp('paid_at')->nullable(),
            'stock_restored' => fn (Blueprint $t) => $t->boolean('stock_restored')->default(false),
        ]);

        // ---------- order_items ----------
        $this->addColumns('order_items', [
            'product_name' => fn (Blueprint $t) => $t->string('product_name')->nullable(),
            'sku'          => fn (Blueprint $t) => $t->string('sku')->nullable(),
            'cost_price'   => fn (Blueprint $t) => $t->decimal('cost_price', 12, 2)->nullable(),
        ]);

        // ---------- payments ----------
        if (!Schema::hasTable('payments')) {
            Schema::create('payments', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('order_id');
                $t->unsignedBigInteger('customer_id')->nullable();
                $t->string('payment_method');
                $t->string('transaction_id')->nullable();
                $t->decimal('amount', 12, 2);
                $t->string('currency')->default('NGN');
                $t->string('status')->default('pending');
                $t->timestamps();
                $t->foreign('order_id')->references('id')->on('orders')->onDelete('cascade');
            });
        } elseif (DB::getDriverName() === 'mysql') {
            // Older installs created customer_id as NOT NULL with an FK to customers.
            try { DB::statement('ALTER TABLE payments MODIFY customer_id BIGINT UNSIGNED NULL'); } catch (\Throwable $e) {}
        }
        $this->addColumns('payments', [
            'user_id'          => fn (Blueprint $t) => $t->unsignedBigInteger('user_id')->nullable()->index(),
            'reference'        => fn (Blueprint $t) => $t->string('reference', 100)->nullable()->unique(),
            'channel'          => fn (Blueprint $t) => $t->string('channel', 50)->nullable(),
            'gateway_response' => fn (Blueprint $t) => $t->text('gateway_response')->nullable(),
            'paid_at'          => fn (Blueprint $t) => $t->timestamp('paid_at')->nullable(),
        ]);

        // ---------- categories: slug for clean shop filters ----------
        $this->addColumns('categories', [
            'slug' => fn (Blueprint $t) => $t->string('slug')->nullable()->index(),
        ]);
        foreach (DB::table('categories')->whereNull('slug')->get(['id', 'name']) as $c) {
            DB::table('categories')->where('id', $c->id)->update(['slug' => Str::slug($c->name) ?: 'category-' . $c->id]);
        }

        // ---------- products: cost price for profit reporting ----------
        $this->addColumns('products', [
            'cost_price' => fn (Blueprint $t) => $t->decimal('cost_price', 12, 2)->nullable(),
        ]);

        // ---------- settings ----------
        if (!Schema::hasTable('settings')) {
            Schema::create('settings', function (Blueprint $t) {
                $t->id();
                $t->string('key')->unique();
                $t->text('value')->nullable();
                $t->timestamps();
            });
        }

        // ---------- order status history ----------
        if (!Schema::hasTable('order_status_histories')) {
            Schema::create('order_status_histories', function (Blueprint $t) {
                $t->id();
                $t->foreignId('order_id')->constrained()->onDelete('cascade');
                $t->string('status', 30);
                $t->string('note')->nullable();
                $t->unsignedBigInteger('user_id')->nullable();
                $t->timestamps();
            });
        }

        // ---------- backfill existing orders ----------
        $orders = DB::table('orders')->whereNull('order_number')->get(['id', 'created_at', 'total', 'shipping', 'status']);
        foreach ($orders as $o) {
            $date = $o->created_at ? date('ymd', strtotime($o->created_at)) : date('ymd');
            $sub  = (float) $o->total - (float) $o->shipping;
            $paid = in_array($o->status, ['completed', 'delivered', 'shipped'], true);
            DB::table('orders')->where('id', $o->id)->update([
                'order_number'   => 'LL-' . $date . '-' . str_pad((string) $o->id, 5, '0', STR_PAD_LEFT),
                'subtotal'       => max($sub, 0),
                'payment_status' => $paid ? 'paid' : 'unpaid',
            ]);
        }
        if (Schema::hasColumn('order_items', 'product_name')) {
            $items = DB::table('order_items')
                ->join('products', 'products.id', '=', 'order_items.product_id')
                ->whereNull('order_items.product_name')
                ->get(['order_items.id', 'products.name', 'products.sku']);
            foreach ($items as $i) {
                DB::table('order_items')->where('id', $i->id)->update(['product_name' => $i->name, 'sku' => $i->sku]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_histories');
        Schema::dropIfExists('settings');
    }
};
