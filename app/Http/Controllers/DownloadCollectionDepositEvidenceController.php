<?php

namespace App\Http\Controllers;

use App\Models\ReportedCollection;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DownloadCollectionDepositEvidenceController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(ReportedCollection $reportedCollection): StreamedResponse
    {
        $user = auth()->user();
        $canAccessCompany = $user?->can('manage_companies')
            || $user?->companies()->whereKey($reportedCollection->company_id)->exists();
        $canAccessCollection = $user?->can('reconcile_collections')
            || ($user?->can('report_collections') && $reportedCollection->collector_id === $user->id);

        abort_unless($canAccessCompany && $canAccessCollection, 403);
        abort_if(blank($reportedCollection->deposit_evidence_path), 404);

        $disk = Storage::disk(config('filesystems.default'));
        abort_unless($disk->exists($reportedCollection->deposit_evidence_path), 404);

        return $disk->download($reportedCollection->deposit_evidence_path);
    }
}
