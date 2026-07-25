<?php

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use App\Models\OnboardingCase;
use App\Models\SupportingDocument;
use App\Workflow\WorkflowEngine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CaseController extends Controller
{
    public function index(): View
    {
        $cases = OnboardingCase::whereIn('status', ['submitted', 'under_review', 'approved', 'rejected', 'appointed'])
            ->latest('submitted_at')
            ->get();

        return view('internal.cases.index', compact('cases'));
    }

    public function show(OnboardingCase $case): View
    {
        $case->load([
            'companyProfile.companyParties',
            'applicantProfile.linkedParty',
            'kycAnswers.kycQuestion',
            'supportingDocuments',
            'declarations' => fn ($query) => $query->orderByDesc('version'),
            'authorisationEvents' => fn ($query) => $query->latest('authorised_at'),
            'submissionSnapshots' => fn ($query) => $query->latest('version'),
            'screeningResults',
            'riskAssessments',
            'complianceDecisions',
            'appointmentLetter',
            'paymentRecord',
            'signatureRequests' => fn ($query) => $query->latest(),
            'signedDocuments' => fn ($query) => $query->latest(),
        ]);

        $latestDeclaration = $case->declarations->first();
        $latestAuthorisation = $case->authorisationEvents->first();
        $latestSnapshot = $case->submissionSnapshots->first();
        $latestSignatureRequest = $case->signatureRequests->first();
        $signedAgreement = $case->signedDocuments->first();

        $pipeline = [
            'Shareholder / Ownership Verification' => $case->screeningResults->firstWhere('type', 'shareholder_check')?->status ?? 'not_started',
            'Sentro Web / Sanctions Screening' => $case->screeningResults->firstWhere('type', 'sentro_web')?->status ?? 'not_started',
            'Risk Assessment' => $case->riskAssessments->first()?->rating ? 'complete' : 'not_started',
            'Compliance Approval' => $case->complianceDecisions->first()?->decision ?? 'not_started',
            'Appointment Letter' => $case->appointmentLetter?->document_id ? 'complete' : 'not_started',
            'Signature (Singpass Sign)' => $signedAgreement ? 'signed' : ($latestSignatureRequest?->status ?? 'not_started'),
            'Payment' => $case->paymentRecord?->status ?? 'not_started',
        ];

        return view('internal.cases.show', compact(
            'case', 'pipeline', 'latestDeclaration', 'latestAuthorisation', 'latestSnapshot',
            'latestSignatureRequest', 'signedAgreement'
        ));
    }

    public function downloadDocument(OnboardingCase $case, SupportingDocument $document): StreamedResponse
    {
        abort_unless($document->onboarding_case_id === $case->id, 404);

        return $document->disk()->download($document->resolvedFilePath(), $document->resolvedOriginalFilename());
    }

    /**
     * Records compliance approval, then runs the 'appointment' workflow
     * step — proving the mechanism end-to-end: a module (document-assembly)
     * generates a real document from a named template, driven by config,
     * with zero orchestrator-specific code added here beyond "run this step".
     */
    public function approveCompliance(Request $request, OnboardingCase $case, WorkflowEngine $engine): RedirectResponse
    {
        $case->complianceDecisions()->create([
            'decision' => 'approved',
            'decided_by' => $request->user()->name,
            'decided_at' => now(),
        ]);

        $engine->runStep($case, 'corporate-onboarding', 'appointment');

        return redirect()->route('internal.cases.show', $case)
            ->with('status', 'Compliance approved — appointment letter generated.');
    }

    public function downloadAppointmentLetter(OnboardingCase $case): StreamedResponse
    {
        $letter = $case->appointmentLetter;

        abort_unless($letter && $letter->file_path, 404);

        return Storage::download($letter->file_path, $case->reference_number.'-appointment-letter.pdf');
    }

    /**
     * Runs the 'signature' workflow step. Unlike approveCompliance(), this
     * does not redirect to a finished result — e-signature is asynchronous,
     * so this only starts the process (submits to Singpass Sign, gets a
     * signing_url back) and sends the browser there. Completion happens
     * later, via SigningWebhookController, once the applicant actually signs.
     */
    public function sendForSignature(OnboardingCase $case, WorkflowEngine $engine): RedirectResponse
    {
        if (! $case->appointmentLetter?->file_path) {
            throw new RuntimeException('Cannot send for signature before the appointment letter is generated.');
        }

        $engine->runStep($case, 'corporate-onboarding', 'signature');

        $pendingRequest = $case->signatureRequests()->latest()->first();

        abort_unless($pendingRequest, 500, 'Signature request was not created.');

        return redirect()->route('internal.sign-simulator.show', $pendingRequest->request_id);
    }

    public function downloadAgreement(OnboardingCase $case): StreamedResponse
    {
        $document = $case->signedDocuments()->latest()->first();

        abort_unless($document, 404);

        return $document->disk()->download($document->file_path, $case->reference_number.'-signed-agreement.pdf');
    }
}
