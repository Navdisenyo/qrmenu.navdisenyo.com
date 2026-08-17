<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Item;
use App\Models\ItemVariation;
use App\Models\ItemRecipe;
use App\Models\Inventory;
use App\Models\InventoryTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Exception;

class RecipeService
{
    /**
     * Convert recipe unit quantity to inventory base unit quantity.
     * Supported units: KG, Gram, Liter, ML, PCS
     */
    public function convertUnitQuantity(float $quantity, string $fromUnit, string $toUnit): float
    {
        $from = strtolower(trim($fromUnit));
        $to = strtolower(trim($toUnit));

        if ($from === $to) {
            return $quantity;
        }

        // Weight conversions: KG <-> Gram
        if ($from === 'gram' && $to === 'kg') {
            return $quantity / 1000.0;
        }
        if ($from === 'kg' && $to === 'gram') {
            return $quantity * 1000.0;
        }

        // Volume conversions: Liter <-> ML
        if ($from === 'ml' && $to === 'liter') {
            return $quantity / 1000.0;
        }
        if ($from === 'liter' && $to === 'ml') {
            return $quantity * 1000.0;
        }

        return $quantity;
    }

    /**
     * Calculate cost price for a specific Item based on its recipes.
     */
    public function calculateCost(Item $item): float
    {
        $recipes = ItemRecipe::where('item_id', $item->id)
            ->whereNull('item_variation_id')
            ->get();

        $totalCost = 0.0;
        foreach ($recipes as $recipe) {
            $inventory = Inventory::find($recipe->inventory_id);
            if ($inventory) {
                $purchaseQty = (float)$inventory->purchase_quantity;
                if ($purchaseQty <= 0) {
                    $purchaseQty = 1.0;
                }
                // Convert recipe quantity to inventory base unit
                $convertedQty = $this->convertUnitQuantity((float)$recipe->quantity, $recipe->unit, $inventory->unit);
                // Cost = (converted quantity * inventory purchase price) / purchase quantity
                $totalCost += ($convertedQty * (float)$inventory->purchase_price) / $purchaseQty;
            }
        }

        return $totalCost;
    }

    /**
     * Calculate cost price for an ItemVariation.
     */
    public function calculateCostForVariation(ItemVariation $variation): float
    {
        $recipes = ItemRecipe::where('item_id', $variation->item_id)
            ->where('item_variation_id', $variation->id)
            ->get();

        // Fallback to item cost if variation recipe is empty
        if ($recipes->isEmpty()) {
            $item = Item::find($variation->item_id);
            return $item ? $this->calculateCost($item) : 0.0;
        }

        $totalCost = 0.0;
        foreach ($recipes as $recipe) {
            $inventory = Inventory::find($recipe->inventory_id);
            if ($inventory) {
                $purchaseQty = (float)$inventory->purchase_quantity;
                if ($purchaseQty <= 0) {
                    $purchaseQty = 1.0;
                }
                $convertedQty = $this->convertUnitQuantity((float)$recipe->quantity, $recipe->unit, $inventory->unit);
                $totalCost += ($convertedQty * (float)$inventory->purchase_price) / $purchaseQty;
            }
        }

        return $totalCost;
    }

    /**
     * Save/Update recipes for a menu item or variation.
     */
    public function updateRecipes(int $itemId, ?int $variationId, array $ingredients): void
    {
        DB::transaction(function () use ($itemId, $variationId, $ingredients) {
            // Delete existing recipe ingredients
            $deleteQuery = ItemRecipe::where('item_id', $itemId);
            if ($variationId) {
                $deleteQuery->where('item_variation_id', $variationId);
            } else {
                $deleteQuery->whereNull('item_variation_id');
            }
            $deleteQuery->delete();

            // Insert new recipe ingredients
            foreach ($ingredients as $ingredient) {
                if (empty($ingredient['inventory_id']) || empty($ingredient['quantity']) || empty($ingredient['unit'])) {
                    continue;
                }

                ItemRecipe::create([
                    'item_id' => $itemId,
                    'item_variation_id' => $variationId,
                    'inventory_id' => $ingredient['inventory_id'],
                    'quantity' => (float)$ingredient['quantity'],
                    'unit' => $ingredient['unit']
                ]);
            }

            // Recalculate cost price
            if ($variationId) {
                $variation = ItemVariation::find($variationId);
                if ($variation) {
                    $variation->cost_price = $this->calculateCostForVariation($variation);
                    $variation->save();
                }
            } else {
                $item = Item::find($itemId);
                if ($item) {
                    $item->cost_price = $this->calculateCost($item);
                    $item->save();

                    // If item has variations, let's also update their fallback prices
                    foreach ($item->variations as $var) {
                        $var->cost_price = $this->calculateCostForVariation($var);
                        $var->save();
                    }
                }
            }
        });
    }

    /**
     * Recalculate all item costs when inventory purchase price changes
     */
    public function recalculateAllCosts(): void
    {
        $items = Item::all();
        foreach ($items as $item) {
            $item->cost_price = $this->calculateCost($item);
            $item->save();
        }

        $variations = ItemVariation::all();
        foreach ($variations as $variation) {
            $variation->cost_price = $this->calculateCostForVariation($variation);
            $variation->save();
        }
    }

    /**
     * Deduct stock based on recipe when an order is completed/paid.
     */
    public function deductStockForOrder(Order $order): void
    {
        DB::transaction(function () use ($order) {
            // Re-fetch lock/fresh status
            $freshOrder = Order::where('id', $order->id)->lockForUpdate()->first();
            if (!$freshOrder || $freshOrder->is_stock_deducted) {
                return;
            }

            foreach ($freshOrder->orderItems as $orderItem) {
                $itemId = $orderItem->item_id;
                $quantityOrdered = (float)$orderItem->quantity;

                // Decode variations
                $itemVariationId = null;
                $decodedVariations = json_decode($orderItem->item_variations);
                if (!empty($decodedVariations)) {
                    foreach ((array)$decodedVariations as $v) {
                        if (isset($v->id)) {
                            $itemVariationId = $v->id;
                            break;
                        }
                    }
                }

                // Retrieve recipe ingredients
                if ($itemVariationId) {
                    $recipes = ItemRecipe::where('item_id', $itemId)
                        ->where('item_variation_id', $itemVariationId)
                        ->get();
                    // Fallback to item-level recipe if variation-specific recipe doesn't exist
                    if ($recipes->isEmpty()) {
                        $recipes = ItemRecipe::where('item_id', $itemId)
                            ->whereNull('item_variation_id')
                            ->get();
                    }
                } else {
                    $recipes = ItemRecipe::where('item_id', $itemId)
                        ->whereNull('item_variation_id')
                        ->get();
                }

                foreach ($recipes as $recipe) {
                    $inventory = Inventory::where('id', $recipe->inventory_id)->lockForUpdate()->first();
                    if ($inventory) {
                        $convertedQty = $this->convertUnitQuantity((float)$recipe->quantity, $recipe->unit, $inventory->unit);
                        $totalDeductQty = $convertedQty * $quantityOrdered;

                        $previousStock = (float)$inventory->stock_quantity;
                        // Clamp remaining stock to 0 to prevent negative stock
                        $newStock = max(0.0, $previousStock - $totalDeductQty);

                        $inventory->stock_quantity = $newStock;
                        $inventory->save();

                        // Log inventory transaction
                        InventoryTransaction::create([
                            'inventory_id'   => $inventory->id,
                            'branch_id'      => $inventory->branch_id,
                            'user_id'        => Auth::id() ?? 1,
                            'movement_type'  => 'use',
                            'quantity'       => $totalDeductQty,
                            'previous_stock' => $previousStock,
                            'current_stock'  => $newStock,
                            'note'           => "Auto-deductions for order #{$freshOrder->order_serial_no}",
                        ]);
                    }
                }
            }

            $freshOrder->is_stock_deducted = true;
            $freshOrder->save();
        });
    }
}
