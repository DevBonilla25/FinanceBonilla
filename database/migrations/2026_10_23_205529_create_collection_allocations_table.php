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
        Schema::create('collection_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reported_collection_id')->constrained()->cascadeOnDelete();
            $table->foreignId('portfolio_cutoff_item_id')->constrained()->restrictOnDelete();
            $table->decimal('reported_amount', 18, 2);
            $table->decimal('confirmed_amount', 18, 2)->default(0);
            $table->timestamps();

            $table->unique(['reported_collection_id', 'portfolio_cutoff_item_id'], 'collection_allocation_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('collection_allocations');
    }
};
