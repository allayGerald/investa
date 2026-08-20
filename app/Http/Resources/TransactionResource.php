<?php

namespace App\Http\Resources;

use App\Enums\TransactionType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ticker_id' => $this->ticker_id,
            'transaction_type' => $this->transaction_type,
            'shares' => $this->shares,
            'price_per_share' => $this->price_per_share,
            'gross_amount' => $this->gross_amount,
            'brokerage_fee' => $this->brokerage_fee,
            'exchange_fee' => $this->exchange_fee,
            'gst' => $this->gst,
            'total_charges' => $this->total_charges,
            'total_amount' => $this->total_amount,
            'transaction_date' => $this->transaction_date,
            'split_ratio_from' => $this->split_ratio_from,
            'split_ratio_to' => $this->split_ratio_to,
            
            // Funding fields (for tracking payment differences)
            'funded_amount' => $this->funded_amount,
            'control_number' => $this->control_number,
            'bank_reference' => $this->bank_reference,
            'broker_balance' => $this->broker_balance,
            'has_funding_difference' => $this->has_funding_difference,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            
            // Ticker relationship
            'ticker' => [
                'id' => $this->ticker->id,
                'symbol' => $this->ticker->symbol,
                'company_name' => $this->ticker->company_name,
                'current_price' => $this->ticker->current_price,
            ],
            
            // Calculated fields (only when ticker relationship is loaded)
            'current_amount' => $this->when($this->relationLoaded('ticker'), function () {
                if ($this->transaction_type === TransactionType::SPLIT) return 0;
                return $this->shares * ($this->ticker?->current_price ?? 0);
            }),
            'profit_loss' => $this->when($this->relationLoaded('ticker'), function () {
                if ($this->transaction_type === TransactionType::SPLIT) return 0;
                $currentAmount = $this->shares * ($this->ticker?->current_price ?? 0);
                return $currentAmount - $this->total_amount;
            }),
            'profit_loss_percentage' => $this->when($this->relationLoaded('ticker'), function () {
                if ($this->transaction_type === TransactionType::SPLIT) return 0.0;
                $currentAmount = $this->shares * ($this->ticker?->current_price ?? 0);
                $profitLoss = $currentAmount - $this->total_amount;
                return $this->total_amount > 0 
                    ? round(($profitLoss / $this->total_amount) * 100, 2)
                    : 0.0;
            }),
            'realized_profit_loss' => $this->when($this->is_realized, $this->realized_profit_loss),
            'realized_profit_loss_percentage' => $this->when($this->is_realized, $this->realized_profit_loss_percentage),
            'is_realized' => $this->is_realized,
        ];
    }
}
