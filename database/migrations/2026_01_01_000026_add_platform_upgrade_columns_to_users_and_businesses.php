<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_verified')->default(false)->after('status')->index();
            $table->string('preferred_theme', 20)->default('light')->after('is_verified');
            $table->string('preferred_language', 10)->default('en')->after('preferred_theme');
            $table->json('notification_preferences')->nullable()->after('preferred_language');
            $table->json('privacy_settings')->nullable()->after('notification_preferences');
            $table->timestamp('deactivated_at')->nullable()->after('last_login_at');
            $table->timestamp('suspended_at')->nullable()->after('deactivated_at');
            $table->string('last_login_ip', 45)->nullable()->after('suspended_at');
            $table->string('last_login_user_agent', 255)->nullable()->after('last_login_ip');
        });

        Schema::table('business_profiles', function (Blueprint $table) {
            $table->string('logo_path', 255)->nullable()->after('website');
            $table->string('favicon_path', 255)->nullable()->after('logo_path');
            $table->string('brand_primary_color', 20)->default('#059669')->after('favicon_path');
            $table->boolean('maintenance_mode')->default(false)->after('status')->index();
            $table->string('app_version', 30)->default('2.0.0')->after('maintenance_mode');
            $table->json('support_categories_config')->nullable()->after('invoice_footer_notes');
            $table->json('inquiry_categories_config')->nullable()->after('support_categories_config');
            $table->json('security_settings')->nullable()->after('inquiry_categories_config');
        });
    }

    public function down(): void
    {
        Schema::table('business_profiles', function (Blueprint $table) {
            $table->dropIndex(['maintenance_mode']);
            $table->dropColumn([
                'logo_path',
                'favicon_path',
                'brand_primary_color',
                'maintenance_mode',
                'app_version',
                'support_categories_config',
                'inquiry_categories_config',
                'security_settings',
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['is_verified']);
            $table->dropColumn([
                'is_verified',
                'preferred_theme',
                'preferred_language',
                'notification_preferences',
                'privacy_settings',
                'deactivated_at',
                'suspended_at',
                'last_login_ip',
                'last_login_user_agent',
            ]);
        });
    }
};
