<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;
use App\Traits\DefaultAccessModelTrait;

class InventoryRequest extends FormRequest
{
    use DefaultAccessModelTrait;

    protected function prepareForValidation(): void
    {
        $sku = $this->input('sku');
        $unit = $this->input('unit');

        $this->merge([
            'sku'  => is_string($sku) && trim($sku) === '' ? null : $sku,
            'unit' => is_string($unit) && trim($unit) === '' ? null : $unit,
        ]);
    }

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
        $inventory = $this->route('inventory');
        $inventoryId = is_object($inventory) ? $inventory->id : $inventory;
        $branchId = (int) $this->branch();

        if (auth()->check() && (int) auth()->user()->branch_id > 0) {
            $branchId = (int) auth()->user()->branch_id;
        }

        return [
            'name' => [
                'required',
                'string',
                'max:190',
                Rule::unique('inventories', 'name')
                    ->where(fn($query) => $query->where('branch_id', $branchId))
                    ->ignore($inventoryId),
            ],
            'sku' => [
                'nullable',
                'string',
                'max:80',
                Rule::unique('inventories', 'sku')
                    ->where(fn($query) => $query->where('branch_id', $branchId))
                    ->ignore($inventoryId),
            ],
            'unit'              => ['nullable', 'string', 'max:60'],
            'stock_quantity'    => ['nullable', 'numeric', 'min:0'],
            'alert_quantity'    => ['nullable', 'numeric', 'min:0'],
            'cost_price'        => ['nullable', 'numeric', 'min:0'],
            'purchase_price'    => ['nullable', 'numeric', 'min:0'],
            'purchase_quantity' => ['nullable', 'numeric', 'min:0'],
            'supplier'          => ['nullable', 'string', 'max:190'],
            'status'            => ['required', 'numeric', 'max:24'],
        ];
    }
}
