<?php

namespace App\Http\Controllers\Onboarding;

use App\Models\OnboardingCase;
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

    public function store(Request $request, OnboardingCase $case, DocumentRequirementResolver $resolver): RedirectResponse
    {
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

                $path = $file->store('supporting-documents/'.$case->resume_token);

                $case->supportingDocuments()->updateOrCreate(
                    ['requirement_key' => $requirement['key']],
                    [
                        'label' => $requirement['label'],
                        'file_path' => $path,
                        'original_filename' => $file->getClientOriginalName(),
                        'status' => 'uploaded',
                        'uploaded_at' => now(),
                    ]
                );
            }
        }

        $this->orchestrator()->markStepComplete($case, 'documents');

        return redirect()->route('onboarding.review', $case);
    }
}
