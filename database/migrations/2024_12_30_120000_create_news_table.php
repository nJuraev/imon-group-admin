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
        Schema::create('news', function (Blueprint $table) {
            $table->id();
            $table->string('title')->comment('Заголовок новости');
            $table->string('slug')->unique()->comment('URL-slug');
            $table->text('content')->comment('Полный текст новости');
            $table->text('excerpt')->nullable()->comment('Краткое описание');
            $table->string('featured_image')->nullable()->comment('Главное изображение');
            $table->enum('category', [
                'company_news',
                'promotions', 
                'events'
            ])->default('company_news')->comment('Категория новости');
            $table->boolean('is_featured')->default(false)->comment('Рекомендуемая новость');
            $table->integer('views_count')->default(0)->comment('Количество просмотров');
            $table->timestamp('published_at')->nullable()->comment('Дата публикации');
            $table->timestamps();

            // Индексы для производительности
            $table->index(['published_at', 'is_featured']);
            $table->index(['category', 'published_at']);
            $table->index('slug');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('news');
    }
};

