<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('onec_connections', function (Blueprint $table) {
            $table->id();
            $table->string('project_code', 50)->unique()->comment('Уникальный код проекта');
            $table->string('project_name')->comment('Название проекта');
            $table->string('base_url', 500)->comment('URL API проекта в 1С');
            $table->string('username', 100)->comment('Логин для подключения');
            $table->text('password_encrypted')->comment('Зашифрованный пароль');
            $table->integer('timeout')->default(30)->comment('Таймаут подключения в секундах');
            $table->boolean('is_active')->default(true)->comment('Активность подключения');
            $table->timestamp('last_successful_connection')->nullable()->comment('Последнее успешное подключение');
            $table->timestamps();

            // Индексы
            $table->index(['project_code', 'is_active']);
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('onec_connections');
    }
};
