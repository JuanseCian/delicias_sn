<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * En algunos entornos access_token se creó por fuera de esta migración y quedó también la vieja review_token.
 * La app usa access_token (los links enviados a clientes salen de ahí), así que se conserva esa
 * y se quita la columna vieja que ya no usa nadie.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('orders', 'access_token')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->renameColumn('review_token', 'access_token');
            });

            return;
        }

        if (Schema::hasColumn('orders', 'review_token')) {
            $hasReviewTokenIndex = Schema::hasIndex('orders', ['review_token'], 'unique');

            Schema::table('orders', function (Blueprint $table) use ($hasReviewTokenIndex): void {
                if ($hasReviewTokenIndex) {
                    $table->dropUnique(['review_token']);
                }

                $table->dropColumn('review_token');
            });
        }

        if (! Schema::hasIndex('orders', ['access_token'], 'unique')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->unique('access_token');
            });
        }
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->renameColumn('access_token', 'review_token');
        });
    }
};
