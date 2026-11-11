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
        Schema::create('collection_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('portfolio_cutoff_id')->constrained()->cascadeOnDelete();
            $table->foreignId('collector_id')->constrained('users');
            $table->foreignId('assigned_by')->constrained('users');
            $table->string('priority', 20)->default('normal');
            $table->timestamp('assigned_at');
            $table->date('due_date')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('status', 30)->default('assigned');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['collector_id', 'status', 'due_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('collection_assignments');
    }
};
