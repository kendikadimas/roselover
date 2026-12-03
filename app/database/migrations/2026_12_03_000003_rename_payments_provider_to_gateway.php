<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** `gateway` menggantikan `provider` (artinya sama; dua kolom hanya akan bisa saling berbeda). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', fn (Blueprint $table) => $table->string('gateway', 20)->default('xendit')->after('order_id'));
        DB::table('payments')->update(['gateway' => DB::raw('provider')]);
        Schema::table('payments', function (Blueprint $table) {
            $table->dropUnique(['provider', 'provider_ref']);
            $table->dropColumn('provider');
            $table->unique(['gateway', 'provider_ref']);
        });
    }

    public function down(): void
    {
        Schema::table('payments', fn (Blueprint $table) => $table->string('provider', 20)->default('xendit')->after('order_id'));
        DB::table('payments')->update(['provider' => DB::raw('gateway')]);
        Schema::table('payments', function (Blueprint $table) {
            $table->dropUnique(['gateway', 'provider_ref']);
            $table->dropColumn('gateway');
            $table->unique(['provider', 'provider_ref']);
        });
    }
};
