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
        Schema::create('payment_promise_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_promise_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 30);
            $table->string('previous_status', 30)->nullable();
            $table->string('new_status', 30);
            $table->date('promised_for')->nullable();
            $table->decimal('promised_amount', 18, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['payment_promise_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_promise_events');
    }
};
