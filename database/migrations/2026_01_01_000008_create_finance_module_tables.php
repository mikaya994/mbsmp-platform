<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->time('expense_time')->nullable()->after('expense_date');
            $table->string('supplier', 150)->nullable()->after('payment_method');
            $table->string('status', 20)->default('posted')->after('reference');
            $table->timestamp('reversed_at')->nullable();
            $table->unsignedBigInteger('reversed_by')->nullable();
            $table->string('reversal_reason', 255)->nullable();
            $table->index(['business_id', 'status', 'expense_date']);
        });

        Schema::create('income_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('service_id')->nullable()->index();
            $table->string('service_name')->nullable();
            $table->decimal('amount', 14, 2);
            $table->dateTime('transaction_at');
            $table->string('payment_method', 30)->default('cash');
            $table->string('reference')->nullable();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('recorded_by')->nullable();
            $table->string('status', 20)->default('posted'); // posted, reversed
            $table->timestamp('reversed_at')->nullable();
            $table->unsignedBigInteger('reversed_by')->nullable();
            $table->string('reversal_reason', 255)->nullable();
            $table->timestamps();
            $table->index(['business_id', 'transaction_at']);
            $table->index(['business_id', 'service_id']);
            $table->index(['business_id', 'status']);
            $table->foreign('service_id')->references('id')->on('services')->nullOnDelete();
            $table->foreign('recorded_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('reversed_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('stock_purchases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('expense_category_id')->nullable();
            $table->string('product_name');
            $table->text('description')->nullable();
            $table->decimal('quantity', 12, 2)->default(1);
            $table->string('unit', 30)->nullable();
            $table->decimal('unit_price', 14, 2)->default(0);
            $table->decimal('total_cost', 14, 2)->default(0);
            $table->string('supplier', 150)->nullable();
            $table->date('purchase_date');
            $table->string('payment_status', 20)->default('unpaid'); // unpaid, partial, paid
            $table->decimal('amount_paid', 14, 2)->default(0);
            $table->string('payment_method', 30)->nullable();
            $table->string('reference')->nullable();
            $table->string('receipt_path')->nullable();
            $table->unsignedBigInteger('recorded_by')->nullable();
            $table->string('status', 20)->default('posted'); // posted, reversed
            $table->timestamp('reversed_at')->nullable();
            $table->unsignedBigInteger('reversed_by')->nullable();
            $table->string('reversal_reason', 255)->nullable();
            $table->timestamps();
            $table->index(['business_id', 'purchase_date']);
            $table->index(['business_id', 'status']);
            $table->foreign('expense_category_id')->references('id')->on('expense_categories')->nullOnDelete();
            $table->foreign('recorded_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('reversed_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('cash_openings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->date('opening_date');
            $table->decimal('opening_balance', 14, 2)->default(0);
            $table->string('note', 255)->nullable();
            $table->unsignedBigInteger('recorded_by')->nullable();
            $table->timestamps();
            $table->unique(['business_id', 'opening_date']);
            $table->foreign('recorded_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('financial_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('auditable_type');
            $table->unsignedBigInteger('auditable_id');
            $table->string('action', 40); // created, updated, reversed, deleted, opening_set
            $table->unsignedBigInteger('user_id')->nullable();
            $table->json('changes')->nullable();
            $table->string('note', 255)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index(['business_id', 'created_at']);
            $table->index(['auditable_type', 'auditable_id']);
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down()
    {
        Schema::dropIfExists('financial_audit_logs');
        Schema::dropIfExists('cash_openings');
        Schema::dropIfExists('stock_purchases');
        Schema::dropIfExists('income_transactions');
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropIndex(['business_id', 'status', 'expense_date']);
            $table->dropColumn(['expense_time', 'supplier', 'status', 'reversed_at', 'reversed_by', 'reversal_reason']);
        });
    }
};
