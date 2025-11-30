<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Models\Category;

class UpdateCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $category = $this->route('category'); // model via route binding
        $categoryId = $category instanceof Category ? $category->id : (int) $category;

        return [
            'name'        => [
                'required','string','max:100',
                Rule::unique('categories', 'name')->ignore($categoryId), // ✅ ignore current id
            ],
            'description' => ['nullable','string','max:255'],
        ];
    }
}
