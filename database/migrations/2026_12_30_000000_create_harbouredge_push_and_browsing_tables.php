<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('harbouredge_device_tokens', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('customer_id')->nullable();
            $table->string('token', 255)->unique();
            $table->string('platform', 20)->default('android');
            $table->string('locale', 5)->default('en');
            $table->timestamps();

            $table->foreign('customer_id')->references('id')->on('customers')->onDelete('cascade');
        });

        Schema::create('harbouredge_push_offers', function (Blueprint $table) {
            $table->id();
            $table->string('title_en', 120);
            $table->string('title_ar', 120);
            $table->string('body_en', 300);
            $table->string('body_ar', 300);
            $table->unsignedInteger('product_id')->nullable();
            $table->unsignedInteger('category_id')->nullable();
            $table->unsignedInteger('admin_id')->nullable();
            $table->string('status', 20)->default('sent');
            $table->timestamps();
        });

        Schema::create('harbouredge_browsing', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('customer_id')->nullable();
            $table->string('visitor_id', 64)->nullable();
            $table->string('kind', 10);
            $table->unsignedInteger('product_id')->nullable();
            $table->string('term', 100)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['customer_id', 'created_at']);
            $table->index(['visitor_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('harbouredge_browsing');
        Schema::dropIfExists('harbouredge_push_offers');
        Schema::dropIfExists('harbouredge_device_tokens');
    }
};
