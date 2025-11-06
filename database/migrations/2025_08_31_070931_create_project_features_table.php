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
        Schema::create('project_features', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->onDelete('cascade');
            $table->string('feature_type'); // commercial, amenity, security, infrastructure, etc.
            $table->string('name'); // "Коммерческие помещения", "Система отопления"
            $table->string('icon')->nullable(); // Иконка особенности
            $table->text('description')->nullable(); // Детальное описание
            $table->boolean('is_featured')->default(false); // Выделенная особенность
            $table->integer('sort_order')->default(0); // Порядок отображения
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['project_id', 'feature_type']);
            $table->index(['project_id', 'is_featured']);
            $table->index(['project_id', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('project_features');
    }
};
