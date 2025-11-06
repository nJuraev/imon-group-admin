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
        Schema::create('apartment_details', function (Blueprint $table) {
            $table->id();
            $table->integer('room_count');
            $table->string('apartment_number')->nullable();
            $table->boolean('has_balcony')->default(false);
            $table->enum('view_type', ['courtyard', 'street', 'park'])->nullable();
            $table->enum('finishing_status', ['rough', 'fine', 'designer'])->nullable();
            $table->integer('entrance_number')->nullable();
            $table->decimal('ceiling_height', 3, 1)->nullable();
            $table->timestamps();

            $table->index(['room_count', 'has_balcony']);
            $table->index('apartment_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('apartment_details');
    }
};
