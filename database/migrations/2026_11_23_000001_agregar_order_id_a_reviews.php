<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * En algunos entornos la columna reviews.order_id se creó por fuera de esta migración,
 * sin índice ni clave foránea. Por eso primero se revisa qué existe y solo se completa lo que falta.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('reviews', 'order_id')) {
            Schema::table('reviews', function (Blueprint $table): void {
                $table->foreignId('order_id')->nullable()->unique()->after('id')->constrained()->cascadeOnDelete();
            });

            return;
        }

        // Una valoración que apunta a un pedido inexistente impediría crear la clave foránea.
        DB::table('reviews')
            ->whereNotNull('order_id')
            ->whereNotIn('order_id', DB::table('orders')->select('id'))
            ->update(['order_id' => null]);

        $hasDuplicatedOrders = DB::table('reviews')
            ->select('order_id')
            ->whereNotNull('order_id')
            ->groupBy('order_id')
            ->havingRaw('count(*) > 1')
            ->exists();
        $hasUniqueIndex = Schema::hasIndex('reviews', ['order_id'], 'unique');
        $hasForeignKey = collect(Schema::getForeignKeys('reviews'))
            ->contains(fn (array $foreignKey): bool => $foreignKey['columns'] === ['order_id']);

        Schema::table('reviews', function (Blueprint $table) use ($hasDuplicatedOrders, $hasUniqueIndex, $hasForeignKey): void {
            if (! $hasUniqueIndex && ! $hasDuplicatedOrders) {
                $table->unique('order_id');
            }

            if (! $hasForeignKey) {
                $table->foreign('order_id')->references('id')->on('orders')->cascadeOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('order_id');
        });
    }
};
