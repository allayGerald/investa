<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateTickerPriceRequest;
use App\Models\Ticker;
use App\Services\TickerService;
use Inertia\Inertia;

class TickerController extends Controller
{
    public function __construct(
        private TickerService $tickerService
    ) {}

    public function index()
    {
        $tickers = $this->tickerService->getAllTickers();

        return Inertia::render('Tickers/Index', [
            'tickers' => $tickers,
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
