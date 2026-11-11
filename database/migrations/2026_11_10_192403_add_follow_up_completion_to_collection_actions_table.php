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
        Schema::table('collection_actions', function (Blueprint $table) {
            $table->timestamp('followed_up_at')->nullable()->after('next_action_at');
            $table->foreignId('followed_up_by_action_id')
                ->nullable()
                ->after('followed_up_at')
                ->constrained('collection_actions')
                ->nullOnDelete();
            $table->index(['collector_id', 'followed_up_at', 'next_action_at'], 'collection_actions_follow_up_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('collection_actions', function (Blueprint $table) {
            $table->dropIndex('collection_actions_follow_up_index');
            $table->dropConstrainedForeignId('followed_up_by_action_id');
            $table->dropColumn('followed_up_at');
        });
    }
};
