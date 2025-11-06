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
        // Add tour_path to virtual_tours table
        Schema::table('virtual_tours', function (Blueprint $table) {
            $table->string('tour_path')->nullable()->after('tour_url')->comment('Path to tour directory: tours/{project_id}/{tour_id}');
        });

        // Add metadata fields to tour_scenes table
        Schema::table('tour_scenes', function (Blueprint $table) {
            $table->integer('level_count')->default(4)->after('scene_type')->comment('Number of zoom levels in tiles');
            $table->integer('face_size')->default(2048)->after('level_count')->comment('Marzipano faceSize parameter');
            $table->integer('tile_size')->default(512)->after('face_size')->comment('Size of individual tiles (256 or 512)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('virtual_tours', function (Blueprint $table) {
            $table->dropColumn('tour_path');
        });

        Schema::table('tour_scenes', function (Blueprint $table) {
            $table->dropColumn(['level_count', 'face_size', 'tile_size']);
        });
    }
};

