<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('locale', 5)->nullable()->after('status');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->string('name_sw')->nullable();
            $table->text('description_sw')->nullable();
        });

        Schema::table('services', function (Blueprint $table) {
            $table->string('name_sw')->nullable();
            $table->text('description_sw')->nullable();
        });

        Schema::table('forms', function (Blueprint $table) {
            $table->string('title_sw')->nullable();
            $table->text('description_sw')->nullable();
            $table->text('success_message_sw')->nullable();
            $table->string('submit_label_sw', 60)->nullable();
        });

        Schema::table('form_sections', function (Blueprint $table) {
            $table->string('title_sw')->nullable();
            $table->text('description_sw')->nullable();
        });

        Schema::table('form_fields', function (Blueprint $table) {
            $table->string('label_sw')->nullable();
            $table->string('placeholder_sw')->nullable();
            $table->text('help_text_sw')->nullable();
            $table->text('default_value_sw')->nullable();
        });

        Schema::table('form_field_options', function (Blueprint $table) {
            $table->string('label_sw')->nullable();
        });

        Schema::table('expense_categories', function (Blueprint $table) {
            $table->string('name_sw')->nullable();
            $table->string('description_sw')->nullable();
        });

        Schema::table('business_brandings', function (Blueprint $table) {
            $table->string('welcome_message_sw')->nullable();
            $table->text('description_sw')->nullable();
            $table->text('about_text_sw')->nullable();
            $table->text('footer_text_sw')->nullable();
        });
    }

    public function down()
    {
        Schema::table('business_brandings', function (Blueprint $table) {
            $table->dropColumn(['welcome_message_sw', 'description_sw', 'about_text_sw', 'footer_text_sw']);
        });
        Schema::table('expense_categories', function (Blueprint $table) {
            $table->dropColumn(['name_sw', 'description_sw']);
        });
        Schema::table('form_field_options', function (Blueprint $table) {
            $table->dropColumn('label_sw');
        });
        Schema::table('form_fields', function (Blueprint $table) {
            $table->dropColumn(['label_sw', 'placeholder_sw', 'help_text_sw', 'default_value_sw']);
        });
        Schema::table('form_sections', function (Blueprint $table) {
            $table->dropColumn(['title_sw', 'description_sw']);
        });
        Schema::table('forms', function (Blueprint $table) {
            $table->dropColumn(['title_sw', 'description_sw', 'success_message_sw', 'submit_label_sw']);
        });
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn(['name_sw', 'description_sw']);
        });
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn(['name_sw', 'description_sw']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('locale');
        });
    }
};
