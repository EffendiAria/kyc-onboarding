<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['onboarding_case_id', 'decision', 'decided_by', 'decided_at', 'notes'])]
class ComplianceDecision extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'decided_at' => 'datetime',
        ];
    }

    public function onboardingCase(): BelongsTo
    {
        return $this->belongsTo(OnboardingCase::class);
    }
}
