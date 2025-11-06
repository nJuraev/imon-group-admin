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
        Schema::table('news', function (Blueprint $table) {
            // Remove featured_image column - will use Spatie Media Library instead
            $table->dropColumn('featured_image');
            
            // Add is_active column for active/inactive status
            $table->boolean('is_active')->default(true)->after('is_featured')->comment('Активна ли новость');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('news', function (Blueprint $table) {
            // Restore featured_image column
            $table->string('featured_image')->nullable()->after('excerpt')->comment('Главное изображение');
            
            // Remove is_active column
            $table->dropColumn('is_active');
        });
    }
};
