<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->unsignedBigInteger('portfolio_cutoff_sequence')->default(0);
        });

        DB::table('companies')->select('id')->orderBy('id')->get()->each(function (object $company): void {
            $cutoffIds = DB::table('portfolio_cutoffs')
                ->where('company_id', $company->id)
                ->orderBy('id')
                ->pluck('id');

            $cutoffIds->each(function (int $cutoffId): void {
                DB::table('portfolio_cutoffs')->where('id', $cutoffId)->update([
                    'number' => 'TMP-'.$cutoffId,
                ]);
            });

            $cutoffIds->values()->each(function (int $cutoffId, int $index): void {
                DB::table('portfolio_cutoffs')->where('id', $cutoffId)->update([
                    'number' => sprintf('COR-%04d', $index + 1),
                ]);
            });

            DB::table('companies')->where('id', $company->id)->update([
                'portfolio_cutoff_sequence' => $cutoffIds->count(),
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn('portfolio_cutoff_sequence');
        });
    }
};
