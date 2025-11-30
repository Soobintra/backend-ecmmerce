<?php


namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SupplierStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // middleware handles auth/role
    }

    public function rules(): array
    {
        return [
            'code'         => ['required','string','max:50','unique:suppliers,code'],
            'name'         => ['required','string','max:255'],
            'contact_name' => ['nullable','string','max:255'],
            'email'        => ['nullable','email','max:255','unique:suppliers,email'],
            'phone'        => ['nullable','string','max:50'],
            'address'      => ['nullable','string','max:500'],
            'city'         => ['nullable','string','max:100'],
            'country'      => ['nullable','string','max:100'],
            'active'       => ['boolean'],
            'notes'        => ['nullable','string'],
        ];
    }
}

