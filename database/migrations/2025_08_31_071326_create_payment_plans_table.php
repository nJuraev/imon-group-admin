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
        Schema::create('payment_plans', function (Blueprint $table) {
            $table->id();
            $table->uuid('external_id')->nullable()->unique();
            $table->string('name');
            $table->integer('duration_months');
            $table->decimal('down_payment_percent', 5, 2)->default(0);
            $table->decimal('interest_rate', 5, 2)->default(0);
            $table->json('applicable_property_types')->nullable();
            $table->text('terms')->nullable();
            $table->boolean('is_active')->default(true);
            $table->decimal('min_property_price', 12, 2)->nullable();
            $table->decimal('max_property_price', 12, 2)->nullable();
            $table->timestamp('last_sync_at')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'duration_months']);
            $table->index('external_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_plans');
    }
};
