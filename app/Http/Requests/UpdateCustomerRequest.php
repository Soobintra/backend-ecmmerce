<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCustomerRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array {
        $id = $this->route('customer')?->id ?? $this->route('customer');
        return [
            'name'    => ['required','string','max:255'],
            'email'   => ['required','email','max:255', Rule::unique('customers','email')->ignore($id)],
            'phone'   => ['nullable','string','max:50'],
            'address' => ['nullable','string','max:255'],
            'is_active'  => ['boolean'],
        ];
    }
}
