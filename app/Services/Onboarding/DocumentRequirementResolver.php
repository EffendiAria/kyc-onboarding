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

        // Already captured (and parsed) at Source Selection if the
        // applicant chose the BizFile upload path — BizFileUploadDataSource
        // records that PDF as this same requirement_key immediately, so it
        // isn't asked for a second time here.
        if (! $profile || ! in_array($profile->source, ['myinfo', 'bizfile'], true)) {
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

        // MyInfo Business retrieval is itself proof of authority to act for
        // this company — Singpass/CorpPass only lets a linked director,
        // secretary, or other recognised role holder retrieve it. BizFile's
        // officer/shareholder table is also an authoritative ACRA record,
        // so whether the applicant matches someone named in it is left to
        // staff judgement during review (Applicant Confirmation, where we
        // learn who the applicant claims to be, doesn't run until step 7 —
        // three steps after Documents, so it can't be resolved here anyway).
        // Manual entry has no authoritative party data at all — the officer
        // list is just typed in, unverified — so staff will need to check
        // the applicant's own identity document against whatever they later
        // declare; collect that proactively now rather than requesting it
        // out-of-band later.
        if ($profile && $profile->source === 'manual') {
            $requirements[] = [
                'key' => 'applicant_id_copy',
                'label' => "Copy of Applicant's NRIC / Passport",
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
