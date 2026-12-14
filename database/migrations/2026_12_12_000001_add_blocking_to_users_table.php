<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->timestamp('blocked_at')->nullable()->after('status');
            $t->string('blocked_reason', 200)->nullable()->after('blocked_at');
            $t->foreignId('blocked_by')->nullable()->after('blocked_reason')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('blocked_by');
            $t->dropColumn(['blocked_at', 'blocked_reason']);
        });
    }
};
