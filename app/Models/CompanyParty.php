<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'company_profile_id', 'role_type', 'name', 'id_type', 'id_number',
    'party_kind', 'nationality', 'effective_interest', 'is_ubo', 'source',
])]
class CompanyParty extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_ubo' => 'boolean',
            'effective_interest' => 'decimal:2',
        ];
    }

    public function companyProfile(): BelongsTo
    {
        return $this->belongsTo(CompanyProfile::class);
    }
}
