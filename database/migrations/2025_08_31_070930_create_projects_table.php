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
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('external_id')->nullable()->unique();
            
            // Основная информация
            $table->string('title');
            $table->text('description')->nullable();
            $table->foreignId('client_id')->constrained()->onDelete('cascade');
            $table->foreignId('manager_id')->constrained('users')->onDelete('restrict');
            $table->foreignId('city_id')->nullable()->constrained()->onDelete('set null');
            $table->enum('status', ['planning', 'in_progress', 'on_hold', 'completed', 'cancelled'])->default('planning');
            $table->string('address')->nullable();
            
            // Недвижимость специфичные поля
            $table->integer('apartments_count')->default(0);
            $table->decimal('price_from', 10, 2)->nullable();
            $table->string('delivery_quarter')->nullable(); // "IV квартал 2027"
            $table->enum('class_type', ['economy', 'comfort', 'comfort_plus', 'business', 'premium'])->nullable();
            $table->enum('building_type', ['panel', 'brick', 'monolith', 'frame'])->default('monolith');
            $table->decimal('ceiling_height', 3, 1)->nullable(); // 3.0 метра
            
            // Медиа контент
            $table->string('logo')->nullable();
            $table->string('genplan_2d_image')->nullable();
            $table->string('genplan_3d_image')->nullable();
            $table->string('brochure_url')->nullable();
            
            // Координаты для карты
            $table->json('location_coordinates')->nullable(); // {"lat": 40.2831, "lng": 69.6317}
            
            // Административные поля
            $table->decimal('budget', 15, 2)->nullable();
            $table->date('start_date')->nullable();
            $table->date('planned_end_date')->nullable();
            $table->date('actual_end_date')->nullable();
            $table->integer('completion_percentage')->default(0);
            $table->timestamp('oneC_last_sync')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'city_id']);
            $table->index(['client_id', 'status']);
            $table->index(['class_type', 'status']);
            $table->index('external_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
