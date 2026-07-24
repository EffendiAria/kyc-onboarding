<?php

namespace App\Http\Controllers\Onboarding;

use App\Models\OnboardingCase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Str;

class LandingController extends OnboardingStepController
{
    public function show(): View
    {
        return view('onboarding.landing');
    }

    public function start(): RedirectResponse
    {
        $case = OnboardingCase::create([
            'reference_number' => 'CASE-'.now()->format('Y').'-'.str_pad((string) (OnboardingCase::count() + 1), 4, '0', STR_PAD_LEFT),
            'resume_token' => Str::random(40),
            'status' => 'draft',
            'current_step' => 'source_selection',
        ]);

        return redirect()->route('onboarding.source-selection', $case);
    }

    public function resume(Request $request): RedirectResponse
    {
        $request->validate(['resume_token' => ['required', 'string']]);

        $case = OnboardingCase::where('resume_token', $request->input('resume_token'))->first();

        if (! $case) {
            return back()->withErrors(['resume_token' => 'We could not find an application with that reference.']);
        }

        return redirect()->route($this->routeNameForStep($case->current_step), $case);
    }
}
