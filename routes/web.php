<?php

use App\Http\Controllers\DownloadCollectionDepositEvidenceController;
use App\Http\Controllers\DownloadCollectionEvidenceController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/admin/reported-collections/{reportedCollection}/evidence', DownloadCollectionEvidenceController::class)
    ->middleware('auth')
    ->name('reported-collections.evidence');

Route::get('/admin/reported-collections/{reportedCollection}/deposit-evidence', DownloadCollectionDepositEvidenceController::class)
    ->middleware('auth')
    ->name('reported-collections.deposit-evidence');
