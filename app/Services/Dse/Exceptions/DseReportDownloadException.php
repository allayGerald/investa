<?php

namespace App\Services\Dse\Exceptions;

use RuntimeException;

/**
 * Thrown when a DSE daily report cannot be retrieved or is not a valid PDF.
 */
class DseReportDownloadException extends RuntimeException
{
}
