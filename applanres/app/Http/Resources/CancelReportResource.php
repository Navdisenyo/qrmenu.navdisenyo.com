<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CancelReportResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function toArray(Request $request): array
    {
        $oldValue = $this->old_value;
        if (is_string($oldValue)) {
            $oldValue = json_decode($oldValue, true);
        }

        $newValue = $this->new_value;
        if (is_string($newValue)) {
            $newValue = json_decode($newValue, true);
        }

        $cancelledQty = 0;
        $oldQty = (int) data_get($oldValue, 'quantity', 0);
        
        if ($this->action_type === 'item_removed') {
            $cancelledQty = (int) data_get($oldValue, 'cancelled_qty', $oldQty);
            $newQty = 0;
        } elseif ($this->action_type === 'qty_changed') {
            $newQty = (int) data_get($newValue, 'quantity', 0);
            $cancelledQty = (int) data_get($oldValue, 'cancelled_qty', max(0, $oldQty - $newQty));
        } else {
            $newQty = (int) data_get($newValue, 'quantity', $oldQty);
        }

        $roleName = 'Staff';
        if ($this->user) {
            switch ($this->user->myrole) {
                case \App\Enums\Role::ADMIN:
                    $roleName = 'Admin';
                    break;
                case \App\Enums\Role::CUSTOMER:
                    $roleName = 'Customer';
                    break;
                case \App\Enums\Role::WAITER:
                    $roleName = 'Waiter';
                    break;
                case \App\Enums\Role::CHEF:
                    $roleName = 'Chef';
                    break;
                case \App\Enums\Role::BRANCH_MANAGER:
                    $roleName = 'Branch Manager';
                    break;
                case \App\Enums\Role::POS_OPERATOR:
                    $roleName = 'POS Operator';
                    break;
                case \App\Enums\Role::STUFF:
                    $roleName = 'Staff';
                    break;
            }
        }

        return [
            'id' => $this->id,
            'branch_id' => $this->branch_id,
            'branch_name' => optional($this->branch)->name,
            'user_name' => optional($this->user)->name,
            'user_role' => $roleName,
            'order_id' => $this->order_id,
            'order_serial_no' => optional($this->order)->order_serial_no,
            'table_name' => optional(optional($this->tableSession)->diningTable)->name,
            'item_name' => data_get($oldValue, 'item_name', 'Unknown Item'),
            'old_qty' => $oldQty,
            'new_qty' => $newQty,
            'cancelled_qty' => $cancelledQty,
            'reason' => $this->reason,
            'date' => $this->created_at ? $this->created_at->format('Y-m-d') : null,
            'time' => $this->created_at ? $this->created_at->format('h:i A') : null,
            'created_at' => $this->created_at ? $this->created_at->toIso8601String() : null,
        ];
    }
}
