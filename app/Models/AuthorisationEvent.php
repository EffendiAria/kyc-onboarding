<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'onboarding_case_id', 'mechanism', 'auth_req_id', 'singpass_sub',
    'authorised_at', 'declaration_version', 'submission_hash', 'transaction_reference',
])]
class AuthorisationEvent extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'authorised_at' => 'datetime',
        ];
    }

    public function onboardingCase(): BelongsTo
    {
        return $this->belongsTo(OnboardingCase::class);
    }
}
