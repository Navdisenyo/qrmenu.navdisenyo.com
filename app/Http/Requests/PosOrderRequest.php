<?php

namespace App\Http\Requests;

use App\Enums\Activity;
use App\Enums\OrderType;
use App\Rules\ValidJsonOrder;
use Dipokhalder\Settings\Facades\Settings;
use Illuminate\Foundation\Http\FormRequest;
use App\Enums\PosPaymentMethod;

class PosOrderRequest extends FormRequest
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
            'token' => ['nullable', 'string', 'max:191'],
            'uuid' => ['nullable', 'string', 'max:36'],
            'device_id' => ['nullable', 'string', 'max:255'],
            'offline_created_at' => ['nullable', 'string'],
            'customer_id' => ['nullable', 'numeric'],
            'branch_id' => ['required', 'numeric'],
            'subtotal' => ['required', 'numeric'],
            'discount' => ['nullable', 'numeric'],
            'discount_type' => ['nullable', 'string', 'in:fixed,percentage'],
            'discount_value' => ['nullable', 'numeric', 'min:0'],
            'dining_table_id' => ['nullable'],
            'total' => ['required', 'numeric'],
            'order_type' => ['required', 'numeric'],
            'is_advance_order' => ['required', 'numeric'],
            'delivery_time' => ['nullable', 'string', 'max:255'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'delivery_location' => ['nullable', 'string', 'max:500'],
            'delivery_charge' => ['nullable', 'numeric'],
            'extra_charge' => ['nullable', 'numeric'],
            'delivery_provider' => ['nullable', 'string', 'max:255'],
            'source' => ['required', 'numeric'],
            'items' => ['required', 'json', new ValidJsonOrder],
            // pos_payment_method is required for single-payment orders,
            // but optional when a split payments[] array is provided.
            'pos_payment_method' => !empty(request('payments')) ? ['nullable', 'numeric'] : ['required', 'numeric'],
            'pos_payment_note' => ['nullable', 'string'],
            'pos_received_amount' => (!empty(request('payments')) || request('pos_payment_method') !== PosPaymentMethod::CASH) ? ['nullable', 'numeric'] : ['required', 'numeric'],
            'round_off' => ['nullable', 'numeric'],
            'payments' => ['nullable', 'json'],
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            if (request('order_type') == OrderType::DELIVERY && Settings::group('order_setup')->get("order_setup_delivery") == Activity::DISABLE) {
                $validator->errors()->add('order_type', 'This order type is disabled now you can try another order type right now or call the management.');
            } else if (request('order_type') == OrderType::TAKEAWAY && Settings::group('order_setup')->get("order_setup_takeaway") == Activity::DISABLE) {
                $validator->errors()->add('order_type', 'This order type is disabled now you can try another order type right now or call the management.');
            } else if (blank(request('order_type'))) {
                $validator->errors()->add('order_type', 'This order type is disabled now you can try another order type right now or call the management.');
            }
            // Skip cash-received-amount check for split payments
            if (!empty(request('payments'))) {
                return;
            }
            $roundedTotal = (float) request('total') + (float) request('round_off');
            if (request('pos_payment_method') == PosPaymentMethod::CASH && ($roundedTotal > (float) request('pos_received_amount'))) {
                $validator->errors()->add('pos_received_amount', 'The received amount can not be less than the total amount.');
            }
        });
    }

    public function messages()
    {
        return [
            'pos_payment_note.required' => request('pos_payment_method') == PosPaymentMethod::CARD ? 'Last 4 digits of card is required' : (request('pos_payment_method') == PosPaymentMethod::MOBILE_BANKING ? 'Transaction ID field is required' : 'Payment note field is required'),
            'pos_payment_note.min_digits' => 'The cart must contain at least 4 digits',
            'pos_payment_note.max_digits' => 'The cart must not contain more than 4 digits',
            'pos_received_amount.required' => 'The received amount field is required',
            'dining_table_id.required' => 'The dining table field is required'
        ];
    }
}
