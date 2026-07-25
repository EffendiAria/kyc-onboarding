<?php

namespace App\Services\Documents;

use App\Models\Document;
use App\Models\OnboardingCase;
use App\Models\SupportingDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * The single writer to the documents ledger (App\Models\Document) — every
 * upload or generated-file flow (applicant document step, BizFile data
 * source, signing webhook, document assembly, and any future ingestion
 * module) goes through here rather than touching Storage/Document directly,
 * so the ledger stays complete and consistent. Storing on any other path
 * duplicates this logic and silently drifts from the configured disk — see
 * config('filesystems.disks.supporting_documents').
 */
class DocumentIngestionService
{
    public const DISK = 'supporting_documents';

    /**
     * Requirement-driven upload flow: files an uploaded document against a
     * case's supporting-document requirements (applicant upload step,
     * BizFile data source).
     */
    public function ingest(
        OnboardingCase $case,
        UploadedFile $file,
        string $requirementKey,
        string $label,
    ): SupportingDocument {
        $path = $file->store($case->resume_token, self::DISK);

        $document = $this->createDocument($case, [
            'document_type' => 'supporting_document',
            'source' => 'customer_upload',
            'disk' => self::DISK,
            'file_path' => $path,
            'original_filename' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType(),
            'size' => $file->getSize(),
        ]);

        return $case->supportingDocuments()->updateOrCreate(
            ['requirement_key' => $requirementKey],
            [
                'label' => $label,
                'document_id' => $document->id,
                'status' => 'uploaded',
                'uploaded_at' => now(),
            ]
        );
    }

    /**
     * Generated/system-produced files (signed agreements, appointment
     * letters): the caller already has the bytes in hand rather than an
     * UploadedFile — e.g. bytes fetched from an e-signature provider, or a
     * freshly rendered PDF.
     */
    public function ingestContents(
        OnboardingCase $case,
        string $contents,
        string $filename,
        string $mimeType,
        string $documentType,
        string $source,
        string $disk = self::DISK,
        ?string $pathPrefix = null,
    ): Document {
        $path = trim(($pathPrefix ?? $case->resume_token).'/'.$filename, '/');

        Storage::disk($disk)->put($path, $contents);

        return $this->createDocument($case, [
            'document_type' => $documentType,
            'source' => $source,
            'disk' => $disk,
            'file_path' => $path,
            'original_filename' => $filename,
            'mime_type' => $mimeType,
            'size' => strlen($contents),
            'checksum' => hash('sha256', $contents),
        ]);
    }

    private function createDocument(OnboardingCase $case, array $attributes): Document
    {
        return $case->documents()->create($attributes);
    }
}
