<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 30)->default('staff')->after('password')->index();
            $table->string('status', 20)->default('active')->after('role')->index();
            $table->string('phone', 40)->nullable()->after('status');
            $table->string('job_title', 80)->nullable()->after('phone');
            $table->string('avatar_color', 20)->default('#4F46E5')->after('job_title');
            $table->timestamp('last_login_at')->nullable()->after('avatar_color');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'status', 'phone', 'job_title', 'avatar_color', 'last_login_at']);
        });
    }
};
