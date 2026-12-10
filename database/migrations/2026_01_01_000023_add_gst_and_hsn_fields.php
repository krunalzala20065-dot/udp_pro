<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_profiles', function (Blueprint $table) {
            $table->string('state', 80)->nullable()->after('city');
            $table->string('state_code', 10)->nullable()->after('state');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->string('gstin', 30)->nullable()->after('company')->index();
            $table->string('state', 80)->nullable()->after('city');
            $table->string('state_code', 10)->nullable()->after('state');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->string('hsn_sac', 20)->nullable()->after('category')->index();
            $table->decimal('gst_rate', 5, 2)->nullable()->after('selling_price');
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->string('gst_type', 20)->default('intra_state')->after('tax_amount'); // intra_state, inter_state, none
            $table->decimal('cgst_amount', 12, 2)->default(0)->after('gst_type');
            $table->decimal('sgst_amount', 12, 2)->default(0)->after('cgst_amount');
            $table->decimal('igst_amount', 12, 2)->default(0)->after('sgst_amount');
            $table->string('place_of_supply', 80)->nullable()->after('igst_amount');
        });

        Schema::table('sale_items', function (Blueprint $table) {
            $table->string('hsn_sac', 20)->nullable()->after('product_name');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->string('gst_type', 20)->default('intra_state')->after('tax_amount');
            $table->decimal('cgst_amount', 12, 2)->default(0)->after('gst_type');
            $table->decimal('sgst_amount', 12, 2)->default(0)->after('cgst_amount');
            $table->decimal('igst_amount', 12, 2)->default(0)->after('sgst_amount');
            $table->string('place_of_supply', 80)->nullable()->after('igst_amount');
        });

        Schema::table('invoice_items', function (Blueprint $table) {
            $table->string('hsn_sac', 20)->nullable()->after('description');
            $table->decimal('gst_rate', 5, 2)->default(0)->after('unit_price');
            $table->decimal('tax_amount', 12, 2)->default(0)->after('gst_rate');
        });
    }

    public function down(): void
    {
        Schema::table('invoice_items', function (Blueprint $table) {
            $table->dropColumn(['hsn_sac', 'gst_rate', 'tax_amount']);
        });
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn(['gst_type', 'cgst_amount', 'sgst_amount', 'igst_amount', 'place_of_supply']);
        });
        Schema::table('sale_items', function (Blueprint $table) {
            $table->dropColumn('hsn_sac');
        });
        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn(['gst_type', 'cgst_amount', 'sgst_amount', 'igst_amount', 'place_of_supply']);
        });
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['hsn_sac', 'gst_rate']);
        });
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['gstin', 'state', 'state_code']);
        });
        Schema::table('business_profiles', function (Blueprint $table) {
            $table->dropColumn(['state', 'state_code']);
        });
    }
};
