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
        $isSplit = $this->input('transaction_type') === 'split';

        return [
            'ticker_id' => ['required', 'exists:tickers,id'],
            'transaction_type' => ['required', 'in:buy,sell,split'],
            'transaction_date' => ['required', 'date', 'before_or_equal:today'],
            'shares' => ['required', 'integer', 'min:1'],
            'price_per_share' => $isSplit ? ['required', 'numeric', 'in:0'] : ['required', 'numeric', 'min:0.01'],
            'total_amount' => $isSplit ? ['required', 'numeric', 'in:0'] : ['required', 'numeric', 'min:0.01'],
            'total_charges' => $isSplit ? ['required', 'numeric', 'in:0'] : ['required', 'numeric', 'min:0'],
            'split_ratio_from' => $isSplit ? ['required', 'integer', 'min:1'] : ['nullable', 'integer', 'min:1'],
            'split_ratio_to' => $isSplit ? ['required', 'integer', 'min:1', 'gt:split_ratio_from'] : ['nullable', 'integer', 'min:1'],
            'funded_amount' => ['nullable', 'numeric', 'min:0'],
            'control_number' => ['nullable', 'string', 'max:50'],
            'bank_reference' => ['nullable', 'string', 'max:50'],
        ];
    }

    public function messages(): array
    {
        return [
            'ticker_id.required' => 'Please select a ticker.',
            'ticker_id.exists' => 'The selected ticker is invalid.',
            'transaction_type.required' => 'Transaction type is required.',
            'transaction_type.in' => 'Transaction type must be buy, sell, or split.',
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
            'split_ratio_from.required' => 'Split ratio (from) is required for split transactions.',
            'split_ratio_from.min' => 'Split ratio (from) must be at least 1.',
            'split_ratio_to.required' => 'Split ratio (to) is required for split transactions.',
            'split_ratio_to.gt' => 'Split ratio (to) must be greater than split ratio (from).',
            'funded_amount.min' => 'Funded amount cannot be negative.',
            'control_number.max' => 'Control number cannot exceed 50 characters.',
            'bank_reference.max' => 'Bank reference cannot exceed 50 characters.',
        ];
    }
}
