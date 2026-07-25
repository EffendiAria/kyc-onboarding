<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * The authoritative ledger of every persistent file artefact the platform
 * holds. Written exclusively by App\Services\Documents\DocumentIngestionService.
 * Domain tables (SupportingDocument, SignedDocument, AppointmentLetter,
 * CompanyProfile) hold their own workflow/business meaning and reference a
 * row here via document_id rather than storing file data themselves.
 */
#[Fillable([
    'onboarding_case_id', 'document_type', 'source', 'disk', 'file_path',
    'original_filename', 'mime_type', 'size', 'checksum',
])]
class Document extends Model
{
    use HasFactory;

    public function onboardingCase(): BelongsTo
    {
        return $this->belongsTo(OnboardingCase::class);
    }

    public function disk(): \Illuminate\Contracts\Filesystem\Filesystem
    {
        return Storage::disk($this->disk);
    }
}
