<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BranchRequest extends FormRequest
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
        $branch = $this->route('branch');
        $branchId = is_object($branch) ? $branch->id : $branch;

        return [
            'name' => [
                'required',
                'string',
                'max:190',
                Rule::unique("branches", "name")->ignore($branchId)
            ],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:20'],
            'latitude' => ['nullable', 'max:190'],
            'longitude' => ['nullable', 'max:190'],
            'city' => ['required', 'string', 'max:190'],
            'state' => ['required', 'string', 'max:190'],
            'zip_code' => ['required', 'string'],
            'address' => ['required', 'string', 'max:500'],
            'status' => ['required', 'numeric', 'max:24'],
            'is_payment_enabled' => ['required', 'numeric', 'max:24'],
            'is_auto_print_enabled' => ['required', 'numeric', 'max:24'],
            'google_review_url' => [
                'nullable',
                function ($attribute, $value, $fail) {
                    if (is_string($value)) {
                        if (strlen($value) > 2048) {
                            $fail('The ' . $attribute . ' must not be greater than 2048 characters.');
                        }
                    } else {
                        if (!$value instanceof \Illuminate\Http\UploadedFile) {
                            $fail('The ' . $attribute . ' must be a valid string URL or image.');
                        } else {
                            $validator = \Illuminate\Support\Facades\Validator::make(
                                [$attribute => $value],
                                [$attribute => 'image|mimes:jpg,jpeg,png|max:2048']
                            );
                            if ($validator->fails()) {
                                $fail($validator->errors()->first($attribute));
                            }
                        }
                    }
                }
            ],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ];
    }
}
