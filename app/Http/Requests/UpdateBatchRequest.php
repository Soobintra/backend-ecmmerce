<?php

// app/Http/Requests/UpdateBatchRequest.php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Models\Batch;

class UpdateBatchRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array {
        $batch = $this->route('batch');
        $id = $batch instanceof Batch ? $batch->id : (int) $batch;

        return [
            'product_id' => ['required','integer','exists:products,id'],
            'batch_no'   => [
                'required','string','max:100',
                Rule::unique('batches','batch_no')
                    ->ignore($id)
                    ->where('product_id', $this->input('product_id')),
            ],
            'mfg_date'   => ['nullable','date'],
            'exp_date'   => ['nullable','date','after_or_equal:mfg_date'],
            'qty'        => ['required','integer','min:0'],
            'location'   => ['nullable','string','max:100'],
            'notes'      => ['nullable','string'],
            'status_override' => ['nullable', Rule::in(['Quarantined','Discarded'])],
        ];
    }
}
