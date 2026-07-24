<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'onboarding_case_id', 'workflow', 'step_id', 'provider', 'request_id',
    'unsigned_document_path', 'status', 'signer_name', 'signer_partial_uinfin', 'signed_at',
])]
class SignatureRequest extends Model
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
}
