<?php

namespace App\Services\Onboarding;

use App\Models\OnboardingCase;

/**
 * Decides which supporting documents a case actually needs, so a document
 * already obtained from an authoritative connected source is never
 * re-requested from the applicant.
 */
class DocumentRequirementResolver
{
    /**
     * @return array<int, array{key: string, label: string}>
     */
    public function resolve(OnboardingCase $case): array
    {
        $profile = $case->companyProfile;
        $requirements = [];

        if (! $profile || $profile->source !== 'myinfo') {
            $requirements[] = [
                'key' => 'bizfile_business_profile',
                'label' => 'ACRA BizFile Business Profile',
            ];
        }

        if ($profile && $profile->source === 'manual') {
            $requirements[] = [
                'key' => 'certificate_of_incorporation',
                'label' => 'Certificate of Incorporation',
            ];
        }

        $entityShareholderWithoutUbo = $profile
            ?->companyParties
            ?->where('role_type', 'shareholder')
            ->where('party_kind', 'entity')
            ->where('is_ubo', false)
            ->isNotEmpty();

        if ($entityShareholderWithoutUbo) {
            $requirements[] = [
                'key' => 'ownership_chart',
                'label' => 'Ownership Chart for Corporate Shareholder(s)',
            ];
        }

        return $requirements;
    }
}
