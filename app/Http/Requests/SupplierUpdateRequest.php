<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SupplierUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // middleware handles auth/role
    }

    public function rules(): array
    {
        $id = $this->route('supplier')?->id ?? null;

        return [
            'code'         => ['sometimes','required','string','max:50', Rule::unique('suppliers','code')->ignore($id)],
            'name'         => ['sometimes','required','string','max:255'],
            'contact_name' => ['nullable','string','max:255'],
            'email'        => ['nullable','email','max:255', Rule::unique('suppliers','email')->ignore($id)],
            'phone'        => ['nullable','string','max:50'],
            'address'      => ['nullable','string','max:500'],
            'city'         => ['nullable','string','max:100'],
            'country'      => ['nullable','string','max:100'],
            'active'       => ['boolean'],
            'notes'        => ['nullable','string'],
        ];
    }
}
