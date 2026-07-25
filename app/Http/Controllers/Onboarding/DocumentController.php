<?php

namespace App\Http\Controllers\Onboarding;

use App\Models\OnboardingCase;
use App\Services\Documents\DocumentIngestionService;
use App\Services\Onboarding\DocumentRequirementResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DocumentController extends OnboardingStepController
{
    public function show(OnboardingCase $case, DocumentRequirementResolver $resolver): View|RedirectResponse
    {
        if ($redirect = $this->guard($case, 'documents')) {
            return $redirect;
        }

        $requirements = $resolver->resolve($case);
        $uploaded = $case->supportingDocuments()->pluck('status', 'requirement_key');

        return view('onboarding.documents', compact('case', 'requirements', 'uploaded'));
    }

    public function store(
        Request $request,
        OnboardingCase $case,
        DocumentRequirementResolver $resolver,
        DocumentIngestionService $ingestion,
    ): RedirectResponse {
        if ($redirect = $this->guard($case, 'documents')) {
            return $redirect;
        }

        $requirements = $resolver->resolve($case);
        $alreadyUploaded = $case->supportingDocuments()->where('status', 'uploaded')->pluck('requirement_key');

        if ($requirements) {
            $rules = [];
            foreach ($requirements as $requirement) {
                $rules["files.{$requirement['key']}"] = [
                    $alreadyUploaded->contains($requirement['key']) ? 'nullable' : 'required',
                    'file',
                    'max:10240',
                ];
            }
            $request->validate($rules);

            foreach ($requirements as $requirement) {
                $file = $request->file("files.{$requirement['key']}");

                if (! $file) {
                    continue;
                }

                $ingestion->ingest($case, $file, $requirement['key'], $requirement['label']);
            }
        }

        $this->orchestrator()->markStepComplete($case, 'documents');

        return redirect()->route('onboarding.review', $case);
    }
}
