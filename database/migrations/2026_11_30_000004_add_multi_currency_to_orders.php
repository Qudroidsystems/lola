<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Multi-currency: order amounts stay in the store's BASE currency (so reports
 * add up), and we also keep what the shopper was charged and at which rate.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            if (!Schema::hasColumn('orders', 'base_currency')) {
                $t->string('base_currency', 10)->nullable();
            }
            if (!Schema::hasColumn('orders', 'exchange_rate')) {
                $t->decimal('exchange_rate', 20, 8)->default(1);   // base units per 1 unit of `currency`
            }
            if (!Schema::hasColumn('orders', 'charged_total')) {
                $t->decimal('charged_total', 15, 2)->nullable();   // amount in `currency`
            }
        });

        Schema::table('payments', function (Blueprint $t) {
            if (!Schema::hasColumn('payments', 'base_amount')) {
                $t->decimal('base_amount', 15, 2)->nullable();
            }
        });

        // Existing orders were placed in the store currency.
        DB::table('orders')->whereNull('base_currency')->update([
            'base_currency' => DB::raw('COALESCE(currency, \'NGN\')'),
            'exchange_rate' => 1,
            'charged_total' => DB::raw('total'),
        ]);
        DB::table('payments')->whereNull('base_amount')->update(['base_amount' => DB::raw('amount')]);
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            foreach (['base_currency', 'exchange_rate', 'charged_total'] as $c) {
                if (Schema::hasColumn('orders', $c)) {
                    $t->dropColumn($c);
                }
            }
        });
        if (Schema::hasColumn('payments', 'base_amount')) {
            Schema::table('payments', fn (Blueprint $t) => $t->dropColumn('base_amount'));
        }
    }
};
