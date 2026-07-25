<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'onboarding_case_id', 'document_id', 'requirement_key', 'label', 'disk', 'file_path',
    'original_filename', 'mime_type', 'size', 'status', 'uploaded_at',
])]
class SupportingDocument extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'uploaded_at' => 'datetime',
        ];
    }

    public function onboardingCase(): BelongsTo
    {
        return $this->belongsTo(OnboardingCase::class);
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    /**
     * Rows filed after the documents ledger existed carry no file_path of
     * their own — resolve through the linked Document, falling back to the
     * legacy column for rows backfilled from before the ledger.
     */
    public function resolvedFilePath(): ?string
    {
        return $this->document?->file_path ?? $this->file_path;
    }

    public function resolvedOriginalFilename(): ?string
    {
        return $this->document?->original_filename ?? $this->original_filename;
    }

    /**
     * Rows filed before the "disk" column existed have no value here — they
     * were always written to the default disk, so that's the fallback.
     * Phase 1 legacy fallback: prefer the linked Document once present.
     */
    public function disk(): \Illuminate\Contracts\Filesystem\Filesystem
    {
        if ($this->document) {
            return $this->document->disk();
        }

        return Storage::disk($this->disk ?? config('filesystems.default'));
    }
}
