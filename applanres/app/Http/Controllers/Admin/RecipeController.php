<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use App\Models\Item;
use App\Models\ItemRecipe;
use App\Services\RecipeService;
use Exception;

class RecipeController extends AdminController
{
    protected RecipeService $recipeService;

    public function __construct(RecipeService $recipeService)
    {
        parent::__construct();
        $this->recipeService = $recipeService;
    }

    /**
     * Get recipe ingredients for an item (and optional variation).
     */
    public function index(Item $item, Request $request)
    {
        try {
            $variationId = $request->query('item_variation_id');

            $recipes = ItemRecipe::with('inventory')
                ->where('item_id', $item->id)
                ->when($variationId, function ($query) use ($variationId) {
                    $query->where('item_variation_id', $variationId);
                }, function ($query) {
                    $query->whereNull('item_variation_id');
                })
                ->get();

            $formatted = $recipes->map(function ($recipe) {
                return [
                    'id'             => $recipe->id,
                    'inventory_id'   => $recipe->inventory_id,
                    'inventory_name' => optional($recipe->inventory)->name,
                    'inventory_unit' => optional($recipe->inventory)->unit,
                    'quantity'       => (float) $recipe->quantity,
                    'unit'           => $recipe->unit,
                ];
            });

            return response()->json([
                'status' => true,
                'data'   => $formatted
            ]);
        } catch (Exception $exception) {
            return response()->json([
                'status'  => false,
                'message' => $exception->getMessage()
            ], 422);
        }
    }

    /**
     * Store/Update recipe ingredients for an item (and optional variation).
     */
    public function store(Item $item, Request $request)
    {
        try {
            $request->validate([
                'item_variation_id' => 'nullable|integer',
                'ingredients'       => 'present|array',
                'ingredients.*.inventory_id' => 'required|integer|exists:inventories,id',
                'ingredients.*.quantity'     => 'required|numeric|min:0.0001',
                'ingredients.*.unit'         => 'required|string|max:60',
            ]);

            $this->recipeService->updateRecipes(
                $item->id,
                $request->item_variation_id,
                $request->ingredients
            );

            return response()->json([
                'status'  => true,
                'message' => 'Recipe updated successfully.'
            ]);
        } catch (Exception $exception) {
            return response()->json([
                'status'  => false,
                'message' => $exception->getMessage()
            ], 422);
        }
    }
}
