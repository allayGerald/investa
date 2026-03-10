<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateTickerPriceRequest;
use App\Models\Ticker;
use App\Services\TickerService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TickerController extends Controller
{
    public function __construct(
        private TickerService $tickerService
    ) {}

    public function index(Request $request)
    {
        $filters = $request->only(['per_page', 'search']);
        
        // Validate per_page parameter
        if (isset($filters['per_page'])) {
            $filters['per_page'] = (int) $filters['per_page'];
            if (!in_array($filters['per_page'], [5, 10, 15, 25, 50])) {
                $filters['per_page'] = 15; // Default fallback
            }
        }

        $tickers = $this->tickerService->getPaginatedTickers($filters);

        return Inertia::render('Tickers/Index', [
            'tickers' => $tickers->items(),
            'pagination' => [
                'current_page' => $tickers->currentPage(),
                'last_page' => $tickers->lastPage(),
                'per_page' => $tickers->perPage(),
                'total' => $tickers->total(),
                'from' => $tickers->firstItem(),
                'to' => $tickers->lastItem(),
                'has_more_pages' => $tickers->hasMorePages(),
                'links' => $tickers->linkCollection(),
            ],
            'filters' => $filters,
        ]);
    }

    public function updatePrice(UpdateTickerPriceRequest $request, Ticker $ticker)
    {
        $this->tickerService->updateTickerPrice($ticker, $request->validated()['price']);

        return redirect()->route('tickers.index')
            ->with('success', 'Price updated successfully.');
    }

    public function bulkUpdatePrices(UpdateTickerPriceRequest $request)
    {
        $results = $this->tickerService->bulkUpdatePrices($request->validated()['prices']);

        return redirect()->route('tickers.index')
            ->with('success', count($results) . ' prices updated successfully.');
    }
}
