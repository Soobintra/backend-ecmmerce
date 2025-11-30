<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // auth/role handled by route middleware
    }

    public function rules(): array
    {
        return [
            'name'        => ['required','string','max:100','unique:categories,name'],
            'description' => ['nullable','string','max:255'],
            'tage' => ['nullable','string','max:255'],
        ];
    }
}
