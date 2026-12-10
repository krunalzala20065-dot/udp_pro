<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_profiles', function (Blueprint $table) {
            $table->string('upi_id', 120)->nullable()->after('tax_id');
            $table->string('upi_name', 120)->nullable()->after('upi_id');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->string('payment_token', 64)->nullable()->unique()->after('notes');
            $table->timestamp('payment_link_viewed_at')->nullable()->after('payment_token');
            $table->string('upi_utr_submitted', 80)->nullable()->after('payment_link_viewed_at');
            $table->timestamp('emailed_at')->nullable()->after('upi_utr_submitted');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropUnique(['payment_token']);
            $table->dropColumn(['payment_token', 'payment_link_viewed_at', 'upi_utr_submitted', 'emailed_at']);
        });

        Schema::table('business_profiles', function (Blueprint $table) {
            $table->dropColumn(['upi_id', 'upi_name']);
        });
    }
};
