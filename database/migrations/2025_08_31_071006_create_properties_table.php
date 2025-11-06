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
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->uuid('external_id')->unique();
            $table->foreignId('project_id')->constrained()->onDelete('cascade');
            $table->enum('property_type', ['apartment', 'commercial', 'parking', 'storage', 'penthouse']);
            $table->string('block')->nullable();
            $table->decimal('area', 8, 2);
            $table->integer('floor')->nullable();
            $table->decimal('price_per_sqm', 8, 2);
            $table->enum('status', ['available', 'reserved', 'sold'])->default('available');
            $table->unsignedBigInteger('propertyable_id');
            $table->string('propertyable_type');
            $table->timestamp('last_sync_at')->nullable();
            $table->timestamps();

            $table->index('external_id');
            $table->index(['project_id', 'property_type']);
            $table->index(['propertyable_type', 'propertyable_id']);
            $table->index(['status', 'property_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};
