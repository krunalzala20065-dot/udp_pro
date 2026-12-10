<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incomes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->nullable()->constrained('business_profiles')->nullOnDelete();
            $table->string('income_number', 40)->unique();
            $table->string('category', 50)->default('service')->index();
            $table->string('title');
            $table->string('source')->nullable();
            $table->decimal('amount', 12, 2);
            $table->date('income_date')->index();
            $table->string('payment_method', 30)->default('bank_transfer');
            $table->string('status', 20)->default('received')->index(); // received, pending
            $table->text('notes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incomes');
    }
};
