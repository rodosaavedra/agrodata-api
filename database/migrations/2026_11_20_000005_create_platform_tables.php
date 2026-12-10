<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action', 60);
            $t->nullableMorphs('auditable');
            $t->json('old_values')->nullable();
            $t->json('new_values')->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index('action');
        });

        Schema::create('weather_snapshots', function (Blueprint $t) {
            $t->id();
            $t->foreignId('department_id')->constrained()->cascadeOnDelete();
            $t->decimal('temperature', 4, 1);
            $t->unsignedTinyInteger('humidity');
            $t->decimal('wind_kmh', 5, 1);
            $t->unsignedTinyInteger('rain_probability')->default(0);
            $t->string('condition', 40);
            $t->json('forecast');                                  // 7 días
            $t->timestamp('fetched_at');
            $t->index(['department_id', 'fetched_at']);
        });

        Schema::create('exchange_rates', function (Blueprint $t) {
            $t->id();
            $t->string('type', 20);                                // oficial | paralelo | ufv | soya_chicago
            $t->decimal('value', 12, 4);
            $t->string('source', 100);
            $t->boolean('is_manual')->default(true);
            $t->timestamp('fetched_at');
            $t->index(['type', 'fetched_at']);
        });

        Schema::create('verification_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('type', 10);                                // persona | empresa
            $t->string('document_path')->nullable();
            $t->text('notes')->nullable();
            $t->string('status', 12)->default('pending');          // pending | approved | rejected
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('reviewed_at')->nullable();
            $t->text('review_notes')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verification_requests');
        Schema::dropIfExists('exchange_rates');
        Schema::dropIfExists('weather_snapshots');
        Schema::dropIfExists('audit_logs');
    }
};
