<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCustomerRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array {
        return [
            'name'    => ['required','string','max:255'],
            'email'   => ['required','email','max:255','unique:customers,email'],
            'phone'   => ['nullable','string','max:50'],
            'company' => ['nullable','string','max:255'],
            'avatar'  => ['nullable','url','max:2048'],
        ];
    }
}
