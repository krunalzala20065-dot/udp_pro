<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('login_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('email', 150)->index();
            $table->string('role', 30)->nullable();
            $table->string('event', 40)->default('login')->index();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->string('device_label', 120)->nullable();
            $table->boolean('succeeded')->default(true)->index();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['user_id', 'created_at']);
        });

        Schema::create('account_deletion_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('reason')->nullable();
            $table->string('status', 30)->default('pending')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('admin_decision_notes')->nullable();
            $table->timestamp('requested_at')->useCurrent();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('user_favorites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'product_id']);
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->index(['business_id', 'status'], 'idx_invoices_biz_status');
        });
        Schema::table('sales', function (Blueprint $table) {
            $table->index(['business_id', 'status'], 'idx_sales_biz_status');
        });
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->index(['business_id', 'module', 'created_at'], 'idx_logs_biz_mod_created');
        });
        Schema::table('app_notifications', function (Blueprint $table) {
            $table->index(['user_id', 'is_read'], 'idx_notif_user_read');
        });
    }

    public function down(): void
    {
        Schema::table('app_notifications', fn (Blueprint $table) => $table->dropIndex('idx_notif_user_read'));
        Schema::table('activity_logs', fn (Blueprint $table) => $table->dropIndex('idx_logs_biz_mod_created'));
        Schema::table('sales', fn (Blueprint $table) => $table->dropIndex('idx_sales_biz_status'));
        Schema::table('invoices', fn (Blueprint $table) => $table->dropIndex('idx_invoices_biz_status'));

        Schema::dropIfExists('user_favorites');
        Schema::dropIfExists('account_deletion_requests');
        Schema::dropIfExists('login_histories');
    }
};
