<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Rango de precios por producto y por periodo (de fecha a fecha).
        // Todos los precios están en la UNIDAD ESTÁNDAR del producto
        // (se comparan contra price_reports.price_normalized).
        Schema::create('price_ranges', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->foreignId('department_id')->nullable()->constrained()->cascadeOnDelete(); // null = nacional
            $t->date('valid_from');
            $t->date('valid_to');

            $t->decimal('sale_min', 12, 2)->nullable();      // precio mínimo de VENTA
            $t->decimal('sale_max', 12, 2)->nullable();      // precio máximo de VENTA
            $t->decimal('purchase_min', 12, 2)->nullable();  // precio mínimo de COMPRA
            $t->decimal('purchase_max', 12, 2)->nullable();  // precio máximo de COMPRA

            $t->boolean('is_active')->default(true);
            $t->string('notes', 200)->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();

            $t->index(['product_id', 'department_id', 'valid_from', 'valid_to'], 'price_ranges_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_ranges');
    }
};
