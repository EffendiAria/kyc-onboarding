<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'onboarding_case_id', 'type', 'status', 'checked_on', 'checked_by', 'report_path', 'notes',
])]
class ScreeningResult extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'checked_on' => 'date',
        ];
    }

    public function onboardingCase(): BelongsTo
    {
        return $this->belongsTo(OnboardingCase::class);
    }
}
