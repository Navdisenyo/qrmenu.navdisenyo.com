<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class InventoryWastageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'inventory_id' => ['required', 'integer', 'exists:inventories,id'],
            'quantity'     => ['required', 'numeric', 'min:0.01'],
            'reason'       => ['required', 'string', 'max:190'],
            'note'         => ['nullable', 'string'],
        ];
    }
}
