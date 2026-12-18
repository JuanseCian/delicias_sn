<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Las columnas pueden existir aunque esta migración figure como pendiente (pasó en producción).
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'discount_code_id')) {
                $table->foreignId('discount_code_id')->nullable()->after('subtotal')->constrained()->nullOnDelete();
            }

            if (! Schema::hasColumn('orders', 'discount_code')) {
                $table->string('discount_code', 40)->nullable()->after('discount_code_id');
            }

            if (! Schema::hasColumn('orders', 'discount')) {
                $table->unsignedInteger('discount')->default(0)->after('discount_code');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('discount_code_id');
            $table->dropColumn(['discount_code', 'discount']);
        });
    }
};
