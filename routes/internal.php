<?php

use App\Http\Controllers\Internal\AuthController;
use App\Http\Controllers\Internal\CaseController;
use App\Http\Controllers\Internal\DocumentController;
use App\Http\Controllers\Internal\SignSimulatorController;
use Illuminate\Support\Facades\Route;

// Internal staff pipeline. Never accessible without auth + role:staff, and
// no controller here is ever referenced from the public Onboarding namespace.
Route::prefix('internal')->name('internal.')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

    Route::middleware(['auth', 'role:staff'])->group(function () {
        Route::get('/cases', [CaseController::class, 'index'])->name('cases.index');
        Route::get('/documents', [DocumentController::class, 'index'])->name('documents.index');
        Route::get('/documents/{document}', [DocumentController::class, 'download'])->name('documents.download');
        Route::get('/cases/{case}', [CaseController::class, 'show'])->name('cases.show');
        Route::get('/cases/{case}/documents/{document}', [CaseController::class, 'downloadDocument'])->name('cases.documents.download');
        Route::post('/cases/{case}/approve-compliance', [CaseController::class, 'approveCompliance'])->name('cases.approve-compliance');
        Route::get('/cases/{case}/appointment-letter', [CaseController::class, 'downloadAppointmentLetter'])->name('cases.appointment-letter.download');
        Route::post('/cases/{case}/send-for-signature', [CaseController::class, 'sendForSignature'])->name('cases.send-for-signature');
        Route::get('/cases/{case}/agreement', [CaseController::class, 'downloadAgreement'])->name('cases.agreement.download');

        Route::get('/sign-simulator/{requestId}', [SignSimulatorController::class, 'show'])->name('sign-simulator.show');
        Route::post('/sign-simulator/{requestId}/confirm', [SignSimulatorController::class, 'confirm'])->name('sign-simulator.confirm');
        Route::get('/sign-simulator/{requestId}/signed-doc', [SignSimulatorController::class, 'signedDoc'])->name('sign-simulator.signed-doc');
    });
});
