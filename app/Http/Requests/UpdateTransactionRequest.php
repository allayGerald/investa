<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Authorization is handled in the controller
    }

    public function rules(): array
    {
        return [
            'ticker_id' => ['required', 'exists:tickers,id'],
            'transaction_type' => ['required', 'in:buy,sell'],
            'transaction_date' => ['required', 'date', 'before_or_equal:today'],
            'shares' => ['required', 'integer', 'min:1'],
            'price_per_share' => ['required', 'numeric', 'min:0.01'],
            'total_amount' => ['required', 'numeric', 'min:0.01'],
            'total_charges' => ['required', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'ticker_id.required' => 'Please select a ticker.',
            'ticker_id.exists' => 'The selected ticker is invalid.',
            'transaction_type.required' => 'Transaction type is required.',
            'transaction_type.in' => 'Transaction type must be either buy or sell.',
            'transaction_date.required' => 'Transaction date is required.',
            'transaction_date.before_or_equal' => 'Transaction date cannot be in the future.',
            'shares.required' => 'Number of shares is required.',
            'shares.min' => 'You must specify at least 1 share.',
            'price_per_share.required' => 'Price per share is required.',
            'price_per_share.min' => 'Price per share must be greater than 0.',
            'total_amount.required' => 'Total amount is required.',
            'total_amount.min' => 'Total amount must be greater than 0.',
            'total_charges.required' => 'Total charges is required.',
            'total_charges.min' => 'Total charges cannot be negative.',
        ];
    }
}
