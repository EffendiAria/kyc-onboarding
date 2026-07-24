<?php

namespace App\Workflow;

use App\Models\OnboardingCase;
use RuntimeException;

/**
 * The data dictionary, made concrete: modules read and write through dot
 * paths here rather than reaching into Eloquent relations directly. The
 * paths are the contract; the fact that they currently resolve against
 * OnboardingCase's relations is an implementation detail modules never see.
 */
class WorkflowContext
{
    public function __construct(public readonly OnboardingCase $case)
    {
    }

    public function get(string $path): mixed
    {
        return match ($path) {
            'company.legal_name' => $this->case->companyProfile?->data['company_name'] ?? null,
            'company.registration_number' => $this->case->companyProfile?->data['uen'] ?? null,
            'company.registered_address' => $this->case->companyProfile?->data['registered_address'] ?? null,
            'applicant.full_name' => $this->case->applicantProfile?->full_name,
            'applicant.email' => $this->case->applicantProfile?->email,
            'applicant.capacity' => $this->case->applicantProfile?->capacity,
            'compliance.status' => $this->case->complianceDecisions()->latest()->first()?->decision,
            'compliance.decided_by' => $this->case->complianceDecisions()->latest()->first()?->decided_by,
            'engagement.appointment_date' => now()->toFormattedDateString(),
            'engagement.appointment_letter_path' => $this->case->appointmentLetter?->file_path,
            'engagement.signed_document_path' => $this->case->signedDocuments()->latest()->first()?->file_path,
            'case.reference_number' => $this->case->reference_number,
            default => throw new RuntimeException("Unknown data dictionary path: {$path}"),
        };
    }

    public function set(string $path, mixed $value): void
    {
        match ($path) {
            'engagement.appointment_letter_path' => $this->case->appointmentLetter()->updateOrCreate(
                [],
                ['file_path' => $value, 'sent_at' => now()]
            ),
            // A single write path for the whole bundle a data-source module
            // produces, rather than one call per field — company data,
            // unlike most dictionary entries, always arrives as one
            // coherent unit (source + normalised fields + parties) from
            // whichever acquisition module populated it.
            'company.profile' => $this->setCompanyProfile($value),
            default => throw new RuntimeException("Data dictionary path is not writable: {$path}"),
        };
    }

    /**
     * @param  array{source: string, data?: array, field_sources?: array, parties?: array}  $value
     */
    private function setCompanyProfile(array $value): void
    {
        $profile = $this->case->companyProfile()->updateOrCreate([], [
            'source' => $value['source'],
            'data' => $value['data'] ?? [],
            'field_sources' => $value['field_sources'] ?? [],
        ]);

        if (array_key_exists('parties', $value)) {
            $profile->companyParties()->delete();

            foreach ($value['parties'] as $party) {
                $profile->companyParties()->create($party);
            }
        }
    }
}
