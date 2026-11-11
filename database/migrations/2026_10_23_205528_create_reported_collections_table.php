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
        Schema::create('reported_collections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('portfolio_cutoff_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('collector_id')->constrained('users');
            $table->foreignId('collection_action_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('reported_at');
            $table->decimal('reported_amount', 18, 2);
            $table->decimal('confirmed_amount', 18, 2)->default(0);
            $table->string('payment_method', 50)->nullable();
            $table->string('reference', 100)->nullable();
            $table->string('evidence_path')->nullable();
            $table->string('verification_status', 30)->default('pending');
            $table->text('notes')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'reported_at', 'verification_status'], 'collections_verification_index');
            $table->index(['collector_id', 'reported_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reported_collections');
    }
};
