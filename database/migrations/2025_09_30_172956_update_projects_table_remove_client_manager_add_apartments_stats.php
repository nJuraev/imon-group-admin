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
        Schema::table('projects', function (Blueprint $table) {
            // Удаляем поля client_id и manager_id (связи с клиентами и менеджерами)
            $table->dropForeign(['client_id']);
            $table->dropForeign(['manager_id']);
            $table->dropColumn(['client_id', 'manager_id']);
            
            // Добавляем поля статистики квартир из 1С
            $table->integer('sold')->default(0)->after('description')->comment('Количество проданных квартир из 1С');
            $table->integer('reserved')->default(0)->after('sold')->comment('Количество квартир в резерве из 1С');
            $table->integer('free')->default(0)->after('reserved')->comment('Количество свободных квартир из 1С');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            // Удаляем поля статистики квартир
            $table->dropColumn(['sold', 'reserved', 'free']);
            
            // Восстанавливаем поля client_id и manager_id
            $table->foreignId('client_id')->nullable()->after('description')->constrained('clients')->onDelete('set null');
            $table->foreignId('manager_id')->nullable()->after('client_id')->constrained('users')->onDelete('set null');
        });
    }
};
