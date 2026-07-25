<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['onboarding_case_id', 'source', 'source_document_id', 'document_id', 'source_document_date', 'data', 'field_sources', 'discrepancies'])]
class CompanyProfile extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'field_sources' => 'array',
            'discrepancies' => 'array',
            'source_document_date' => 'date',
        ];
    }

    public function onboardingCase(): BelongsTo
    {
        return $this->belongsTo(OnboardingCase::class);
    }

    public function companyParties(): HasMany
    {
        return $this->hasMany(CompanyParty::class);
    }

    /**
     * Phase 1: FK column is temporarily named document_id (see migration
     * 2026_07_25_090004) — Phase 2 renames it to source_document_id.
     */
    public function sourceDocument(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'document_id');
    }
}
