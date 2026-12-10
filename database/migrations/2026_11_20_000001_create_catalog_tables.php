<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $t) {
            $t->id();
            $t->string('code', 5)->unique();
            $t->string('name', 40);
            $t->string('slug', 40)->unique();
            $t->decimal('latitude', 9, 6)->nullable();   // capital (para clima)
            $t->decimal('longitude', 9, 6)->nullable();
        });

        Schema::create('municipalities', function (Blueprint $t) {
            $t->id();
            $t->foreignId('department_id')->constrained()->cascadeOnDelete();
            $t->string('name', 80);
            $t->string('slug', 80);
            $t->unique(['department_id', 'slug']);
        });

        Schema::create('units', function (Blueprint $t) {
            $t->id();
            $t->string('slug', 20)->unique();
            $t->string('name', 30);
            $t->decimal('kg_equivalent', 10, 3)->nullable(); // null = no convertible (cabeza, unidad)
        });

        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->string('slug', 30)->unique();
            $t->string('name', 50);
            $t->string('icon', 30)->nullable();
            $t->foreignId('standard_unit_id')->constrained('units');
            $t->decimal('min_price', 12, 2);              // rango válido en unidad estándar
            $t->decimal('max_price', 12, 2);
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('product_units', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->foreignId('unit_id')->constrained();
            $t->boolean('is_indexable')->default(true);   // false = se guarda pero no entra al índice
            $t->unique(['product_id', 'unit_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_units');
        Schema::dropIfExists('products');
        Schema::dropIfExists('units');
        Schema::dropIfExists('municipalities');
        Schema::dropIfExists('departments');
    }
};
