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
            $table->renameColumn('morfeus_receipt_number', 'deposit_reference');
            $table->string('deposit_evidence_path')->nullable()->after('deposit_reference');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reported_collections', function (Blueprint $table) {
            $table->dropColumn('deposit_evidence_path');
            $table->renameColumn('deposit_reference', 'morfeus_receipt_number');
        });
    }
};
