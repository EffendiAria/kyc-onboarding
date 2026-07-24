<?php

namespace App\Http\Controllers\Onboarding;

use App\Http\Controllers\Controller;
use App\Models\OnboardingCase;
use App\Services\Onboarding\OnboardingOrchestrator;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;

abstract class OnboardingStepController extends Controller
{
    protected function orchestrator(): OnboardingOrchestrator
    {
        return app(OnboardingOrchestrator::class);
    }

    /**
     * Guard against skipping ahead or editing a locked case. Returns a
     * redirect to bounce the applicant to the correct step, or null if the
     * requested step is accessible.
     */
    protected function guard(OnboardingCase $case, string $step): ?RedirectResponse
    {
        $orchestrator = $this->orchestrator();

        if (! $orchestrator->canAccessStep($case, $step)) {
            if ($orchestrator->isLocked($case)) {
                return redirect()->route('onboarding.complete', $case);
            }

            return redirect()->route($this->routeNameForStep($case->current_step), $case);
        }

        return null;
    }

    protected function routeNameForStep(string $step): string
    {
        return match ($step) {
            'landing' => 'onboarding.landing',
            'source_selection' => 'onboarding.source-selection',
            'business_information' => 'onboarding.business-information',
            'kyc_questionnaire' => 'onboarding.kyc-questionnaire',
            'documents' => 'onboarding.documents',
            'review' => 'onboarding.review',
            'declarations' => 'onboarding.declarations',
            'applicant_confirmation' => 'onboarding.applicant-confirmation',
            'authorisation' => 'onboarding.authorisation',
            'submission_complete' => 'onboarding.complete',
        };
    }
}
