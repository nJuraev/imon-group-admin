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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->uuid('external_id')->nullable()->unique();
            $table->foreignId('sale_id')->constrained()->onDelete('cascade');
            $table->foreignId('payment_schedule_id')->nullable()->constrained()->onDelete('set null');
            $table->unsignedBigInteger('cash_order_id')->nullable();
            $table->date('payment_date');
            $table->decimal('amount', 12, 2);
            $table->enum('payment_method', ['cash', 'bank_transfer', 'card', 'crypto']);
            $table->string('transaction_reference')->nullable();
            $table->string('bank_name')->nullable();
            $table->string('account_number')->nullable();
            $table->foreignId('received_by')->constrained('users')->onDelete('restrict');
            $table->string('currency', 3)->default('USD');
            $table->decimal('exchange_rate', 10, 4)->nullable();
            $table->decimal('amount_in_base_currency', 12, 2);
            $table->decimal('penalty_amount', 12, 2)->default(0);
            $table->boolean('is_penalty_payment')->default(false);
            $table->string('receipt_number')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('last_sync_at')->nullable();
            $table->timestamps();

            $table->index(['sale_id', 'payment_date']);
            $table->index('payment_method');
            $table->index('external_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
