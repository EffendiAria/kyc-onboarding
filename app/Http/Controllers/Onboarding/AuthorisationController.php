<?php

namespace App\Http\Controllers\Onboarding;

use App\Models\OnboardingCase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthorisationController extends OnboardingStepController
{
    public function show(OnboardingCase $case): View|RedirectResponse
    {
        if ($redirect = $this->guard($case, 'authorisation')) {
            return $redirect;
        }

        return view('onboarding.authorisation', compact('case'));
    }

    /**
     * Stands in for a real Singpass CIBA authentication flow
     * (POST /bc-auth -> auth_req_id, poll POST /token). Wiring the actual
     * CIBA integration is explicitly deferred; this only simulates a
     * successful authentication so the freeze/lock behaviour can be tested.
     */
    public function authorise(OnboardingCase $case): RedirectResponse
    {
        if ($redirect = $this->guard($case, 'authorisation')) {
            return $redirect;
        }

        $declaration = $case->latestDeclaration;

        $event = $case->authorisationEvents()->create([
            'mechanism' => 'singpass_ciba',
            'auth_req_id' => (string) Str::uuid(),
            'singpass_sub' => 'stub-sub-'.Str::random(12),
            'authorised_at' => now(),
            'declaration_version' => $declaration?->version,
            'transaction_reference' => 'TXN-'.Str::upper(Str::random(10)),
        ]);

        $snapshot = $this->orchestrator()->freeze($case);

        $event->update(['submission_hash' => $snapshot->hash]);

        return redirect()->route('onboarding.complete', $case);
    }
}
