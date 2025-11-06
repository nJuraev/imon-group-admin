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
        Schema::table('project_installment_plans', function (Blueprint $table) {
            $table->string('external_id')->nullable()->unique()->after('id');
            $table->timestamp('last_sync_at')->nullable()->after('updated_at');
            
            $table->index('external_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('project_installment_plans', function (Blueprint $table) {
            $table->dropIndex(['external_id']);
            $table->dropColumn(['external_id', 'last_sync_at']);
        });
    }
};

