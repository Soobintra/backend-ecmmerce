<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StockStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        // You already gate writes via 'role:admin' middleware
        return true;
    }

    public function rules(): array
    {
        return [
            'product_id'   => ['required', 'exists:products,id'],
            'quantity'     => ['required', 'integer', 'min:0'],
            'price_in'     => ['nullable', 'numeric', 'min:0'],
            'received_date'=> ['nullable', 'date'],
            'notes'        => ['nullable', 'string', 'max:2000'],
        ];
    }
}
