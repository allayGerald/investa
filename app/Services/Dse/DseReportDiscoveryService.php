<?php

namespace App\Services\Dse;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Discovers available DSE daily reports (trading date + opaque report URL)
 * from the DSE website's server-rendered "Daily Market Reports" listing.
 *
 * Report URLs are treated as opaque tokens and are never reconstructed
 * locally.
 */
class DseReportDiscoveryService
{
    private const REPORT_PATH = '/get/daily/report/';

    /**
     * Discover reports, optionally filtered to an inclusive date range.
     *
     * @return array<int, array{date: CarbonInterface, url: string}>
     */
    public function discover(?CarbonInterface $from = null, ?CarbonInterface $to = null): array
    {
        $html = $this->fetchListing();

        if ($html === null) {
            return [];
        }

        $reports = $this->extractReports($html);

        if ($reports === []) {
            Log::warning('DSE import: no reports found on listing page; format may have changed.');
        }

        return array_values(array_filter($reports, function (array $report) use ($from, $to): bool {
            /** @var CarbonInterface $date */
            $date = $report['date'];

            if ($from !== null && $date->lt($from->copy()->startOfDay())) {
                return false;
            }

            if ($to !== null && $date->gt($to->copy()->endOfDay())) {
                return false;
            }

            return true;
        }));
    }

    private function fetchListing(): ?string
    {
        $url = (string) config('services.dse.reports_listing_url');

        try {
            $response = Http::withHeaders([
                'User-Agent' => (string) config('services.dse.user_agent'),
            ])
                ->timeout((int) config('services.dse.report_timeout', 60))
                ->retry(3, 500, throw: false)
                ->get($url);
        } catch (ConnectionException $e) {
            Log::error('DSE import: failed to fetch report listing', [
                'url' => $url,
                'error' => $e->getMessage(),
            ]);

            return null;
        }

        if (! $response->successful()) {
            Log::error('DSE import: report listing returned non-successful response', [
                'url' => $url,
                'status' => $response->status(),
            ]);

            return null;
        }

        return $response->body();
    }

    /**
     * @return array<int, array{date: CarbonInterface, url: string}>
     */
    private function extractReports(string $html): array
    {
        $dom = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML($html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new DOMXPath($dom);
        $anchors = $xpath->query(sprintf("//a[contains(@href, '%s')]", self::REPORT_PATH));

        if ($anchors === false) {
            return [];
        }

        $reports = [];
        $seen = [];

        foreach ($anchors as $anchor) {
            if (! $anchor instanceof DOMElement) {
                continue;
            }

            $url = trim($anchor->getAttribute('href'));

            if ($url === '' || isset($seen[$url])) {
                continue;
            }

            $date = $this->resolveDate($anchor);

            if ($date === null) {
                continue;
            }

            $seen[$url] = true;
            $reports[] = ['date' => $date, 'url' => $url];
        }

        return $reports;
    }

    /**
     * Walk up the DOM from a report anchor to find the card's trading date.
     */
    private function resolveDate(DOMElement $anchor): ?CarbonInterface
    {
        $node = $anchor;

        for ($level = 0; $level < 6 && $node->parentNode instanceof DOMElement; $level++) {
            $node = $node->parentNode;
            $date = $this->parseDateFromText($node->textContent);

            if ($date !== null) {
                return $date;
            }
        }

        return null;
    }

    private function parseDateFromText(string $text): ?CarbonInterface
    {
        // Matches e.g. "Date: 14th August 2026" (ordinal suffix optional).
        if (! preg_match('/(\d{1,2})(?:st|nd|rd|th)?\s+([A-Za-z]+)\s+(\d{4})/', $text, $m)) {
            return null;
        }

        try {
            return Carbon::parse("{$m[1]} {$m[2]} {$m[3]}")->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }
}
