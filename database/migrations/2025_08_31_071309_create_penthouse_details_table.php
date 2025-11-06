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
        Schema::create('penthouse_details', function (Blueprint $table) {
            $table->id();
            $table->decimal('terrace_area', 8, 2)->nullable();
            $table->integer('room_count');
            $table->json('amenities')->nullable();
            $table->boolean('private_elevator')->default(false);
            $table->boolean('rooftop_access')->default(false);
            $table->boolean('panoramic_windows')->default(false);
            $table->boolean('smart_home')->default(false);
            $table->boolean('wine_cellar')->default(false);
            $table->timestamps();

            $table->index(['room_count', 'private_elevator']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('penthouse_details');
    }
};
