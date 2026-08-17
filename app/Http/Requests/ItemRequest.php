<?php

namespace App\Http\Requests;

use App\Rules\IniAmount;
use App\Traits\DefaultAccessModelTrait;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ItemRequest extends FormRequest
{
    use DefaultAccessModelTrait;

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
        $branchId = $this->branch();

        return [
            'name' => [
                'required',
                'string',
                'max:190',
                Rule::unique("items", "name")->where('branch_id', $branchId)->whereNull('deleted_at')->ignore($this->route('item.id'))
            ],
            'item_category_id' => [
                'required',
                'numeric',
                'not_in:0',
                Rule::exists('item_categories', 'id')->where(function ($query) use ($branchId) {
                    return $query->where(function ($subQuery) use ($branchId) {
                        $subQuery->where('branch_id', $branchId)->orWhere('branch_id', 0);
                    });
                })
            ],
            'tax_id' => ['nullable', 'numeric', 'not_in:0'],
            'item_type' => ['required', 'numeric', 'not_in:0'],
            'price' => ['required', new IniAmount()],
            'online_price' => ['nullable', new IniAmount()],
            'is_featured' => ['required', 'numeric', 'not_in:0'],
            'description' => ['nullable', 'string', 'max:5000'],
            'caution' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', 'numeric', 'max:24'],
            'order' => ['required', 'numeric'],
            'variations' => ['nullable', 'json'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ];
    }

    public function attributes()
    {
        return [
            'item_category_id' => strtolower(trans('all.label.item_category_id')),
            'tax_id' => strtolower(trans('all.label.tax_id')),
        ];
    }
}
