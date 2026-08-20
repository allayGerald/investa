<?php

namespace App\Services\Dse;

use App\Services\Dse\Exceptions\DseReportDownloadException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Retrieves the raw report document for a single DSE daily report URL.
 *
 * The endpoint serves the report as pdf2htmlEX HTML (not a raw PDF). This class
 * is concerned only with transport (timeout, retry, error handling, content
 * validation) - never parsing.
 */
class DseReportDownloader
{
    public function download(string $url): string
    {
        try {
            $response = Http::timeout((int) config('services.dse.report_timeout', 60))
                ->retry(3, 500, throw: false)
                ->get($url);
        } catch (ConnectionException $e) {
            Log::error('DSE import: connection failed while downloading report', [
                'url' => $url,
                'error' => $e->getMessage(),
            ]);

            throw new DseReportDownloadException("Connection failed for report: {$url}", previous: $e);
        }

        if (! $response->successful()) {
            Log::error('DSE import: non-successful response while downloading report', [
                'url' => $url,
                'status' => $response->status(),
            ]);

            throw new DseReportDownloadException(
                "Report download failed with HTTP {$response->status()}: {$url}"
            );
        }

        $body = $response->body();

        if (! $this->looksLikeReport($body)) {
            Log::error('DSE import: downloaded report is not a recognised report document', [
                'url' => $url,
                'content_type' => $response->header('Content-Type'),
            ]);

            throw new DseReportDownloadException("Downloaded document is not a recognised DSE report: {$url}");
        }

        return $body;
    }

    /**
     * The report is a pdf2htmlEX HTML rendering. Accept a raw PDF too, in case
     * the endpoint ever serves one directly.
     */
    private function looksLikeReport(string $body): bool
    {
        return str_contains($body, 'pdf2htmlEX')
            || str_starts_with($body, '%PDF-')
            || str_contains($body, '<div class="t');
    }
}
