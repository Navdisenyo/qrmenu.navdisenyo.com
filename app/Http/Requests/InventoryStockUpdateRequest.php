<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;

class InventoryStockUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'movement_type' => ['required', Rule::in(['in', 'out', 'use'])],
            'quantity'      => ['required', 'numeric', 'gt:0'],
            'note'          => ['nullable', 'string', 'max:5000'],
        ];
    }
}

