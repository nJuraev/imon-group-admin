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
        Schema::create('live_cameras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->onDelete('cascade');
            $table->string('camera_name');
            $table->string('rtmp_url')->nullable();
            $table->string('hls_url')->nullable();
            $table->enum('position', ['facade', 'courtyard', 'construction_site', 'general_view']);
            $table->boolean('is_active')->default(true);
            $table->enum('quality', ['HD', 'FullHD', '4K'])->default('HD');
            $table->timestamps();

            $table->index(['project_id', 'is_active']);
            $table->index('position');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('live_cameras');
    }
};
