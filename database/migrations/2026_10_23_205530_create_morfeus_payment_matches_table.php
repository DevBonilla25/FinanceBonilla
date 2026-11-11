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
        Schema::create('morfeus_payment_matches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reported_collection_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('morfeus_receipt_id');
            $table->string('morfeus_receipt_number', 50)->nullable();
            $table->dateTime('morfeus_paid_at');
            $table->decimal('matched_amount', 18, 2);
            $table->string('match_method', 20)->default('automatic');
            $table->decimal('confidence', 5, 2)->default(100);
            $table->foreignId('matched_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['reported_collection_id', 'morfeus_receipt_id'], 'reported_receipt_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('morfeus_payment_matches');
    }
};
