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
        Schema::create('portfolio_cutoff_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('portfolio_cutoff_id')->constrained()->cascadeOnDelete();
            $table->foreignId('receivable_document_id')->constrained()->restrictOnDelete();
            $table->string('document_number', 50);
            $table->dateTime('issued_at');
            $table->dateTime('due_at')->nullable();
            $table->decimal('original_amount', 18, 2);
            $table->decimal('balance_at_cutoff', 18, 2);
            $table->integer('days_overdue')->default(0);
            $table->string('aging_bucket', 20);
            $table->decimal('reported_collected_amount', 18, 2)->default(0);
            $table->decimal('confirmed_collected_amount', 18, 2)->default(0);
            $table->decimal('pending_amount', 18, 2);
            $table->string('management_status', 30)->default('pending');
            $table->timestamps();

            $table->unique(['portfolio_cutoff_id', 'receivable_document_id'], 'cutoff_document_unique');
            $table->index(['portfolio_cutoff_id', 'aging_bucket']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('portfolio_cutoff_items');
    }
};
