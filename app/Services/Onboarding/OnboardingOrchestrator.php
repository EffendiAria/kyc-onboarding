<?php

namespace App\Services\Onboarding;

use App\Models\OnboardingCase;
use App\Models\SubmissionSnapshot;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class OnboardingOrchestrator
{
    /**
     * The public onboarding journey, in order. Every controller defers to this
     * list rather than hard-coding step sequencing.
     */
    public const STEPS = [
        'landing',
        'source_selection',
        'business_information',
        'kyc_questionnaire',
        'documents',
        'review',
        'declarations',
        'applicant_confirmation',
        'authorisation',
        'submission_complete',
    ];

    public function canAccessStep(OnboardingCase $case, string $step): bool
    {
        if ($this->isLocked($case) && $step !== 'submission_complete') {
            return false;
        }

        $requestedIndex = array_search($step, self::STEPS, true);
        $furthestIndex = array_search($case->current_step, self::STEPS, true);

        if ($requestedIndex === false || $furthestIndex === false) {
            return false;
        }

        return $requestedIndex <= $furthestIndex;
    }

    public function markStepComplete(OnboardingCase $case, string $step): void
    {
        $completedIndex = array_search($step, self::STEPS, true);
        $nextIndex = $completedIndex + 1;

        if (! isset(self::STEPS[$nextIndex])) {
            return;
        }

        $furthestIndex = array_search($case->current_step, self::STEPS, true);

        if ($nextIndex > $furthestIndex) {
            $case->update(['current_step' => self::STEPS[$nextIndex]]);
        }
    }

    public function currentStep(OnboardingCase $case): string
    {
        return $case->current_step;
    }

    public function isLocked(OnboardingCase $case): bool
    {
        return $case->locked_at !== null;
    }

    /**
     * Freeze the case at authorisation time: build an immutable submission
     * snapshot, hash it, and lock the case against further public edits.
     */
    public function freeze(OnboardingCase $case): SubmissionSnapshot
    {
        if ($this->isLocked($case)) {
            throw new RuntimeException('Case is already locked.');
        }

        return DB::transaction(function () use ($case) {
            $version = $case->submissionSnapshots()->max('version') + 1;

            $payload = [
                'company_profile' => $case->companyProfile?->load('companyParties'),
                'kyc_answers' => $case->kycAnswers()->with('kycQuestion')->get(),
                'supporting_documents' => $case->supportingDocuments,
                'declarations' => $case->latestDeclaration,
                'applicant_profile' => $case->applicantProfile,
            ];

            $snapshotData = $payload;
            $hash = hash('sha256', json_encode($snapshotData));

            $snapshot = $case->submissionSnapshots()->create([
                'version' => $version,
                'snapshot' => $snapshotData,
                'hash' => $hash,
            ]);

            $case->update([
                'status' => 'submitted',
                'locked_at' => now(),
                'submitted_at' => $case->submitted_at ?? now(),
                'current_step' => 'submission_complete',
            ]);

            return $snapshot;
        });
    }
}
