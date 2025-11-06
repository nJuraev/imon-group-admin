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
        Schema::table('payment_schedules', function (Blueprint $table) {
            // Drop the old sale_id index first (before dropping the column)
            if (Schema::hasColumn('payment_schedules', 'sale_id')) {
                $table->dropIndex('payment_schedules_sale_id_payment_number_index');
            }
            
            // Add new payment_plan_id foreign key
            $table->foreignId('payment_plan_id')->after('id')->constrained()->onDelete('cascade');
            
            // Add new index
            $table->index(['payment_plan_id', 'payment_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payment_schedules', function (Blueprint $table) {
            // Drop the payment_plan_id index first
            $table->dropIndex('payment_schedules_payment_plan_id_payment_number_index');
            
            // Drop the payment_plan_id foreign key and column
            $table->dropForeign(['payment_plan_id']);
            $table->dropColumn('payment_plan_id');
            
            // Re-add sale_id foreign key
            $table->foreignId('sale_id')->after('id')->constrained()->onDelete('cascade');
            
            // Restore original index
            $table->index(['sale_id', 'payment_number']);
        });
    }
};

