<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_demo')->default(false);
            $table->timestamp('last_login_at')->nullable();
            $table->timestamp('blocked_at')->nullable();
            $table->unsignedBigInteger('blocked_by')->nullable();
            $table->text('block_reason')->nullable();
            $table->timestamp('suspended_at')->nullable();
            $table->unsignedBigInteger('suspended_by')->nullable();
            $table->text('suspend_reason')->nullable();
            $table->timestamp('disabled_at')->nullable();
            $table->unsignedBigInteger('disabled_by')->nullable();
            $table->text('disable_reason')->nullable();
            $table->timestamp('session_revoked_at')->nullable();
            $table->timestamp('password_reset_requested_at')->nullable();
            $table->unsignedBigInteger('password_reset_requested_by')->nullable();
        });

        Schema::table('businesses', function (Blueprint $table) {
            $table->boolean('is_demo')->default(false);
        });

        Schema::create('password_otps', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('email')->index();
            $table->string('purpose', 40)->default('password_reset');
            $table->string('otp_hash');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->unsignedTinyInteger('max_attempts')->default(5);
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->timestamp('last_sent_at')->nullable();
            $table->string('request_ip', 45)->nullable();
            $table->timestamps();
            $table->index(['email', 'purpose', 'consumed_at']);
        });

        Schema::create('account_management_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('action', 40);
            $table->string('previous_status', 20)->nullable();
            $table->string('new_status', 20)->nullable();
            $table->text('reason')->nullable();
            $table->unsignedBigInteger('performed_by')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('email_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('to_email')->index();
            $table->string('subject');
            $table->string('event', 60)->nullable();
            $table->longText('body')->nullable();
            $table->string('status', 20)->default('sent');
            $table->text('error')->nullable();
            $table->boolean('is_demo')->default(false);
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down()
    {
        Schema::dropIfExists('email_logs');
        Schema::dropIfExists('account_management_logs');
        Schema::dropIfExists('password_otps');
        Schema::table('businesses', function (Blueprint $table) {
            $table->dropColumn('is_demo');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'is_demo', 'last_login_at', 'blocked_at', 'blocked_by', 'block_reason',
                'suspended_at', 'suspended_by', 'suspend_reason', 'disabled_at', 'disabled_by',
                'disable_reason', 'session_revoked_at', 'password_reset_requested_at', 'password_reset_requested_by',
            ]);
        });
    }
};
