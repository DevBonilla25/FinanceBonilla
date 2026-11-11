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
        Schema::create('receivable_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->string('source_type', 30);
            $table->unsignedBigInteger('morfeus_id');
            $table->string('document_number', 50);
            $table->dateTime('issued_at');
            $table->dateTime('due_at')->nullable();
            $table->decimal('original_amount', 18, 2);
            $table->decimal('current_balance', 18, 2);
            $table->unsignedBigInteger('morfeus_point_of_sale_id')->nullable();
            $table->unsignedBigInteger('morfeus_seller_id')->nullable();
            $table->string('source_status', 10)->nullable();
            $table->timestamp('synced_at');
            $table->timestamps();

            $table->unique(['company_id', 'source_type', 'morfeus_id'], 'receivable_source_unique');
            $table->index(['company_id', 'current_balance', 'due_at'], 'receivable_portfolio_index');
            $table->index(['customer_id', 'due_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('receivable_documents');
    }
};
