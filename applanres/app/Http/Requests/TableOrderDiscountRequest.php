<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TableOrderDiscountRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'discount'       => ['required', 'numeric', 'min:0'],
            'discount_type'  => ['nullable', 'string', 'in:fixed,percentage'],
            'discount_value' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
