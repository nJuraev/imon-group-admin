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
        Schema::create('project_infrastructure', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->onDelete('cascade');
            $table->enum('type', ['shop', 'gym', 'park', 'school', 'hospital', 'transport', 'restaurant', 'entertainment', 'other']);
            $table->string('name'); // "LC WAikiki", "Фитнес центр"
            $table->string('address')->nullable(); // Адрес объекта
            $table->json('coordinates')->nullable(); // {"lat": 40.2831, "lng": 69.6317}
            $table->integer('distance_meters')->nullable(); // Расстояние в метрах
            $table->string('icon')->nullable(); // Иконка для карты
            $table->text('description')->nullable(); // Описание объекта
            $table->string('website_url')->nullable(); // Сайт объекта
            $table->string('phone')->nullable(); // Телефон
            $table->json('working_hours')->nullable(); // Часы работы
            $table->decimal('rating', 2, 1)->nullable(); // Рейтинг 1.0-5.0
            $table->boolean('is_featured')->default(false); // Выделенный объект
            $table->timestamps();

            $table->index(['project_id', 'type']);
            $table->index(['project_id', 'distance_meters']);
            $table->index(['project_id', 'is_featured']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('project_infrastructure');
    }
};
