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
        Schema::create('parking_details', function (Blueprint $table) {
            $table->id();
            $table->enum('level', ['underground', 'ground', 'roof']);
            $table->string('space_number')->nullable();
            $table->enum('parking_type', ['standard', 'disabled', 'electric']);
            $table->json('dimensions')->nullable();
            $table->boolean('has_charging_station')->default(false);
            $table->boolean('access_card_required')->default(true);
            $table->boolean('covered')->default(false);
            $table->decimal('total_price', 15, 2)->nullable();
            $table->timestamps();

            $table->index(['level', 'parking_type']);
            $table->index('space_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('parking_details');
    }
};
