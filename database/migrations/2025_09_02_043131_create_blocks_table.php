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
        Schema::create('blocks', function (Blueprint $table) {
            $table->id();
            $table->uuid('external_id')->unique()->comment('ID из 1С');
            $table->foreignId('project_id')->constrained('projects')->onDelete('cascade');
            $table->string('name')->comment('Название блока (например, "Блок А")');
            $table->string('identifier')->comment('Идентификатор блока (A, B, C, etc.)');
            $table->integer('floors')->default(1)->comment('Количество этажей');
            $table->integer('apartments_per_floor')->default(0)->comment('Квартир на этаже');
            $table->integer('total_apartments')->default(0)->comment('Общее количество квартир');
            $table->integer('sold_apartments')->default(0)->comment('Продано квартир');
            $table->string('construction_status')->default('planning')->comment('Статус строительства');
            $table->json('amenities')->nullable()->comment('Удобства блока');
            $table->text('description')->nullable()->comment('Описание блока');
            $table->decimal('ceiling_height', 3, 1)->nullable()->comment('Высота потолков (м)');
            $table->boolean('has_elevator')->default(false)->comment('Наличие лифта');
            $table->boolean('has_parking')->default(false)->comment('Наличие парковки');
            $table->timestamp('last_sync_at')->nullable()->comment('Последняя синхронизация с 1С');
            $table->timestamps();
            
            $table->index(['project_id', 'identifier']);
            $table->index('external_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('blocks');
    }
};
