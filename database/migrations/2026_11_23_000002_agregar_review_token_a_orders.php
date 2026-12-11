<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        // La migración siguiente lo renombra a access_token: si ya existe, el token llegó a su forma final.
        if (Schema::hasColumn('orders', 'access_token')) {
            return;
        }

        if (! Schema::hasColumn('orders', 'review_token')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->string('review_token', 64)->nullable()->unique()->after('code');
            });
        }

        DB::table('orders')->whereNull('review_token')->orderBy('id')->each(function (object $order): void {
            DB::table('orders')->where('id', $order->id)->update(['review_token' => Str::random(48)]);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn('review_token');
        });
    }
};
