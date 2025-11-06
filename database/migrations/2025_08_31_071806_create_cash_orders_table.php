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
        Schema::create('cash_orders', function (Blueprint $table) {
            $table->id();
            $table->uuid('external_id')->nullable()->unique();
            $table->string('pko_number')->unique();
            $table->date('issue_date');
            $table->decimal('total_amount', 12, 2);
            $table->string('currency', 3)->default('USD');
            $table->string('payer_name');
            $table->string('payer_passport')->nullable();
            $table->text('purpose');
            $table->foreignId('cashier_id')->constrained('users')->onDelete('restrict');
            $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('restrict');
            $table->foreignId('sales_office_id')->nullable()->constrained()->onDelete('set null');
            $table->enum('status', ['draft', 'issued', 'cancelled', 'archived'])->default('draft');
            $table->string('file_path')->nullable();
            $table->boolean('is_correction')->default(false);
            $table->foreignId('corrects_pko_id')->nullable()->constrained('cash_orders')->onDelete('set null');
            $table->string('fiscal_receipt_number')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('last_sync_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'issue_date']);
            $table->index('pko_number');
            $table->index('external_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cash_orders');
    }
};
