<?php

namespace App\Modules\DataSource\BizFile;

use RuntimeException;

/**
 * Anything that should bounce the applicant back to Source Selection with a
 * plain-English reason — wrong document type, unreadable PDF, too old.
 * SourceSelectionController::store() already catches RuntimeException and
 * turns it into a form error, so this needs no special handling upstream.
 */
class BizFileParseException extends RuntimeException
{
}
