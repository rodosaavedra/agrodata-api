<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('price_reports', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained();
            $t->foreignId('unit_id')->constrained();
            $t->decimal('price', 12, 2);
            $t->decimal('price_normalized', 12, 2)->nullable();   // en la unidad estándar del producto
            $t->string('price_type', 10);                         // compra | venta
            $t->foreignId('department_id')->constrained();
            $t->foreignId('municipality_id')->nullable()->constrained()->nullOnDelete();
            $t->string('municipality_text', 100)->nullable();
            $t->string('participant_type', 20);
            $t->decimal('quantity', 14, 2)->nullable();
            $t->text('comment')->nullable();
            $t->string('whatsapp', 20)->nullable();
            $t->decimal('weight', 8, 2)->default(1);              // peso estadístico
            $t->boolean('reporter_verified')->default(false);     // foto al momento del reporte
            $t->boolean('is_outlier')->default(false);
            $t->string('status', 10)->default('active');          // active | review | rejected
            $t->string('status_reason', 150)->nullable();
            $t->unsignedInteger('validations_confirm')->default(0);
            $t->unsignedInteger('validations_similar')->default(0);
            $t->unsignedInteger('validations_disagree')->default(0);
            $t->string('ip_hash', 64)->nullable();
            $t->string('device_hash', 64)->nullable();
            $t->timestamps();
            $t->softDeletes();

            $t->index(['product_id', 'price_type', 'status', 'created_at']);
            $t->index(['department_id', 'product_id']);
            $t->index('device_hash');
            $t->index('ip_hash');
        });

        Schema::create('report_validations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('price_report_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('type', 10);                               // confirm | similar | disagree
            $t->timestamps();
            $t->unique(['price_report_id', 'user_id']);
        });

        Schema::create('price_indices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('price_type', 10);                         // general | compra | venta
            $t->string('scope_type', 15);                         // national | department | participant
            $t->string('scope_value', 30)->default('all');
            $t->date('date');
            $t->decimal('weighted_avg', 12, 2);
            $t->decimal('median', 12, 2)->nullable();
            $t->decimal('min_price', 12, 2)->nullable();
            $t->decimal('max_price', 12, 2)->nullable();
            $t->unsignedInteger('reports_count')->default(0);
            $t->unsignedInteger('verified_count')->default(0);
            $t->unsignedTinyInteger('confidence')->default(0);
            $t->decimal('change_daily', 7, 2)->nullable();
            $t->decimal('change_weekly', 7, 2)->nullable();
            $t->timestamp('computed_at')->nullable();
            $t->unique(['product_id', 'price_type', 'scope_type', 'scope_value', 'date'], 'price_indices_unique');
        });

        Schema::create('reputation_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('event', 40);
            $t->smallInteger('points');
            $t->nullableMorphs('reference');
            $t->timestamps();
        });

        Schema::create('anomaly_flags', function (Blueprint $t) {
            $t->id();
            $t->string('type', 40);
            $t->string('severity', 10)->default('low');           // low | medium | high
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->nullableMorphs('subject');
            $t->json('details')->nullable();
            $t->string('status', 12)->default('open');            // open | reviewed | dismissed
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('reviewed_at')->nullable();
            $t->timestamps();
            $t->index(['status', 'severity']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anomaly_flags');
        Schema::dropIfExists('reputation_events');
        Schema::dropIfExists('price_indices');
        Schema::dropIfExists('report_validations');
        Schema::dropIfExists('price_reports');
    }
};
