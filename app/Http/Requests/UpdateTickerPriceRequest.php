<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTickerPriceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'price' => ['required', 'numeric', 'min:0.01'],
            'prices' => ['sometimes', 'array'],
            'prices.*.ticker_id' => ['required_with:prices', 'exists:tickers,id'],
            'prices.*.price' => ['required_with:prices', 'numeric', 'min:0.01'],
        ];
    }

    public function messages(): array
    {
        return [
            'price.required' => 'Price is required.',
            'price.min' => 'Price must be greater than 0.',
            'prices.*.ticker_id.required_with' => 'Ticker is required for bulk updates.',
            'prices.*.ticker_id.exists' => 'Selected ticker is invalid.',
            'prices.*.price.required_with' => 'Price is required for each ticker.',
            'prices.*.price.min' => 'Price must be greater than 0.',
        ];
    }
}
