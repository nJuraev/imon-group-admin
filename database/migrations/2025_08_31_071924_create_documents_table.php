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
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('documentable_id');
            $table->string('documentable_type');
            $table->enum('document_type', ['contract', 'certificate', 'invoice', 'agreement', 'receipt']);
            $table->string('document_number')->nullable();
            $table->string('title');
            $table->string('file_path')->nullable();
            $table->integer('file_size')->nullable();
            $table->string('mime_type')->nullable();
            $table->foreignId('template_id')->nullable()->constrained('document_templates')->onDelete('set null');
            $table->timestamp('generated_at')->nullable();
            $table->timestamp('signed_at')->nullable();
            $table->enum('status', ['draft', 'generated', 'signed', 'archived', 'cancelled'])->default('draft');
            $table->integer('version')->default(1);
            $table->json('metadata')->nullable();
            $table->foreignId('created_by')->constrained('users')->onDelete('restrict');
            $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('restrict');
            $table->timestamps();

            $table->index(['documentable_type', 'documentable_id']);
            $table->index(['document_type', 'status']);
            $table->index('document_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
