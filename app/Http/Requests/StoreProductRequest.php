<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // role handled by route middleware
    }

    public function rules(): array
    {
        return [
            'category_id' => ['required','integer','exists:categories,id'],
            'brand_id'     => ['required','integer','exists:brands,id'],
            'name'        => ['required','string','max:255'],
            'sku'         => ['required','string','max:64','unique:products,sku'],
            'price'       => ['required','numeric','min:0'],
            'active'      => ['sometimes','boolean'],
            'image'       => ['nullable','url','max:2048'],
            'description' => ['nullable','string'],
        ];
    }
}
