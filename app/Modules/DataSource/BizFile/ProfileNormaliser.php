<?php

namespace App\Modules\DataSource\BizFile;

use Carbon\CarbonImmutable;

/**
 * Maps ProfileParser's raw output onto exactly the same `data`/`parties`
 * shape MyInfoBusinessAuthenticator::handleCallback() already produces
 * (see mapEntityToProfileData()/mapEntityToParties() there) — this is the
 * deliberate convergence point: whichever source populated company.profile,
 * downstream code (the Business Information form, the party-row partial,
 * staff review) reads the same five `data` keys and the same eight
 * `parties` keys, never anything source-specific.
 *
 * BizFile's PDF carries several fields MyInfo's current mapping doesn't
 * expose at all (company_type, status, a secondary business activity,
 * share capital, audit firm) — those have no home in the matched shape, so
 * they're returned separately under `extra` rather than smuggled into
 * `data`. Nothing persists `extra` yet; see BizFileUploadDataSource's class
 * doc for the full list of source-shape differences this was checked
 * against.
 */
class ProfileNormaliser
{
    private const NRIC_FIN_PATTERN = '/^[STFGM]\d{7}[A-Z]$/';

    /**
     * @param  array<string, mixed>  $parsed  ProfileParser::parse() output
     * @return array{data: array<string, mixed>, field_sources: array<string, string>, parties: array<int, array<string, mixed>>, extra: array<string, mixed>}
     */
    public function normalise(array $parsed): array
    {
        $company = $parsed['company'];
        $activities = $parsed['activities'];
        $capital = $parsed['capital'];

        $data = [
            'company_name' => $company['name'] ?? '',
            'uen' => $company['uen'] ?? '',
            'incorporation_date' => $this->toIsoDate($company['incorporation_date'] ?? null),
            'business_activity' => $activities['primary']['description']
                ?? $activities['primary']['ssic_code']
                ?? '',
            'registered_address' => $company['registered_address'] ?? '',
        ];

        $totalIssuedShares = $capital['issued']['number_of_shares'] ?? null;

        $parties = [
            ...array_map(fn ($officer) => $this->normaliseOfficer($officer), $parsed['officers']),
            ...array_map(
                fn ($shareholder) => $this->normaliseShareholder($shareholder, $totalIssuedShares),
                $parsed['shareholders']
            ),
        ];

        return [
            'data' => $data,
            'field_sources' => array_fill_keys(array_keys($data), 'bizfile_upload'),
            'parties' => $parties,
            'extra' => [
                'company_type' => $company['company_type'] ?? null,
                'status' => $company['status'] ?? null,
                'secondary_activity' => $activities['secondary'],
                'secondary_activity_user_described' => $activities['secondary_user_described'],
                'issued_share_capital' => $capital['issued'],
                'audit_firm' => $capital['audit_firm'],
            ],
        ];
    }

    private function normaliseOfficer(array $officer): array
    {
        $position = strtolower((string) ($officer['position'] ?? ''));

        return [
            'role_type' => str_contains($position, 'secretary') ? 'secretary' : 'director',
            'name' => $officer['name'] ?? '',
            'id_type' => $this->inferIdType($officer['id_number'] ?? null),
            'id_number' => $officer['id_number'] ?? null,
            // ACRA officers (directors/secretaries) are always natural
            // persons under Singapore company law — unlike shareholders,
            // there's no entity case to detect here.
            'party_kind' => 'individual',
            'nationality' => $officer['nationality'] ?? null,
            'effective_interest' => null,
            'source' => 'bizfile_upload',
        ];
    }

    private function normaliseShareholder(array $shareholder, ?float $totalIssuedShares): array
    {
        $idNumber = $shareholder['id_number'] ?? null;
        $isIndividual = $idNumber !== null && preg_match(self::NRIC_FIN_PATTERN, $idNumber) === 1;

        $effectiveInterest = null;

        if ($totalIssuedShares > 0 && $shareholder['shares'] !== null) {
            $effectiveInterest = round(($shareholder['shares'] / $totalIssuedShares) * 100, 2);
        }

        return [
            'role_type' => 'shareholder',
            'name' => $shareholder['name'] ?? '',
            'id_type' => $this->inferIdType($idNumber),
            'id_number' => $idNumber,
            // Inferred from the ID number's shape (BizFile doesn't print an
            // explicit individual/entity flag the way MyInfo's Singpass
            // claims do) — a corporate shareholder's UEN doesn't match the
            // NRIC/FIN pattern, so anything that doesn't match is treated
            // as an entity. Lower-confidence than MyInfo's explicit flag;
            // the Business Information form's Party Type selector lets the
            // applicant correct a wrong guess before submitting.
            'party_kind' => $isIndividual ? 'individual' : 'entity',
            'nationality' => $isIndividual ? ($shareholder['nationality'] ?? null) : null,
            'effective_interest' => $effectiveInterest,
            'source' => 'bizfile_upload',
        ];
    }

    private function inferIdType(?string $idNumber): ?string
    {
        if ($idNumber === null) {
            return null;
        }

        return preg_match(self::NRIC_FIN_PATTERN, $idNumber) === 1 ? 'NRIC' : 'UEN';
    }

    private function toIsoDate(?string $raw): ?string
    {
        if ($raw === null || ! preg_match('/^\d{1,2}\s+[A-Za-z]{3}\s+\d{4}$/', trim($raw))) {
            return null;
        }

        try {
            return CarbonImmutable::createFromFormat('d M Y', trim($raw))->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
