<?php

namespace App\Http\Controllers\Onboarding;

use App\Models\OnboardingCase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DeclarationController extends OnboardingStepController
{
    public function show(OnboardingCase $case): View|RedirectResponse
    {
        if ($redirect = $this->guard($case, 'declarations')) {
            return $redirect;
        }

        $declaration = $case->latestDeclaration;

        return view('onboarding.declarations', compact('case', 'declaration'));
    }

    public function store(Request $request, OnboardingCase $case): RedirectResponse
    {
        if ($redirect = $this->guard($case, 'declarations')) {
            return $redirect;
        }

        $data = $request->validate([
            'ubo_declaration' => ['required', 'in:all_disclosed,undisclosed_present,not_sure'],
            'ubo_details' => ['nullable', 'string', 'max:2000'],
            'pep_declaration' => ['required', 'in:none,pep_present,not_sure'],
            'pep_details' => ['nullable', 'string', 'max:2000'],
            'other_declarations' => ['array'],
            'other_declarations.accurate_information' => ['required', 'accepted'],
            'other_declarations.authorised_to_act' => ['required', 'accepted'],
        ]);

        $flagged = in_array($data['ubo_declaration'], ['undisclosed_present', 'not_sure'], true)
            || in_array($data['pep_declaration'], ['pep_present', 'not_sure'], true);

        $previousVersion = $case->declarations()->max('version') ?? 0;

        $case->declarations()->create([
            'ubo_declaration' => $data['ubo_declaration'],
            'ubo_details' => $data['ubo_declaration'] !== 'all_disclosed' ? ['notes' => $data['ubo_details'] ?? null] : null,
            'pep_declaration' => $data['pep_declaration'],
            'pep_details' => $data['pep_declaration'] !== 'none' ? ['notes' => $data['pep_details'] ?? null] : null,
            'other_declarations' => $data['other_declarations'],
            'version' => $previousVersion + 1,
            'flagged_for_review' => $flagged,
        ]);

        $this->orchestrator()->markStepComplete($case, 'declarations');

        return redirect()->route('onboarding.applicant-confirmation', $case);
    }
}
