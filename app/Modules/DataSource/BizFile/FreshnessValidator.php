<?php

namespace App\Modules\DataSource\BizFile;

use Carbon\CarbonImmutable;

/**
 * Reports facts only — document_date, age_days, status — never decides
 * whether that's acceptable. Acceptability is a workflow-config decision
 * (max_age_days, whether a missing date is fatal), read by the caller from
 * config('workflows.document_freshness.*'), per the ingestion design: "the
 * BizFile module reports facts, the workflow decides."
 */
class FreshnessValidator
{
    /**
     * @return array{document_date: ?CarbonImmutable, age_days: ?int, status: 'valid'|'stale'|'unknown'}
     */
    public function evaluate(?string $rawDate, ?int $maxAgeDays): array
    {
        $documentDate = $this->parseDate($rawDate);

        if ($documentDate === null) {
            return ['document_date' => null, 'age_days' => null, 'status' => 'unknown'];
        }

        $ageDays = $documentDate->diffInDays(CarbonImmutable::now());

        $status = ($maxAgeDays !== null && $ageDays > $maxAgeDays) ? 'stale' : 'valid';

        return ['document_date' => $documentDate, 'age_days' => $ageDays, 'status' => $status];
    }

    private function parseDate(?string $raw): ?CarbonImmutable
    {
        if ($raw === null || ! preg_match('/^\d{1,2}\s+[A-Za-z]{3}\s+\d{4}$/', trim($raw))) {
            // Rejects ACRA's own "DD MMM YYYY" placeholder (used on the
            // specimen document itself) along with anything else that
            // isn't shaped like a real date, rather than letting Carbon
            // guess at it.
            return null;
        }

        try {
            return CarbonImmutable::createFromFormat('d M Y', trim($raw));
        } catch (\Throwable) {
            return null;
        }
    }
}
