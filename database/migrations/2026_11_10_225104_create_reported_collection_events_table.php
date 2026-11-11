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
        Schema::create('reported_collection_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reported_collection_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 30);
            $table->string('previous_status', 30)->nullable();
            $table->string('new_status', 30);
            $table->decimal('confirmed_amount', 18, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['reported_collection_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reported_collection_events');
    }
};
