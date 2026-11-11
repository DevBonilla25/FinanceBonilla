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
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('morfeus_id');
            $table->string('identification', 25)->nullable();
            $table->string('name', 250);
            $table->string('business_name', 250)->nullable();
            $table->string('address', 500)->nullable();
            $table->string('phone', 80)->nullable();
            $table->string('email', 250)->nullable();
            $table->decimal('credit_limit', 18, 2)->default(0);
            $table->unsignedInteger('credit_days')->default(0);
            $table->unsignedBigInteger('morfeus_seller_id')->nullable();
            $table->boolean('credit_blocked')->default(false);
            $table->boolean('is_vip')->default(false);
            $table->string('source_status', 10)->nullable();
            $table->timestamp('source_updated_at')->nullable();
            $table->timestamp('synced_at');
            $table->timestamps();

            $table->unique(['company_id', 'morfeus_id']);
            $table->index(['company_id', 'identification']);
            $table->index(['company_id', 'name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
