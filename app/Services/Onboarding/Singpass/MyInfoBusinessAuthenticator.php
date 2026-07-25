<?php

namespace App\Services\Onboarding\Singpass;

use App\Models\OnboardingCase;
use Illuminate\Support\Facades\Session;
use RuntimeException;
use Singpass\Fapi\Claims\EntityClaimsExtractor;
use Singpass\Fapi\Claims\IndividualClaimsExtractor;
use Singpass\Fapi\FapiClient;
use Singpass\Fapi\Http\CurlHttpClient;

/**
 * Drives the real Singpass/MyInfo Business OIDC redirect flow using the
 * shared singpass/fapi-client package — the same FapiClient the WordPress
 * singpass-bizinfo plugin uses, just with a Laravel HTTP/cache adapter
 * instead of a WordPress one.
 *
 * This is inherently two-step (initiate -> browser leaves to Singpass ->
 * Singpass redirects back to our callback), unlike the single synchronous
 * CompanyProfileRetriever::retrieve() this replaces.
 */
class MyInfoBusinessAuthenticator
{
    private readonly FapiClient $client;

    private readonly array $config;

    public function __construct()
    {
        $this->config = config('singpass.myinfo_business');
        $this->client = new FapiClient(new CurlHttpClient(), new LaravelCache());
    }

    public function isConfigured(): bool
    {
        return ! empty($this->config['client_id']) && ! empty($this->config['discovery_url']);
    }

    public function initiate(OnboardingCase $case): string
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Singpass MyInfo Business is not configured for this environment.');
        }

        $result = $this->client->initiate_login($this->config);

        // Keyed by state (what Singpass echoes back to the fixed, non-
        // parameterised redirect_uri), not by case — that's how the callback
        // recovers which case this authentication belongs to.
        Session::put($this->sessionKey($result['state']), [
            'case_resume_token' => $case->resume_token,
            'nonce' => $result['nonce'],
            'code_verifier' => $result['code_verifier'],
            'dpop_keypair' => $result['dpop_keypair'],
            'discovery' => $result['discovery'],
        ]);

        return $result['authorization_url'];
    }

    /**
     * @return array{case: OnboardingCase, data: array<string, mixed>, field_sources: array<string, string>, parties: array<int, array<string, mixed>>, individual: array, id_token_claims: array, userinfo_claims: array, request_id: string}
     */
    public function handleCallback(string $code, string $state): array
    {
        $session = Session::pull($this->sessionKey($state));

        if (! $session) {
            throw new RuntimeException('Your Singpass session expired or is invalid. Please try again.');
        }

        $case = OnboardingCase::where('resume_token', $session['case_resume_token'])->first();

        if (! $case) {
            throw new RuntimeException('The application for this Singpass session could not be found.');
        }

        $result = $this->client->exchange_code($this->config, $session, $code);
        $entity = EntityClaimsExtractor::extract($result['merged_claims']);
        $individual = IndividualClaimsExtractor::extract($result['merged_claims']);

        $data = $this->mapEntityToProfileData($entity);

        return [
            'case' => $case,
            'data' => $data,
            'field_sources' => array_fill_keys(array_keys($data), 'myinfo_business'),
            'parties' => $this->mapEntityToParties($entity),
            'individual' => $individual,
            // The two actual decoded provider responses — not merged_claims,
            // which is an app-level combination of the two, and not
            // token_response, which carries the access/refresh tokens.
            'id_token_claims' => $result['id_token_claims'],
            'userinfo_claims' => $result['userinfo_claims'],
            'request_id' => $state,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapEntityToProfileData(array $entity): array
    {
        $basicProfile = $entity['basic_profile'];
        $address = $entity['address'];

        $addressLine = implode(', ', array_filter([
            trim(($address['block'] ?? '').' '.($address['street'] ?? '')),
            $address['building'] ?? null,
        ]));

        return [
            'company_name' => $basicProfile['name'] ?? '',
            'uen' => $basicProfile['registration_number'] ?? '',
            'incorporation_date' => $basicProfile['registration_date'] ?? null,
            'business_activity' => $basicProfile['primary_activity_desc'] ?: ($basicProfile['primary_activity_code'] ?? ''),
            'registered_address' => trim($addressLine.' Singapore '.($address['postal'] ?? '')),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function mapEntityToParties(array $entity): array
    {
        $parties = [];

        foreach ($entity['appointments'] as $appointment) {
            $position = strtolower((string) ($appointment['position'] ?? ''));
            $roleType = str_contains($position, 'secretary') ? 'secretary' : 'director';

            $parties[] = [
                'role_type' => $roleType,
                'name' => $appointment['name'] ?? '',
                'id_type' => $appointment['id_type'] ?? null,
                'id_number' => $appointment['id_number'] ?? null,
                'party_kind' => $appointment['type'] === 'entity' ? 'entity' : 'individual',
                'nationality' => $appointment['nationality'] ?: null,
                'effective_interest' => null,
                'source' => 'myinfo_business',
            ];
        }

        foreach ($entity['shareholders'] as $shareholder) {
            $parties[] = [
                'role_type' => 'shareholder',
                'name' => $shareholder['name'] ?? '',
                'id_type' => null,
                'id_number' => $shareholder['id_number'] ?? null,
                'party_kind' => $shareholder['type'] === 'entity' ? 'entity' : 'individual',
                'nationality' => $shareholder['nationality'] ?: null,
                'effective_interest' => is_numeric($shareholder['allocation'] ?? null) ? (float) $shareholder['allocation'] : null,
                'source' => 'myinfo_business',
            ];
        }

        return $parties;
    }

    private function sessionKey(string $state): string
    {
        return "singpass_myinfo_business.{$state}";
    }
}
