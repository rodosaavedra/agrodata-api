
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solicitudes_productos', function (Blueprint $table) {
            $table->id();
            $table->string('producto_nombre', 100);
            $table->string('producto_normalizado', 120)->unique();
            $table->unsignedInteger('total_solicitudes')->default(0);
            $table->enum('estado', ['pendiente', 'aprobado', 'rechazado'])
                ->default('pendiente');
            $table->foreignId('aprobado_por')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('resuelto_at')->nullable();
            $table->timestamps();

            $table->index(['estado', 'total_solicitudes']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitudes_productos');
    }
};
