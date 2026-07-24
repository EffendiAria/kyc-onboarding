<?php

namespace App\Http\Controllers\Onboarding;

use App\Models\OnboardingCase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApplicantConfirmationController extends OnboardingStepController
{
    public function show(OnboardingCase $case): View|RedirectResponse
    {
        if ($redirect = $this->guard($case, 'applicant_confirmation')) {
            return $redirect;
        }

        $case->load('companyProfile.companyParties');
        $applicant = $case->applicantProfile;

        return view('onboarding.applicant-confirmation', compact('case', 'applicant'));
    }

    public function store(Request $request, OnboardingCase $case): RedirectResponse
    {
        if ($redirect = $this->guard($case, 'applicant_confirmation')) {
            return $redirect;
        }

        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'id_number' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'mobile' => ['required', 'string', 'max:50'],
            'capacity' => ['required', 'in:director,company_secretary,employee,external_professional,other'],
            'relationship_to_company' => ['required', 'string', 'max:255'],
            'linked_party_id' => ['nullable', 'exists:company_parties,id'],
        ]);

        $case->applicantProfile()->updateOrCreate([], [
            ...$data,
            'authentication_source' => 'singpass',
        ]);

        $this->orchestrator()->markStepComplete($case, 'applicant_confirmation');

        return redirect()->route('onboarding.authorisation', $case);
    }
}
