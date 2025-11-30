<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Models\Product;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $product = $this->route('product');
        $productId = $product instanceof Product ? $product->id : (int) $product;

        return [
            'category_id' => ['required','integer','exists:categories,id'],
            'brand_id'     => ['required','integer','exists:brands,id'],
            'name'        => ['required','string','max:255'],
            'size'        => ['nullable','string','max:255'],
            'type'        => ['nullable','string','max:255'],
            'color'       => ['nullable','string','max:255'],
            'tage'        => ['nullable','string','max:255'],
            'price'       => ['required','numeric','min:0'],
            'active'      => ['sometimes','boolean'],
            'image'       => ['nullable','url','max:2048'],
            'description' => ['nullable','string'],
        ];
    }
}
