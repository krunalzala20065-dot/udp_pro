<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('support_tickets', function (Blueprint $table) {
            $table->foreignId('assigned_to')->nullable()->after('replied_by')->constrained('users')->nullOnDelete();
            $table->string('attachment_path', 255)->nullable()->after('message');
            $table->timestamp('first_responded_at')->nullable()->after('replied_at');
            $table->timestamp('resolved_at')->nullable()->after('first_responded_at');
            $table->timestamp('closed_at')->nullable()->after('resolved_at');
            $table->unsignedTinyInteger('rating')->nullable()->after('closed_at');
            $table->string('rating_comment', 500)->nullable()->after('rating');
            $table->timestamp('escalated_at')->nullable()->after('rating_comment');
        });

        Schema::create('support_ticket_replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->nullable()->constrained('business_profiles')->nullOnDelete();
            $table->foreignId('ticket_id')->constrained('support_tickets')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('sender_role', 30)->default('user');
            $table->boolean('is_internal_note')->default(false)->index();
            $table->text('message');
            $table->string('attachment_path', 255)->nullable();
            $table->timestamps();

            $table->index(['ticket_id', 'created_at']);
        });

        Schema::create('inquiries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->nullable()->constrained('business_profiles')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('inquiry_number', 40)->unique();
            $table->string('name', 120);
            $table->string('email', 150)->index();
            $table->string('phone', 40)->nullable();
            $table->string('company', 150)->nullable();
            $table->string('category', 40)->default('general')->index();
            $table->string('subject', 200);
            $table->text('message');
            $table->string('status', 30)->default('new')->index();
            $table->text('admin_response')->nullable();
            $table->text('internal_notes')->nullable();
            $table->date('follow_up_date')->nullable()->index();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            $table->index(['business_id', 'status']);
        });

        Schema::create('feedbacks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->nullable()->constrained('business_profiles')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('category', 40)->default('website')->index();
            $table->string('service_name', 120)->nullable();
            $table->unsignedTinyInteger('rating')->default(5)->index();
            $table->string('subject', 200);
            $table->text('message');
            $table->string('status', 30)->default('new')->index();
            $table->text('admin_response')->nullable();
            $table->foreignId('linked_task_id')->nullable()->constrained('tasks')->nullOnDelete();
            $table->timestamps();

            $table->index(['business_id', 'status']);
        });

        Schema::create('help_contents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->nullable()->constrained('business_profiles')->nullOnDelete();
            $table->string('type', 30)->default('faq')->index();
            $table->string('category', 60)->nullable();
            $table->string('version', 30)->nullable();
            $table->string('title', 200);
            $table->string('slug', 200)->nullable();
            $table->string('summary', 500)->nullable();
            $table->longText('body');
            $table->boolean('is_published')->default(true)->index();
            $table->integer('sort_order')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['business_id', 'type', 'is_published']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('help_contents');
        Schema::dropIfExists('feedbacks');
        Schema::dropIfExists('inquiries');
        Schema::dropIfExists('support_ticket_replies');

        Schema::table('support_tickets', function (Blueprint $table) {
            $table->dropForeign(['assigned_to']);
            $table->dropColumn([
                'assigned_to',
                'attachment_path',
                'first_responded_at',
                'resolved_at',
                'closed_at',
                'rating',
                'rating_comment',
                'escalated_at',
            ]);
        });
    }
};
