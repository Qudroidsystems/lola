<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('login_activities')) {
            Schema::create('login_activities', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('user_id')->nullable()->index();
                $t->string('email')->nullable()->index();
                $t->string('area', 10);              // shop | admin
                $t->string('account', 10)->nullable(); // customer | admin
                $t->string('method', 10)->default('password'); // password | google
                $t->string('status', 10);            // success | failed | blocked | logout
                $t->string('note')->nullable();
                $t->string('ip', 45)->nullable();
                $t->string('user_agent')->nullable();
                $t->timestamp('created_at')->nullable()->index();
            });
        }

        if (!Schema::hasColumn('users', 'last_login_ip')) {
            Schema::table('users', function (Blueprint $t) {
                $t->string('last_login_ip', 45)->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('login_activities');
        if (Schema::hasColumn('users', 'last_login_ip')) {
            Schema::table('users', fn (Blueprint $t) => $t->dropColumn('last_login_ip'));
        }
    }
};
