<?php

namespace App\Http\Controllers\Onboarding;

use App\Models\OnboardingCase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BusinessInformationController extends OnboardingStepController
{
    public function show(OnboardingCase $case): View|RedirectResponse
    {
        if ($redirect = $this->guard($case, 'business_information')) {
            return $redirect;
        }

        $case->load('companyProfile.companyParties');

        return view('onboarding.business-information', compact('case'));
    }

    public function store(Request $request, OnboardingCase $case): RedirectResponse
    {
        if ($redirect = $this->guard($case, 'business_information')) {
            return $redirect;
        }

        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'uen' => ['required', 'string', 'max:50'],
            'incorporation_date' => ['nullable', 'date'],
            'business_activity' => ['required', 'string', 'max:1000'],
            'registered_address' => ['required', 'string', 'max:1000'],
            'parties' => ['array'],
            'parties.*.role_type' => ['required', 'in:director,secretary,shareholder,authorised_representative'],
            'parties.*.name' => ['required', 'string', 'max:255'],
            'parties.*.id_type' => ['nullable', 'string', 'max:50'],
            'parties.*.id_number' => ['nullable', 'string', 'max:100'],
            'parties.*.party_kind' => ['required', 'in:individual,entity'],
            'parties.*.nationality' => ['nullable', 'string', 'max:100'],
            'parties.*.effective_interest' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $profile = $case->companyProfile;
        $source = $profile?->source ?? 'manual';
        $fieldSources = $profile?->field_sources ?? [];
        $existingData = $profile?->data ?? [];
        $discrepancies = $profile?->discrepancies ?? [];

        $companyFields = [
            'company_name' => $data['company_name'],
            'uen' => $data['uen'],
            'incorporation_date' => $data['incorporation_date'] ?? null,
            'business_activity' => $data['business_activity'],
            'registered_address' => $data['registered_address'],
        ];

        foreach ($companyFields as $key => $value) {
            $registrySourced = ($fieldSources[$key] ?? null) === 'myinfo_business';

            if ($registrySourced && ($existingData[$key] ?? null) !== $value) {
                $discrepancies[$key] = [
                    'original' => $existingData[$key] ?? null,
                    'corrected' => $value,
                    'corrected_by' => 'applicant',
                    'corrected_at' => now()->toIso8601String(),
                ];
                // Registry-sourced value is preserved; correction goes to discrepancies only.
                continue;
            }

            $existingData[$key] = $value;
            $fieldSources[$key] = $fieldSources[$key] ?? 'customer_entered';
        }

        $case->companyProfile()->updateOrCreate([], [
            'source' => $source,
            'data' => $existingData,
            'field_sources' => $fieldSources,
            'discrepancies' => $discrepancies,
        ]);

        $profile = $case->companyProfile;
        $profile->companyParties()->delete();

        foreach ($data['parties'] ?? [] as $party) {
            $profile->companyParties()->create([
                'role_type' => $party['role_type'],
                'name' => $party['name'],
                'id_type' => $party['id_type'] ?? null,
                'id_number' => $party['id_number'] ?? null,
                'party_kind' => $party['party_kind'],
                'nationality' => $party['nationality'] ?? null,
                'effective_interest' => $party['effective_interest'] ?? null,
                'source' => 'customer_entered',
            ]);
        }

        $this->orchestrator()->markStepComplete($case, 'business_information');

        return redirect()->route('onboarding.kyc-questionnaire', $case);
    }
}
