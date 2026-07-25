<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'onboarding_case_id', 'document_id', 'request_id', 'transaction_id', 'consent_reference',
    'requested_attributes', 'status', 'initiated_at', 'authorised_at', 'completed_at',
    'provider_response_code', 'error_code',
])]
class MyInfoTransaction extends Model
{
    use HasFactory;

    protected $table = 'myinfo_transactions';

    protected function casts(): array
    {
        return [
            'requested_attributes' => 'array',
            'initiated_at' => 'datetime',
            'authorised_at' => 'datetime',
            'completed_at' => 'datetime',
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
}
