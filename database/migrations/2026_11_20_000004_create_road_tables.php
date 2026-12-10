<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('road_segments', function (Blueprint $t) {
            $t->id();
            $t->string('name', 120);
            $t->string('slug', 120)->unique();
            $t->foreignId('department_id')->constrained();
            $t->json('geometry')->nullable();                     // GeoJSON LineString del tramo
            $t->decimal('latitude', 9, 6)->nullable();
            $t->decimal('longitude', 9, 6)->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('road_reports', function (Blueprint $t) {
            $t->id();
            $t->foreignId('road_segment_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('department_id')->constrained();
            $t->string('route_name', 120);
            $t->string('status', 12);                             // expedita | precaucion | bloqueada
            $t->string('reason', 15)->default('normal');
            $t->text('comment')->nullable();
            $t->boolean('fuel_available')->nullable();
            $t->unsignedSmallInteger('wait_time_minutes')->nullable();
            $t->decimal('latitude', 9, 6)->nullable();
            $t->decimal('longitude', 9, 6)->nullable();
            $t->decimal('weight', 8, 2)->default(1);
            $t->timestamp('expires_at');
            $t->string('ip_hash', 64)->nullable();
            $t->timestamps();
            $t->index(['road_segment_id', 'expires_at']);
        });

        Schema::create('road_segment_status', function (Blueprint $t) {
            $t->id();
            $t->foreignId('road_segment_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('status', 12)->default('sin_datos');       // expedita | precaucion | bloqueada | sin_datos
            $t->string('reason', 15)->nullable();
            $t->unsignedInteger('reports_count')->default(0);
            $t->unsignedTinyInteger('confidence')->default(0);
            $t->boolean('fuel_available')->nullable();
            $t->unsignedSmallInteger('avg_wait_minutes')->nullable();
            $t->timestamp('last_report_at')->nullable();
            $t->timestamp('computed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('road_segment_status');
        Schema::dropIfExists('road_reports');
        Schema::dropIfExists('road_segments');
    }
};
