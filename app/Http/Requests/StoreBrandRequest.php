<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBrandRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // route middleware handles role
    }

    public function rules(): array
    {
        return [
            'name'        => ['required','string','max:100'],
            'symbol'      => ['required','string','max:32','unique:brands,symbol'],
            'description' => ['nullable','string','max:255'],
            'tage' => ['nullable','string','max:255'],
            'location' => ['nullable','string','max:255'],
        ];
    }
}
