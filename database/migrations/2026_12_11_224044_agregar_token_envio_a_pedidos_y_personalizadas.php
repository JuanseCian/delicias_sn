<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Código de un solo uso por envío: si el mismo formulario llega dos veces
 * (doble clic, lag, reintento del navegador), el índice único impide crear un duplicado.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('orders', 'submission_token')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->string('submission_token', 64)->nullable()->unique()->after('access_token');
            });
        }

        if (! Schema::hasColumn('cake_design_requests', 'submission_token')) {
            Schema::table('cake_design_requests', function (Blueprint $table): void {
                $table->string('submission_token', 64)->nullable()->unique()->after('id');
            });
        }
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropUnique(['submission_token']);
            $table->dropColumn('submission_token');
        });

        Schema::table('cake_design_requests', function (Blueprint $table): void {
            $table->dropUnique(['submission_token']);
            $table->dropColumn('submission_token');
        });
    }
};
