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
        // Обновляем таблицу projects
        Schema::table('projects', function (Blueprint $table) {
            // Переименуем oneC_last_sync в last_sync_at для консистентности
            $table->renameColumn('oneC_last_sync', 'last_sync_at');
            
            // Удаляем поле oneC_id, если оно есть (из модели видно что оно должно быть)
            if (Schema::hasColumn('projects', 'oneC_id')) {
                $table->dropColumn('oneC_id');
            }
        });

        // Обновляем таблицу properties - убираем поле block и добавляем связь с таблицей blocks
        Schema::table('properties', function (Blueprint $table) {
            // Добавляем связь с блоками
            $table->foreignId('block_id')->nullable()->constrained('blocks')->onDelete('set null')->comment('ID блока');
            
            // Убираем старое поле block, если оно есть
            if (Schema::hasColumn('properties', 'block')) {
                $table->dropColumn('block');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Возвращаем изменения в таблице properties
        Schema::table('properties', function (Blueprint $table) {
            // Возвращаем поле block
            $table->string('block')->nullable()->comment('Блок/корпус');
            
            // Удаляем связь с блоками
            $table->dropForeign(['block_id']);
            $table->dropColumn('block_id');
        });

        // Возвращаем изменения в таблице projects
        Schema::table('projects', function (Blueprint $table) {
            // Возвращаем обратно oneC_last_sync
            $table->renameColumn('last_sync_at', 'oneC_last_sync');
            
            // Возвращаем поле oneC_id
            $table->string('oneC_id')->nullable();
        });
    }
};
