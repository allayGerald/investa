<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StockDetailResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     * Provides comprehensive stock details with performance metrics
     */
    public function toArray(Request $request): array
    {
        return [
            // Basic stock information
            'ticker_id' => $this->resource['ticker_id'],
            'symbol' => $this->resource['symbol'],
            'company_name' => $this->resource['company_name'],
            'sector' => $this->resource['sector'],
            'current_price' => $this->formatCurrency($this->resource['current_price']),
            
            'position' => [
                'total_shares' => (int) $this->resource['total_shares'],
                'average_cost_per_share' => $this->formatCurrency($this->resource['average_cost_per_share']),
                'average_cost_per_share_with_charges' => $this->formatCurrency($this->resource['average_cost_per_share_with_charges']),
                'total_buy_cost' => $this->formatCurrency($this->resource['total_buy_cost']),
                'total_buy_cost_with_charges' => $this->formatCurrency($this->resource['total_buy_cost_with_charges']),
                'current_market_value' => $this->formatCurrency($this->resource['current_market_value']),
                'cost_basis_remaining' => $this->formatCurrency($this->resource['cost_basis_remaining']),
                'net_cash_outflow' => $this->formatCurrency($this->resource['net_cash_outflow']),
            ],
            
            'performance' => [
                'unrealized_profit_loss' => $this->formatCurrency($this->resource['unrealized_profit_loss']),
                'unrealized_profit_loss_percentage' => $this->formatPercentage($this->resource['unrealized_profit_loss_percentage']),
                'price_vs_average_cost' => $this->formatCurrency($this->resource['price_vs_average_cost']),
                'price_vs_average_cost_with_charges' => $this->formatCurrency($this->resource['price_vs_average_cost_with_charges']),
                'is_profitable' => ($this->resource['total_return'] ?? $this->resource['unrealized_profit_loss']) > 0,
            ],
            
            'total_shares_sold' => $this->when($this->resource['sell_transactions'] > 0, (int) $this->resource['total_shares_sold']),
            
            'transaction_summary' => [
                'total_transactions' => $this->resource['total_transactions'],
                'buy_transactions' => $this->resource['buy_transactions'],
                'sell_transactions' => $this->resource['sell_transactions'],
                'total_charges_paid' => $this->formatCurrency($this->resource['total_charges_paid']),
            ],
            
            'realized_trading' => $this->when($this->resource['sell_transactions'] > 0, [
                'total_shares_sold' => $this->resource['total_shares_sold'],
                'total_sell_proceeds' => $this->formatCurrency($this->resource['total_sell_proceeds']),
                'cost_basis_sold' => $this->formatCurrency($this->resource['cost_basis_sold'] ?? 0),
                'realized_profit_loss' => $this->formatCurrency($this->resource['realized_profit_loss'] ?? 0),
                'realized_profit_loss_percentage' => $this->formatPercentage($this->resource['realized_profit_loss_percentage'] ?? 0),
            ]),

            'dividend_income' => [
                'total_dividends_gross' => $this->formatCurrency($this->resource['total_dividends_gross'] ?? 0),
                'total_dividends_net' => $this->formatCurrency($this->resource['total_dividends_net'] ?? 0),
                'payment_count' => (int) ($this->resource['dividend_payment_count'] ?? 0),
            ],

            'total_return' => [
                'amount' => $this->formatCurrency($this->resource['total_return'] ?? 0),
                'percentage' => $this->formatPercentage($this->resource['total_return_percentage'] ?? 0),
                'is_profitable' => ($this->resource['total_return'] ?? 0) > 0,
            ],
            
            'time_metrics' => [
                'average_days_held' => $this->resource['average_days_held'],
                'first_transaction_date' => $this->resource['first_transaction_date'],
                'last_transaction_date' => $this->resource['last_transaction_date'],
            ],
            
            'meta' => [
                'last_updated' => now()->toISOString(),
                'currency' => 'TZS',
            ]
        ];
    }

    /**
     * Format currency values consistently
     */
    private function formatCurrency(int|float $value): array
    {
        $floatValue = (float) $value;
        return [
            'raw' => $floatValue,
            'formatted' => 'TZS ' . number_format($floatValue, 2),
            'display' => number_format($floatValue, 2)
        ];
    }

    /**
     * Format percentage values consistently
     */
    private function formatPercentage(int|float $value): array
    {
        return [
            'raw' => $value,
            'formatted' => number_format($value, 2) . '%',
            'display' => number_format($value, 2)
        ];
    }
}
