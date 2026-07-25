<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'onboarding_case_id', 'document_id', 'signature_request_id', 'document_type', 'template_name',
    'storage_disk', 'file_path', 'signer_name', 'signer_partial_uinfin', 'signed_at',
])]
class SignedDocument extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'signed_at' => 'datetime',
        ];
    }

    public function onboardingCase(): BelongsTo
    {
        return $this->belongsTo(OnboardingCase::class);
    }

    public function signatureRequest(): BelongsTo
    {
        return $this->belongsTo(SignatureRequest::class);
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    /**
     * Phase 1 legacy fallback: prefer the linked Document once present.
     */
    public function disk(): \Illuminate\Contracts\Filesystem\Filesystem
    {
        if ($this->document) {
            return $this->document->disk();
        }

        return Storage::disk($this->storage_disk);
    }
}
