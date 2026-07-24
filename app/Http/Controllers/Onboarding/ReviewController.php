<?php

namespace App\Http\Controllers\Onboarding;

use App\Models\OnboardingCase;
use App\Services\Onboarding\DocumentRequirementResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ReviewController extends OnboardingStepController
{
    public function show(OnboardingCase $case, DocumentRequirementResolver $resolver): View|RedirectResponse
    {
        if ($redirect = $this->guard($case, 'review')) {
            return $redirect;
        }

        $case->load('companyProfile.companyParties', 'kycAnswers.kycQuestion', 'supportingDocuments');

        $requirements = $resolver->resolve($case);
        $uploadedKeys = $case->supportingDocuments->where('status', 'uploaded')->pluck('requirement_key');
        $missingDocuments = collect($requirements)->reject(fn ($r) => $uploadedKeys->contains($r['key']));

        $warnings = [];
        if (! empty($case->companyProfile?->discrepancies)) {
            $warnings[] = 'Some registry-sourced fields were corrected by the applicant. These discrepancies are recorded for staff review and did not overwrite the original registry data.';
        }

        return view('onboarding.review', compact('case', 'missingDocuments', 'warnings'));
    }

    public function store(OnboardingCase $case): RedirectResponse
    {
        if ($redirect = $this->guard($case, 'review')) {
            return $redirect;
        }

        $this->orchestrator()->markStepComplete($case, 'review');

        return redirect()->route('onboarding.declarations', $case);
    }
}
