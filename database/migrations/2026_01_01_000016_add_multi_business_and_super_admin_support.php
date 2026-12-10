<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_profiles', function (Blueprint $table) {
            $table->string('slug', 120)->nullable()->unique()->after('business_name');
            $table->string('status', 20)->default('active')->after('invoice_footer_notes')->index();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_super_admin')->default(false)->after('role')->index();
            $table->foreignId('current_business_id')->nullable()->after('is_super_admin')
                ->constrained('business_profiles')->nullOnDelete();
        });

        Schema::create('business_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained('business_profiles')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role', 30)->default('staff');
            $table->timestamps();
            $table->unique(['business_id', 'user_id']);
        });

        $scopedTables = [
            'customers',
            'products',
            'stock_movements',
            'sales',
            'quotations',
            'invoices',
            'payments',
            'expenses',
            'ai_conversations',
            'automation_rules',
            'activity_logs',
            'coupons',
            'announcements',
            'support_tickets',
            'tasks',
        ];

        foreach ($scopedTables as $tableName) {
            if (Schema::hasTable($tableName) && ! Schema::hasColumn($tableName, 'business_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->foreignId('business_id')->nullable()->after('id')
                        ->constrained('business_profiles')->nullOnDelete();
                });
            }
        }
    }

    public function down(): void
    {
        $scopedTables = [
            'tasks',
            'support_tickets',
            'announcements',
            'coupons',
            'activity_logs',
            'automation_rules',
            'ai_conversations',
            'expenses',
            'payments',
            'invoices',
            'quotations',
            'sales',
            'stock_movements',
            'products',
            'customers',
        ];

        foreach ($scopedTables as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'business_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropConstrainedForeignId('business_id');
                });
            }
        }

        Schema::dropIfExists('business_user');

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('current_business_id');
            $table->dropColumn('is_super_admin');
        });

        Schema::table('business_profiles', function (Blueprint $table) {
            $table->dropColumn(['slug', 'status']);
        });
    }
};
