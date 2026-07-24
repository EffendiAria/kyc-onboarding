<?php

use App\Http\Controllers\Onboarding\ApplicantConfirmationController;
use App\Http\Controllers\Onboarding\AuthorisationController;
use App\Http\Controllers\Onboarding\BusinessInformationController;
use App\Http\Controllers\Onboarding\DeclarationController;
use App\Http\Controllers\Onboarding\DocumentController;
use App\Http\Controllers\Onboarding\KycQuestionnaireController;
use App\Http\Controllers\Onboarding\LandingController;
use App\Http\Controllers\Onboarding\ReviewController;
use App\Http\Controllers\Onboarding\SourceSelectionController;
use App\Http\Controllers\Onboarding\SubmissionCompleteController;
use Illuminate\Support\Facades\Route;

// Public applicant flow. No Laravel auth() — applicants are identified by the
// OnboardingCase's resume_token, not a user account.
Route::prefix('onboarding')->name('onboarding.')->group(function () {
    Route::get('/', [LandingController::class, 'show'])->name('landing');
    Route::post('/', [LandingController::class, 'start'])->name('landing.start');
    Route::post('/resume', [LandingController::class, 'resume'])->name('landing.resume');

    Route::get('/{case}/source-selection', [SourceSelectionController::class, 'show'])->name('source-selection');
    Route::post('/{case}/source-selection', [SourceSelectionController::class, 'store'])->name('source-selection.store');

    // Fixed, non-parameterised path: this is what gets registered with
    // Singpass as the redirect_uri, so it cannot contain a {case} segment —
    // the callback recovers which case it belongs to from the `state` value
    // instead (see MyInfoBusinessAuthenticator).
    Route::get('/source-selection/callback', [SourceSelectionController::class, 'callback'])->name('source-selection.callback');

    Route::get('/{case}/business-information', [BusinessInformationController::class, 'show'])->name('business-information');
    Route::post('/{case}/business-information', [BusinessInformationController::class, 'store'])->name('business-information.store');

    Route::get('/{case}/kyc-questionnaire', [KycQuestionnaireController::class, 'show'])->name('kyc-questionnaire');
    Route::post('/{case}/kyc-questionnaire', [KycQuestionnaireController::class, 'store'])->name('kyc-questionnaire.store');

    Route::get('/{case}/documents', [DocumentController::class, 'show'])->name('documents');
    Route::post('/{case}/documents', [DocumentController::class, 'store'])->name('documents.store');

    Route::get('/{case}/review', [ReviewController::class, 'show'])->name('review');
    Route::post('/{case}/review', [ReviewController::class, 'store'])->name('review.store');

    Route::get('/{case}/declarations', [DeclarationController::class, 'show'])->name('declarations');
    Route::post('/{case}/declarations', [DeclarationController::class, 'store'])->name('declarations.store');

    Route::get('/{case}/applicant-confirmation', [ApplicantConfirmationController::class, 'show'])->name('applicant-confirmation');
    Route::post('/{case}/applicant-confirmation', [ApplicantConfirmationController::class, 'store'])->name('applicant-confirmation.store');

    Route::get('/{case}/authorisation', [AuthorisationController::class, 'show'])->name('authorisation');
    Route::post('/{case}/authorisation', [AuthorisationController::class, 'authorise'])->name('authorisation.authorise');

    Route::get('/{case}/complete', [SubmissionCompleteController::class, 'show'])->name('complete');
});
