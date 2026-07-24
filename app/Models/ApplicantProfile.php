<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'onboarding_case_id', 'full_name', 'id_number', 'email', 'mobile',
    'capacity', 'relationship_to_company', 'authentication_source', 'linked_party_id',
])]
#[Hidden(['id_number'])]
class ApplicantProfile extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'id_number' => 'encrypted',
        ];
    }

    public function onboardingCase(): BelongsTo
    {
        return $this->belongsTo(OnboardingCase::class);
    }

    public function linkedParty(): BelongsTo
    {
        return $this->belongsTo(CompanyParty::class, 'linked_party_id');
    }

    public function maskedIdNumber(): ?string
    {
        if (! $this->id_number) {
            return null;
        }

        return str_repeat('*', max(strlen($this->id_number) - 4, 0)).substr($this->id_number, -4);
    }
}
