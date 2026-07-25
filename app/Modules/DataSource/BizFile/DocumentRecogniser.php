<?php

namespace App\Modules\DataSource\BizFile;

/**
 * The first of the four intake checks from the ingestion design: is this
 * actually an ACRA Business Profile, before we try to extract anything
 * from it? A fixed set of marker strings from ACRA's standard template —
 * present on every genuine Business Profile regardless of the company's
 * own data, so this doesn't need per-field parsing to answer yes/no.
 */
class DocumentRecogniser
{
    private const MARKERS = [
        'Business Profile',
        'ACCOUNTING AND CORPORATE REGULATORY AUTHORITY',
        'UEN',
        'Business Activities',
        'Officer(s)',
    ];

    public function recognise(string $fullText): bool
    {
        foreach (self::MARKERS as $marker) {
            if (! str_contains($fullText, $marker)) {
                return false;
            }
        }

        return true;
    }
}
