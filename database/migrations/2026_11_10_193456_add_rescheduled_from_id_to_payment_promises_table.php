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
        Schema::table('payment_promises', function (Blueprint $table) {
            $table->foreignId('rescheduled_from_id')
                ->nullable()
                ->after('collection_action_id')
                ->constrained('payment_promises')
                ->nullOnDelete();
            $table->unique('rescheduled_from_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payment_promises', function (Blueprint $table) {
            $table->dropUnique(['rescheduled_from_id']);
            $table->dropConstrainedForeignId('rescheduled_from_id');
        });
    }
};
