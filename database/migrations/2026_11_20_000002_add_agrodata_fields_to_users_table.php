<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('password')->nullable()->change();
            $t->string('role', 15)->default('user')->after('email');
            $t->string('plan', 15)->default('free')->after('role');
            $t->string('status', 15)->default('active')->after('plan');
            $t->string('participant_type', 20)->nullable();
            $t->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('municipality_id')->nullable()->constrained()->nullOnDelete();
            $t->string('municipality_text', 100)->nullable();
            $t->string('whatsapp', 20)->nullable();
            $t->string('company_name', 120)->nullable();
            $t->text('bio')->nullable();
            $t->string('avatar_path')->nullable();
            $t->string('verification_status', 15)->default('none');
            $t->timestamp('verified_at')->nullable();
            $t->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $t->integer('reputation_score')->default(0);
            $t->unsignedInteger('total_reports')->default(0);
            $t->boolean('show_name_public')->default(true);
            $t->timestamp('consent_accepted_at')->nullable();
            $t->string('google_id', 40)->nullable()->unique();
            $t->timestamp('last_login_at')->nullable();
            $t->index(['role', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropIndex(['role', 'status']);
            $t->dropConstrainedForeignId('department_id');
            $t->dropConstrainedForeignId('municipality_id');
            $t->dropConstrainedForeignId('verified_by');
            $t->dropColumn([
                'role', 'plan', 'status', 'participant_type', 'municipality_text', 'whatsapp', 'company_name',
                'bio', 'avatar_path', 'verification_status', 'verified_at', 'reputation_score', 'total_reports',
                'show_name_public', 'consent_accepted_at', 'google_id', 'last_login_at',
            ]);
        });
    }
};
