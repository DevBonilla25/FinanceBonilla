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
        Schema::create('collection_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('portfolio_cutoff_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('portfolio_cutoff_item_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('collector_id')->constrained('users');
            $table->string('channel', 30);
            $table->string('result', 40);
            $table->text('notes');
            $table->dateTime('managed_at');
            $table->dateTime('next_action_at')->nullable();
            $table->decimal('reported_amount', 18, 2)->nullable();
            $table->string('evidence_path')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'managed_at']);
            $table->index(['collector_id', 'managed_at']);
            $table->index(['customer_id', 'managed_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('collection_actions');
    }
};
