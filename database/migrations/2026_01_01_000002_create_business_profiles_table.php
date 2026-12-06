<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('business_name');
            $table->string('tagline')->nullable();
            $table->string('industry', 80)->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('website')->nullable();
            $table->string('address')->nullable();
            $table->string('city', 80)->nullable();
            $table->string('country', 80)->nullable();
            $table->string('tax_id', 60)->nullable();
            $table->string('currency', 10)->default('INR');
            $table->string('currency_symbol', 8)->default('₹');
            $table->decimal('default_tax_rate', 5, 2)->default(10.00);
            $table->string('invoice_prefix', 15)->default('INV-');
            $table->string('fiscal_year_start', 20)->default('January');
            $table->text('invoice_footer_notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_profiles');
    }
};
