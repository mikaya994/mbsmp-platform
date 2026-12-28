<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('platform_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('group', 50)->default('general');
            $table->timestamps();
        });

        Schema::create('businesses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('email');
            $table->string('phone')->nullable();
            $table->string('address')->nullable();
            $table->string('status', 20)->default('active'); // active, suspended, expired
            $table->date('subscription_starts_at')->nullable();
            $table->date('subscription_expires_at')->nullable()->index();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreign('business_id')->references('id')->on('businesses')->nullOnDelete();
        });

        Schema::create('business_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->date('starts_at');
            $table->date('expires_at');
            $table->string('action', 30)->default('created'); // created, extended, activated, reactivated, suspended, adjusted
            $table->date('previous_expires_at')->nullable();
            $table->text('note')->nullable();
            $table->unsignedBigInteger('performed_by')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index(['business_id', 'created_at']);
        });

        Schema::create('business_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('currency', 10)->default('TSh');
            $table->string('timezone', 60)->default('Africa/Dar_es_Salaam');
            $table->string('reference_prefix', 12)->nullable();
            $table->text('payment_instructions')->nullable();
            $table->boolean('submission_enabled')->default(true);
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->text('maintenance_message')->nullable();
            $table->boolean('notify_new_request')->default(true);
            $table->boolean('notify_subscription')->default(true);
            $table->timestamps();
        });

        Schema::create('business_brandings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('primary_color', 20)->default('#2563eb');
            $table->string('secondary_color', 20)->default('#0f172a');
            $table->string('background_color', 20)->default('#f8fafc');
            $table->string('font_family', 60)->default('system');
            $table->string('logo')->nullable();
            $table->string('favicon')->nullable();
            $table->string('banner')->nullable();
            $table->string('welcome_message')->nullable();
            $table->text('description')->nullable();
            $table->text('about_text')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('contact_phone')->nullable();
            $table->string('whatsapp_number')->nullable();
            $table->string('address')->nullable();
            $table->text('footer_text')->nullable();
            $table->json('social_links')->nullable();
            $table->json('draft_data')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('subject');
            $table->text('message');
            $table->string('priority', 20)->default('normal');
            $table->string('status', 20)->default('open'); // open, in_progress, resolved, closed
            $table->text('response')->nullable();
            $table->unsignedBigInteger('responded_by')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();
            $table->index(['business_id', 'status']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('support_tickets');
        Schema::dropIfExists('business_brandings');
        Schema::dropIfExists('business_settings');
        Schema::dropIfExists('business_subscriptions');
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['business_id']);
        });
        Schema::dropIfExists('businesses');
        Schema::dropIfExists('platform_settings');
    }
};
