<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Models\Brand;

class UpdatebrandRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $brand = $this->route('brand');                 // may be brand model (if route model binding)
        $brandId = $brand instanceof Brand ? $brand->id   // safely get the numeric id
                                        : (int) $brand;

        return [
            'name'        => ['required', 'string', 'max:100'],
            'symbol'      => [
                'required', 'string', 'max:32',
                Rule::unique('brands', 'symbol')->ignore($brandId),
            ],
            'description' => ['nullable', 'string', 'max:255'],
            'tage' => ['nullable', 'string', 'max:255'],
        ];
    }
}
