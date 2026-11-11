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
        Schema::create('payment_promises', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('portfolio_cutoff_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('collection_action_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('collector_id')->constrained('users');
            $table->date('promised_for');
            $table->decimal('promised_amount', 18, 2);
            $table->decimal('confirmed_amount', 18, 2)->default(0);
            $table->string('expected_payment_method', 50)->nullable();
            $table->string('status', 30)->default('pending');
            $table->timestamp('fulfilled_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'promised_for', 'status']);
            $table->index(['collector_id', 'promised_for']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_promises');
    }
};
