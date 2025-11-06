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
        Schema::create('tour_scenes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tour_id')->constrained('virtual_tours')->onDelete('cascade');
            $table->string('scene_name');
            $table->string('panorama_image');
            $table->integer('scene_order');
            $table->json('initial_view')->nullable();
            $table->enum('scene_type', ['room', 'exterior', 'common_area']);
            $table->timestamps();

            $table->index(['tour_id', 'scene_order']);
            $table->index('scene_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tour_scenes');
    }
};
