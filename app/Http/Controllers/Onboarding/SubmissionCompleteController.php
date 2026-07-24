<?php

namespace App\Http\Controllers\Onboarding;

use App\Models\OnboardingCase;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SubmissionCompleteController extends OnboardingStepController
{
    public function show(OnboardingCase $case): View|RedirectResponse
    {
        if (! $this->orchestrator()->isLocked($case)) {
            return redirect()->route($this->routeNameForStep($case->current_step), $case);
        }

        $case->load('companyProfile', 'applicantProfile');

        return view('onboarding.submission-complete', compact('case'));
    }
}
