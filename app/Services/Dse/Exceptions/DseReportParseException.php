<?php

namespace App\Services\Dse\Exceptions;

use RuntimeException;

/**
 * Thrown when a DSE daily report cannot be parsed reliably, e.g. the equity
 * section is missing or the report format has changed unexpectedly.
 *
 * Callers must treat this as fatal for the affected report and never persist
 * partial data.
 */
class DseReportParseException extends RuntimeException
{
}
