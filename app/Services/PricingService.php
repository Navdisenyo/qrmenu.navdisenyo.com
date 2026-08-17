<?php

namespace App\Services;

use App\Models\Item;
use App\Enums\OrderType;

class PricingService
{
    /**
     * Resolve the price for an item based on the order type and delivery provider.
     * 
     * @param Item $item
     * @param int $orderType
     * @param string|null $deliveryProvider
     * @return array Returns an array with 'billed_price', 'original_price', 'online_price_used'
     */
    public static function resolvePrice(Item $item, int $orderType, ?string $deliveryProvider): array
    {
        $originalPrice = $item->price;
        $billedPrice = $originalPrice;
        $onlinePriceUsed = false;

        if ($orderType == OrderType::DELIVERY && in_array(strtolower($deliveryProvider), ['zomato', 'swiggy'])) {
            if ($item->online_price > 0) {
                $billedPrice = $item->online_price;
                $onlinePriceUsed = true;
            }
        }

        return [
            'original_price'    => $originalPrice,
            'billed_price'      => $billedPrice,
            'online_price_used' => $onlinePriceUsed
        ];
    }
}
