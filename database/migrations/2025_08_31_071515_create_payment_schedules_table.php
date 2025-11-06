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
        Schema::create('payment_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->onDelete('cascade');
            $table->integer('payment_number');
            $table->date('scheduled_date');
            $table->decimal('scheduled_amount', 12, 2);
            $table->string('description');
            $table->enum('payment_type', ['down_payment', 'monthly', 'final', 'penalty']);
            $table->date('due_date');
            $table->decimal('penalty_rate', 5, 2)->default(0);
            $table->enum('status', ['pending', 'paid', 'overdue', 'cancelled', 'partial'])->default('pending');
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->decimal('remaining_amount', 12, 2);
            $table->integer('overdue_days')->default(0);
            $table->timestamps();

            $table->index(['sale_id', 'payment_number']);
            $table->index(['status', 'due_date']);
            $table->index('scheduled_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_schedules');
    }
};
