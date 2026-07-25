<?php

namespace App\Modules\DataSource\BizFile;

/**
 * Parses ACRA's Business Profile text by label, not by page number —
 * ACRA's own template (labels, section order, table columns) is fixed
 * across every company; only the data and the resulting page count vary
 * (more officers/shareholders/charges push later sections onto later
 * pages). Anchoring on labels rather than "page 3 = directors" is what
 * keeps this working for a company larger than the specimen used to build
 * it — see BizFileUploadDataSource's class doc for the caveats this still
 * carries.
 */
class ProfileParser
{
    private const ID_PATTERN = '/^([A-Z]?\d{6,9}[A-Z]?)\s+(.*)$/';

    private const DATE_PATTERN = '/^(\d{2} [A-Z]{3} \d{4})$/';

    private const NUMBER_PATTERN = '/^[\d,]+$/';

    /**
     * @return array<string, mixed>
     */
    public function parse(string $fullText): array
    {
        return [
            'company' => $this->parseCompany($fullText),
            'activities' => $this->parseActivities($fullText),
            'capital' => $this->parseCapital($fullText),
            'officers' => $this->parseOfficers($fullText),
            'shareholders' => $this->parseShareholders($fullText),
            'document_date_raw' => $this->parseDocumentDateRaw($fullText),
        ];
    }

    private function parseCompany(string $text): array
    {
        return [
            'name' => $this->between($text, 'Name of Company\s*:', 'Former Name if any'),
            'uen' => $this->between($text, 'UEN\s*:', 'Incorporation Date'),
            'incorporation_date' => $this->between($text, 'Incorporation Date\s*:', 'Company Type'),
            'company_type' => $this->between($text, 'Company Type\s*:', 'Status of Company'),
            'status' => $this->between($text, 'Status of Company\s*:', 'Status Date'),
            'registered_address' => $this->joinAddressLines(
                $this->between($text, 'Registered Office Address\s*:', 'Date of Address', clean: false) ?? ''
            ),
        ];
    }

    private function parseActivities(string $text): array
    {
        $primaryDesc = $this->between($text, 'Primary Activity\s*:', 'Primary User-Described Activity');
        $secondaryDesc = $this->between($text, 'Secondary Activity\s*:', 'Secondary\s+User-Described\s+Activity');

        return [
            'primary' => $this->splitActivityCode($primaryDesc),
            'primary_user_described' => $this->between($text, 'Primary User-Described Activity\s*:', 'Page \d+ of \d+'),
            'secondary' => $secondaryDesc ? $this->splitActivityCode($secondaryDesc) : null,
            'secondary_user_described' => $this->between($text, 'Secondary\s+User-Described\s+Activity\s*:', 'Issued Share Capital'),
        ];
    }

    private function splitActivityCode(?string $raw): ?array
    {
        if ($raw === null) {
            return null;
        }

        if (preg_match('/^(.*?)\s*\((\d+)\)$/', $raw, $m)) {
            return ['description' => trim($m[1]), 'ssic_code' => $m[2]];
        }

        return ['description' => $raw, 'ssic_code' => null];
    }

    private function parseCapital(string $text): array
    {
        $issued = $this->between(
            $text,
            'Issued Share Capital\s*Amount\s*Number of Shares.*?Currency\s*Share Type\s*',
            '¹ Number of Shares|Paid-Up Capital'
        );

        $auditFirm = $this->between($text, 'Audit Firm\(s\)\s*Name\s*', 'Charge\(s\)');

        return [
            'issued' => $this->parseCapitalRow($issued),
            'audit_firm' => $auditFirm,
        ];
    }

    private function parseCapitalRow(?string $row): ?array
    {
        if ($row === null) {
            return null;
        }

        // "1,000 1,000 SINGAPORE, DOLLARS ORDINARY" — amount, shares,
        // currency (can be multi-word), share type (last word).
        if (! preg_match('/^([\d,]+)\s+([\d,]+)\s+(.+?)\s+(\S+)$/', trim($row), $m)) {
            return null;
        }

        return [
            'amount' => (float) str_replace(',', '', $m[1]),
            'number_of_shares' => (float) str_replace(',', '', $m[2]),
            'currency' => $m[3],
            'share_type' => $m[4],
        ];
    }

    private function parseDocumentDateRaw(string $text): ?string
    {
        // The running header on every page: "...(UEN)\tDate: <date>". Also
        // mirrored on the final page's receipt block ("DATE : <date>"),
        // which parseReceiptDateRaw below can be used for if ever needed —
        // the header is preferred since it's present on every page, not
        // just the last.
        return $this->between($text, 'Date:\s*', "\n");
    }

    /**
     * @return array<int, array{name: ?string, address: string, id_number: ?string, nationality: ?string, position: ?string, appointment_date: ?string, source_of_address: ?string}>
     */
    private function parseOfficers(string $text): array
    {
        $block = $this->between($text, 'Officer\(s\)', 'Shareholder\(s\)', clean: false);

        if ($block === null) {
            return [];
        }

        $block = preg_replace(
            '/^\s*Name\s*Address\s*Identification\s*Number\s*Nationality\/\s*Citizenship\s*Position\s*Date of\s*Appointment\s*Source of\s*Address\s*/s',
            '',
            trim($block)
        );

        $lines = $this->lines($block);
        $i = 0;
        $n = count($lines);
        $officers = [];

        while ($i < $n) {
            $name = $lines[$i++];
            $address = [];

            while ($i < $n && ! preg_match(self::ID_PATTERN, $lines[$i])) {
                $address[] = $lines[$i++];
            }

            if ($i >= $n) {
                break;
            }

            preg_match(self::ID_PATTERN, $lines[$i++], $idMatch);
            $idNumber = $idMatch[1];
            $nationality = $idMatch[2];

            $positionMatch = null;

            if ($i < $n && preg_match($this->positionPattern(), $lines[$i], $positionMatch)) {
                $i++;
            } elseif ($i < $n) {
                $nationality .= ' '.$lines[$i++];

                if ($i < $n && preg_match($this->positionPattern(), $lines[$i], $positionMatch)) {
                    $i++;
                }
            }

            $officers[] = [
                'name' => $name,
                'address' => implode(', ', $address),
                'id_number' => $idNumber,
                'nationality' => $nationality,
                'position' => $positionMatch[1] ?? null,
                'appointment_date' => $positionMatch[2] ?? null,
                'source_of_address' => $positionMatch[3] ?? null,
            ];
        }

        return $officers;
    }

    /**
     * @return array<int, array{name: ?string, address: string, id_number: ?string, nationality: ?string, shares: ?float, share_type: ?string, currency: ?string, address_changed: ?string, source_of_address: ?string}>
     */
    private function parseShareholders(string $text): array
    {
        $block = $this->between($text, 'Shareholder\(s\)', '²\s*Includes|Page \d+ of \d+', clean: false);

        if ($block === null) {
            return [];
        }

        $block = preg_replace(
            '/^\s*Name\s*Address\s*Identification\s*Number\s*Nationality\s*²\/\s*Place of\s*origin\s*³\s*Number of\s*Shares\s*Currency\s*Address\s*Changed\s*Source of\s*Address\s*/s',
            '',
            trim($block)
        );

        $lines = $this->lines($block);
        $i = 0;
        $n = count($lines);
        $shareholders = [];

        while ($i < $n) {
            $name = $lines[$i++];
            $address = [];

            while ($i < $n && ! preg_match(self::ID_PATTERN, $lines[$i])) {
                $address[] = $lines[$i++];
            }

            if ($i >= $n) {
                break;
            }

            preg_match(self::ID_PATTERN, $lines[$i++], $idMatch);
            $idNumber = $idMatch[1];
            $nationality = $idMatch[2];

            while ($i < $n && ! preg_match(self::NUMBER_PATTERN, $lines[$i]) && ! str_starts_with($lines[$i], '(')) {
                $nationality .= ' '.$lines[$i++];
            }

            $shares = null;
            $shareType = null;

            if ($i < $n && preg_match(self::NUMBER_PATTERN, $lines[$i])) {
                $shares = (float) str_replace(',', '', $lines[$i++]);
            }

            if ($i < $n && preg_match('/^\((\w+)\)$/', $lines[$i], $typeMatch)) {
                $shareType = $typeMatch[1];
                $i++;
            }

            $currency = '';

            while ($i < $n && ! preg_match(self::DATE_PATTERN, $lines[$i]) && ! preg_match('/^[A-Z]+$/', $lines[$i])) {
                $currency .= ($currency ? ' ' : '').$lines[$i++];
            }

            if ($i < $n && str_ends_with($currency, ',') && preg_match('/^[A-Z]+$/', $lines[$i])) {
                $currency .= ' '.$lines[$i++];
            }

            $addressChanged = null;

            if ($i < $n && preg_match(self::DATE_PATTERN, $lines[$i])) {
                $addressChanged = $lines[$i++];
            }

            $sourceOfAddress = $i < $n ? $lines[$i++] : null;

            $shareholders[] = [
                'name' => $name,
                'address' => implode(', ', $address),
                'id_number' => $idNumber,
                'nationality' => $nationality,
                'shares' => $shares,
                'share_type' => $shareType,
                'currency' => $currency ?: null,
                'address_changed' => $addressChanged,
                'source_of_address' => $sourceOfAddress,
            ];
        }

        return $shareholders;
    }

    private function positionPattern(): string
    {
        return '/^(.*?)\s+(\d{2} [A-Z]{3} \d{4})\s+(\S+)\s*$/';
    }

    /**
     * @return string[]
     */
    private function lines(string $block): array
    {
        return array_values(array_filter(
            array_map('trim', explode("\n", trim($block))),
            fn ($line) => $line !== ''
        ));
    }

    /**
     * Captures raw text strictly between two label anchors — robust to a
     * value or a label wrapping across PDF lines, since it doesn't parse
     * line-by-line, just finds two anchor positions and slices between
     * them. $clean collapses internal whitespace/newlines to single spaces;
     * pass false to keep line breaks (used for the address, which needs
     * its own joining logic).
     */
    private function between(string $text, string $startPattern, string $stopPattern, bool $clean = true): ?string
    {
        if (! preg_match('/'.$startPattern.'/s', $text, $m, PREG_OFFSET_CAPTURE)) {
            return null;
        }

        $start = $m[0][1] + strlen($m[0][0]);
        $rest = substr($text, $start);

        $value = preg_match('/'.$stopPattern.'/s', $rest, $stopMatch, PREG_OFFSET_CAPTURE)
            ? substr($rest, 0, $stopMatch[0][1])
            : $rest;

        return $clean ? trim(preg_replace('/\s+/', ' ', $value)) : $value;
    }

    /**
     * Joins the multi-line registered address block into one line, e.g.
     * "123 ABC ROAD\n#01-02\nABC BUILDING\nSINGAPORE (123456)" becomes
     * "123 ABC ROAD, #01-02, ABC BUILDING, SINGAPORE (123456)" — matching
     * the single-line shape MyInfo's registered_address already produces.
     *
     * A line is dropped if it isn't valid UTF-8 — smalot/pdfparser hits a
     * font/CMap glitch on some ACRA-generated PDFs (including the specimen
     * this was built against) that decodes one line of a wrapped address
     * into raw invalid bytes rather than throwing, so a printable-character
     * check alone wouldn't catch it (the garbage still looks like letters).
     * That line's actual content (usually a building name) is lost rather
     * than guessed at.
     */
    private function joinAddressLines(string $raw): string
    {
        $lines = $this->lines($raw);

        $lines = array_filter($lines, fn ($line) => mb_check_encoding($line, 'UTF-8'));

        return implode(', ', $lines);
    }
}
