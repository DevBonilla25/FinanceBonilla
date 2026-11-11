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
        Schema::table('reported_collections', function (Blueprint $table) {
            $table->foreignId('replacement_of_id')->nullable()->after('collection_action_id')->constrained('reported_collections')->nullOnDelete();
            $table->unique('replacement_of_id');
            $table->string('bank_name', 100)->nullable()->after('payment_method');
            $table->string('account_number', 50)->nullable()->after('bank_name');
            $table->string('check_number', 100)->nullable()->after('reference');
            $table->date('check_due_date')->nullable()->after('check_number');
            $table->timestamp('deposited_at')->nullable()->after('check_due_date');
            $table->timestamp('cleared_at')->nullable()->after('deposited_at');
            $table->string('morfeus_receipt_number', 100)->nullable()->after('cleared_at');
            $table->index(['payment_method', 'verification_status', 'check_due_date'], 'collections_check_workflow_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reported_collections', function (Blueprint $table) {
            $table->dropIndex('collections_check_workflow_index');
            $table->dropUnique(['replacement_of_id']);
            $table->dropConstrainedForeignId('replacement_of_id');
            $table->dropColumn(['bank_name', 'account_number', 'check_number', 'check_due_date', 'deposited_at', 'cleared_at', 'morfeus_receipt_number']);
        });
    }
};
