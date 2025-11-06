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
        Schema::table('payment_plans', function (Blueprint $table) {
            // Drop old global plan fields
            $table->dropColumn([
                'name',
                'applicable_property_types',
                'terms',
                'is_active',
                'min_property_price',
                'max_property_price',
                'interest_rate',
            ]);
            
            // Add new client-specific plan fields
            $table->foreignId('project_installment_plan_id')->after('external_id')->constrained()->onDelete('restrict');
            $table->foreignId('sale_id')->after('project_installment_plan_id')->constrained()->onDelete('cascade');
            $table->foreignId('client_id')->after('sale_id')->constrained()->onDelete('cascade');
            
            // Payment plan calculation fields
            $table->decimal('price_per_sqm', 10, 2)->after('client_id');
            $table->decimal('monthly_payment_amount', 12, 2)->after('down_payment_percent');
            
            // Dates
            $table->date('start_date')->after('monthly_payment_amount');
            $table->date('expected_end_date')->after('start_date');
            
            // Add new indexes
            $table->index(['sale_id', 'client_id']);
            $table->index('project_installment_plan_id');
            $table->index('start_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payment_plans', function (Blueprint $table) {
            // Drop new indexes first
            $table->dropIndex('payment_plans_sale_id_client_id_index');
            $table->dropIndex('payment_plans_project_installment_plan_id_index');
            $table->dropIndex('payment_plans_start_date_index');
            
            // Drop new fields
            $table->dropForeign(['project_installment_plan_id']);
            $table->dropForeign(['sale_id']);
            $table->dropForeign(['client_id']);
            $table->dropColumn([
                'project_installment_plan_id',
                'sale_id',
                'client_id',
                'price_per_sqm',
                'monthly_payment_amount',
                'start_date',
                'expected_end_date',
            ]);
            
            // Restore old fields
            $table->string('name')->after('external_id');
            $table->decimal('interest_rate', 5, 2)->default(0)->after('down_payment_percent');
            $table->json('applicable_property_types')->nullable()->after('interest_rate');
            $table->text('terms')->nullable()->after('applicable_property_types');
            $table->boolean('is_active')->default(true)->after('terms');
            $table->decimal('min_property_price', 12, 2)->nullable()->after('is_active');
            $table->decimal('max_property_price', 12, 2)->nullable()->after('min_property_price');
            
          
        });
    }
};

