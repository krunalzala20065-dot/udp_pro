<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_profiles', function (Blueprint $table) {
            $table->json('mail_settings')->nullable()->after('security_settings');
            $table->json('whatsapp_settings')->nullable()->after('mail_settings');
            $table->json('ai_settings')->nullable()->after('whatsapp_settings');
        });
    }

    public function down(): void
    {
        Schema::table('business_profiles', function (Blueprint $table) {
            $table->dropColumn(['mail_settings', 'whatsapp_settings', 'ai_settings']);
        });
    }
};
