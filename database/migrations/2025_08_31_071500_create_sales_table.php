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
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->uuid('external_id')->nullable()->unique();
            $table->foreignId('project_id')->constrained()->onDelete('cascade');
            $table->foreignId('property_id')->constrained()->onDelete('cascade');
            $table->foreignId('client_id')->constrained()->onDelete('cascade');
            $table->foreignId('manager_id')->constrained('users')->onDelete('restrict');
            $table->integer('contract_number')->unique();
            $table->decimal('price_per_sqm', 8, 2);
            $table->decimal('total_price', 12, 2);
            $table->decimal('discount_amount', 12, 2)->nullable();
            $table->decimal('final_price', 12, 2);
            $table->date('sale_date');
            $table->foreignId('payment_plan_id')->nullable()->constrained()->onDelete('set null');
            $table->decimal('down_payment', 12, 2)->nullable();
            $table->decimal('monthly_payment', 12, 2)->nullable();
            $table->decimal('remaining_balance', 12, 2)->default(0);
            $table->enum('status', ['draft', 'contract_signed', 'in_payment', 'completed', 'cancelled'])->default('draft');
            $table->decimal('commission_rate', 5, 2)->nullable();
            $table->decimal('commission_amount', 12, 2)->nullable();
            $table->boolean('commission_paid')->default(false);
            $table->date('expected_completion_date')->nullable();
            $table->timestamp('contract_signed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('last_sync_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'client_id']);
            $table->index(['project_id', 'property_id']);
            $table->index('external_id');
            $table->index('contract_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
