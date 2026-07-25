<?php

namespace App\Modules\DataSource\BizFile;

use Smalot\PdfParser\Parser as SmalotParser;

/**
 * Native text-layer extraction only. ACRA's BizFile PDFs are generated
 * (not scanned), so the text layer is reliable — OCR is unnecessary
 * complexity for the common case. A genuinely scanned/image-only upload
 * falls through with near-empty text and is rejected by hasUsableText(),
 * rather than silently producing garbage; OCR fallback is a future addition
 * for that case, not built here.
 */
class PdfTextExtractor
{
    private const MIN_USABLE_CHARS = 200;

    /**
     * @return array{pages: array<int, string>, full_text: string}
     */
    public function extract(string $filePath): array
    {
        $pdf = (new SmalotParser)->parseFile($filePath);

        $pages = array_map(fn ($page) => $page->getText(), $pdf->getPages());

        return [
            'pages' => $pages,
            'full_text' => implode("\n", $pages),
        ];
    }

    public function hasUsableText(string $fullText): bool
    {
        return mb_strlen(trim($fullText)) >= self::MIN_USABLE_CHARS;
    }
}
