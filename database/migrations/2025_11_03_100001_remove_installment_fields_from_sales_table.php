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
        Schema::table('sales', function (Blueprint $table) {
            // Drop foreign key and column for project_installment_plan_id
            if (Schema::hasColumn('sales', 'project_installment_plan_id')) {
                $table->dropConstrainedForeignId('project_installment_plan_id');
            }
            
            // Drop installment-related fields if they exist
            if (Schema::hasColumn('sales', 'down_payment')) {
                $table->dropColumn('down_payment');
            }
            if (Schema::hasColumn('sales', 'monthly_payment')) {
                $table->dropColumn('monthly_payment');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            // Re-add the columns if rolling back
            $table->foreignId('project_installment_plan_id')->nullable()->constrained()->onDelete('set null');
            $table->decimal('down_payment', 12, 2)->nullable();
            $table->decimal('monthly_payment', 12, 2)->nullable();
        });
    }
};

