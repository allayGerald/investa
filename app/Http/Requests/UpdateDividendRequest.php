<?php

namespace App\Http\Requests;

use App\Enums\DividendType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDividendRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ticker_id' => [
                'required',
                'integer',
                'exists:tickers,id',
                Rule::exists('transactions', 'ticker_id')->where(function ($query) {
                    $query->where('user_id', $this->user()->id);
                }),
            ],
            'ex_dividend_date' => [
                'required',
                'date',
                'before_or_equal:today',
            ],
            'record_date' => [
                'nullable',
                'date',
                'before_or_equal:ex_dividend_date',
            ],
            'payment_date' => [
                'nullable',
                'date',
                'after_or_equal:ex_dividend_date',
            ],
            'amount_per_share' => [
                'required',
                'numeric',
                'min:0.0001',
                'max:999999.9999',
            ],
            'shares_held' => [
                'nullable',
                'integer',
                'min:1',
                'max:999999999',
            ],
            'total_amount' => [
                'nullable',
                'numeric',
                'min:0.01',
                'max:999999999.99',
            ],
            'dividend_type' => [
                'required',
                Rule::enum(DividendType::class),
            ],
            'tax_withheld' => [
                'nullable',
                'numeric',
                'min:0',
                'max:999999.99',
            ],
            'net_amount' => [
                'nullable',
                'numeric',
                'min:0',
                'max:999999999.99',
            ],
            'notes' => [
                'nullable',
                'string',
                'max:1000',
            ],
            'is_reinvested' => [
                'boolean',
            ],
            'reinvestment_transaction_id' => [
                'nullable',
                'integer',
                'exists:transactions,id',
                Rule::exists('transactions', 'id')->where(function ($query) {
                    $query->where('user_id', $this->user()->id);
                }),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'ticker_id.exists' => 'You must own shares in this stock to record dividends.',
            'ex_dividend_date.before_or_equal' => 'Ex-dividend date cannot be in the future.',
            'record_date.before_or_equal' => 'Record date must be before or on the ex-dividend date.',
            'payment_date.after_or_equal' => 'Payment date must be after or on the ex-dividend date.',
            'amount_per_share.min' => 'Dividend amount per share must be at least $0.0001.',
            'shares_held.min' => 'Shares held must be at least 1.',
            'total_amount.min' => 'Total dividend amount must be at least $0.01.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'record_date' => $this->record_date ?: null,
            'payment_date' => $this->payment_date ?: null,
            'shares_held' => $this->shares_held ?: null,
            'total_amount' => $this->total_amount ?: null,
            'tax_withheld' => $this->tax_withheld ?: null,
            'net_amount' => $this->net_amount ?: null,
            'notes' => $this->notes ?: null,
            'reinvestment_transaction_id' => $this->reinvestment_transaction_id ?: null,
            'is_reinvested' => $this->boolean('is_reinvested'),
        ]);
    }
}
