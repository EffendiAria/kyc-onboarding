<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'onboarding_case_id', 'ubo_declaration', 'ubo_details', 'pep_declaration',
    'pep_details', 'other_declarations', 'version', 'flagged_for_review',
])]
class Declaration extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'ubo_details' => 'array',
            'pep_details' => 'array',
            'other_declarations' => 'array',
            'flagged_for_review' => 'boolean',
        ];
    }

    public function onboardingCase(): BelongsTo
    {
        return $this->belongsTo(OnboardingCase::class);
    }
}
