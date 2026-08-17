<?php

namespace App\Observers;

use App\Models\Order;
use App\Enums\PaymentStatus;
use App\Enums\OrderStatus;
use App\Services\RecipeService;

class OrderObserver
{
    /**
     * Handle the Order "saved" event.
     */
    public function saved(Order $order): void
    {
        // Trigger stock deduction if order status is completed (DELIVERED/ACCEPT) or payment is PAID, and not deducted yet.
        // Also ensure orderItems exist in database (meaning they are already saved/inserted)
        if (($order->payment_status == PaymentStatus::PAID || $order->status == OrderStatus::DELIVERED) && !$order->is_stock_deducted) {
            if ($order->orderItems()->exists()) {
                app(RecipeService::class)->deductStockForOrder($order);
            }
        }
    }
}
