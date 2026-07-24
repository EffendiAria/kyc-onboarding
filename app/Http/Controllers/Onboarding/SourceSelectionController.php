<?php

namespace App\Http\Controllers\Onboarding;

use App\Models\OnboardingCase;
use App\Services\Onboarding\Singpass\MyInfoBusinessAuthenticator;
use App\Workflow\WorkflowContext;
use App\Workflow\WorkflowEngine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

/**
 * The "which data source" decision now runs entirely through the generic
 * company-data-acquisition workflow (see config/workflows.php) — this
 * controller doesn't know MyInfo/BizFile/Manual by name, it just runs
 * whichever step_id the applicant picked from WorkflowEngine::selectableOptions().
 * Adding a 4th source is a new module + a new step in config, not a change here.
 */
class SourceSelectionController extends OnboardingStepController
{
    public function show(OnboardingCase $case, WorkflowEngine $engine): View|RedirectResponse
    {
        if ($redirect = $this->guard($case, 'source_selection')) {
            return $redirect;
        }

        $options = $engine->selectableOptions('company-data-acquisition');

        return view('onboarding.source-selection', compact('case', 'options'));
    }

    public function store(Request $request, OnboardingCase $case, WorkflowEngine $engine): RedirectResponse
    {
        if ($redirect = $this->guard($case, 'source_selection')) {
            return $redirect;
        }

        $stepIds = collect($engine->selectableOptions('company-data-acquisition'))->pluck('step_id');

        $data = $request->validate([
            'step_id' => ['required', 'in:'.$stepIds->implode(',')],
        ]);

        try {
            $result = $engine->runStep($case, 'company-data-acquisition', $data['step_id']);
        } catch (RuntimeException $e) {
            return back()->withErrors([
                'step_id' => 'This option is not available right now ('.$e->getMessage().'). Please choose another option.',
            ]);
        }

        if ($result && ! $result->completed) {
            return redirect()->away($result->data['authorization_url']);
        }

        $this->orchestrator()->markStepComplete($case, 'source_selection');

        return redirect()->route('onboarding.business-information', $case);
    }

    /**
     * Where Singpass redirects back after MyInfo Business retrieval. This
     * stays specific to the myinfo data source (the redirect_uri is fixed
     * and non-parameterised — see the earlier note on OIDC redirect_uri
     * constraints), but completion is reported back through the same
     * generic completeStep() every other module uses.
     */
    public function callback(Request $request, MyInfoBusinessAuthenticator $authenticator, WorkflowEngine $engine): RedirectResponse
    {
        if ($request->filled('error')) {
            return redirect()->route('onboarding.landing')->withErrors([
                'step_id' => 'Singpass authentication was not completed ('.$request->string('error_description', $request->string('error')).'). Please restart or resume your application and try again.',
            ]);
        }

        $request->validate([
            'code' => ['required', 'string'],
            'state' => ['required', 'string'],
        ]);

        try {
            $result = $authenticator->handleCallback($request->string('code')->toString(), $request->string('state')->toString());
        } catch (RuntimeException $e) {
            return redirect()->route('onboarding.landing')->withErrors([
                'step_id' => $e->getMessage(),
            ]);
        }

        $case = $result['case'];

        if ($redirect = $this->guard($case, 'source_selection')) {
            return $redirect;
        }

        (new WorkflowContext($case))->set('company.profile', [
            'source' => 'myinfo',
            'data' => $result['data'],
            'field_sources' => $result['field_sources'],
            'parties' => $result['parties'],
        ]);

        $engine->completeStep($case, 'company-data-acquisition', 'via-singpass-myinfo');

        $this->orchestrator()->markStepComplete($case, 'source_selection');

        return redirect()->route('onboarding.business-information', $case);
    }
}
