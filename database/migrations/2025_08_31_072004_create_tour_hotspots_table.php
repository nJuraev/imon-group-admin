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
        Schema::create('tour_hotspots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scene_id')->constrained('tour_scenes')->onDelete('cascade');
            $table->enum('hotspot_type', ['navigation', 'info', 'media', 'link']);
            $table->decimal('position_x', 6, 4);
            $table->decimal('position_y', 6, 4);
            $table->string('title');
            $table->text('description')->nullable();
            $table->foreignId('target_scene_id')->nullable()->constrained('tour_scenes')->onDelete('set null');
            $table->string('media_url')->nullable();
            $table->string('external_link')->nullable();
            $table->timestamps();

            $table->index(['scene_id', 'hotspot_type']);
            $table->index('target_scene_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tour_hotspots');
    }
};
