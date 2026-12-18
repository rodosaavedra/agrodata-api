
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solicitudes_productos_usuarios', function (Blueprint $table) {
            $table->id();

            $table->foreignId('solicitud_producto_id')
                ->constrained('solicitudes_productos')
                ->cascadeOnDelete();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->string('nombre', 120);
            $table->string('email', 150);
            $table->string('whatsapp', 30)->nullable();

            $table->timestamps();

            $table->unique(
                ['solicitud_producto_id', 'user_id'],
                'solicitud_producto_usuario_unique'
            );

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitudes_productos_usuarios');
    }
};
