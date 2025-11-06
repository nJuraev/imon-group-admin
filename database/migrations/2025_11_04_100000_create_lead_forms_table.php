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
        Schema::create('lead_forms', function (Blueprint $table) {
            $table->id();
            $table->uuid('external_id')->nullable()->unique();
            $table->string('name');
            $table->string('phone');
            $table->string('email')->nullable();
            $table->string('interest_type'); // PHP Enum: InterestType
            $table->foreignId('project_id')->nullable()->constrained('projects')->onDelete('set null');
            $table->foreignId('property_id')->nullable()->constrained('properties')->onDelete('set null');
            $table->json('budget_range')->nullable();
            $table->text('message')->nullable();
            $table->string('source')->default('website'); // PHP Enum: LeadSource
            $table->string('status')->default('new'); // PHP Enum: LeadStatus
            $table->foreignId('manager_id')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('client_id')->nullable()->constrained('clients')->onDelete('set null');
            $table->timestamp('follow_up_date')->nullable();
            $table->timestamp('contacted_at')->nullable();
            $table->timestamp('converted_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('last_sync_at')->nullable();
            $table->timestamps();

            // Индексы для производительности
            $table->index(['status', 'created_at']);
            $table->index(['manager_id', 'status']);
            $table->index(['project_id', 'interest_type']);
            $table->index('phone');
            $table->index('external_id');
            $table->index('source');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lead_forms');
    }
};

