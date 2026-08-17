<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Item;
use App\Models\ItemVariation;
use App\Models\Inventory;
use App\Models\Expense;
use App\Models\Branch;
use App\Models\InventoryTransaction;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Services\RecipeService;
use App\Services\ExpenseService;
use App\Http\Controllers\Admin\InventoryReportController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
use Exception;

class TestRunnerService
{
    public function run()
    {
        $results = [];
        $errors = [];

        try {
            // 1. Run migrations
            Artisan::call('migrate', ['--force' => true]);
            $results['migrations'] = 'Successfully executed migrations.';
        } catch (Exception $e) {
            $errors['migrations'] = $e->getMessage();
            return response()->json(['status' => false, 'results' => $results, 'errors' => $errors]);
        }

        // 2. Fetch or create a Branch
        $branch = Branch::first();
        if (!$branch) {
            $branch = Branch::create([
                'name' => 'Test Branch',
                'email' => 'test@example.com',
                'status' => 1,
                'latitude' => '0',
                'longitude' => '0'
            ]);
        }

        DB::beginTransaction();

        try {
            // 3. Test Inventory Creation with purchase details
            $inventory = Inventory::create([
                'branch_id'         => $branch->id,
                'name'              => 'Test Chicken Raw',
                'sku'               => 'CHICK-TEST',
                'unit'              => 'KG',
                'stock_quantity'    => 5.0,
                'alert_quantity'    => 2.0,
                'cost_price'        => 120.0,
                'purchase_price'    => 120.0,
                'purchase_quantity' => 10.0,
                'supplier'          => 'Meat Supplier Ltd',
                'status'            => 1
            ]);

            if ($inventory->purchase_price == 120.0 && $inventory->supplier === 'Meat Supplier Ltd') {
                $results['inventory_creation'] = 'PASSED: Inventory created with purchase fields.';
            } else {
                throw new Exception('Inventory purchase fields mismatch.');
            }

            // 4. Create Menu Item & Recipe BOM
            $category = \App\Models\ItemCategory::first();
            if (!$category) {
                $category = \App\Models\ItemCategory::create([
                    'name' => 'Burgers',
                    'slug' => 'burgers',
                    'status' => 1
                ]);
            }

            $tax = \App\Models\Tax::first();
            if (!$tax) {
                $tax = \App\Models\Tax::create([
                    'name' => 'VAT',
                    'code' => 'VAT',
                    'rate' => 5.0,
                    'status' => 1
                ]);
            }

            $item = Item::create([
                'name' => 'Test Chicken Burger',
                'slug' => 'test-chicken-burger-' . rand(1000, 9999),
                'price' => 250.0,
                'cost_price' => 0.0,
                'status' => 1,
                'item_category_id' => $category->id,
                'tax_id' => $tax->id
            ]);

            // Save recipe: 200 Gram (0.2 KG) of Test Chicken Raw
            $recipeService = app(RecipeService::class);
            $recipeService->updateRecipes($item->id, null, [
                [
                    'inventory_id' => $inventory->id,
                    'quantity'     => 200,
                    'unit'         => 'Gram'
                ]
            ]);

            $item->refresh();
            // Expected cost = 0.2 KG * 120.0 = 24.0
            if (abs($item->cost_price - 24.0) < 0.001) {
                $results['recipe_costing_item'] = 'PASSED: Menu item cost price calculated and saved correctly (24.0).';
            } else {
                throw new Exception("Menu item cost price mismatch. Expected 24.0, got {$item->cost_price}");
            }

            // 5. Test Item Variation Recipe BOM
            $attribute = \App\Models\ItemAttribute::first();
            if (!$attribute) {
                $attribute = \App\Models\ItemAttribute::create([
                    'name' => 'Size',
                    'status' => 1
                ]);
            }

            $variation = ItemVariation::create([
                'item_id' => $item->id,
                'item_attribute_id' => $attribute->id,
                'name' => 'Double Test',
                'price' => 380.0,
                'cost_price' => 0.0
            ]);

            // Save variation recipe: 400 Gram (0.4 KG) of Test Chicken Raw
            $recipeService->updateRecipes($item->id, $variation->id, [
                [
                    'inventory_id' => $inventory->id,
                    'quantity'     => 400,
                    'unit'         => 'Gram'
                ]
            ]);

            $variation->refresh();
            // Expected cost = 0.4 KG * 120.0 = 48.0
            if (abs($variation->cost_price - 48.0) < 0.001) {
                $results['recipe_costing_variation'] = 'PASSED: Variation cost price calculated and saved correctly (48.0).';
            } else {
                throw new Exception("Variation cost price mismatch. Expected 48.0, got {$variation->cost_price}");
            }

            // Create or fetch a user for order association
            $user = \App\Models\User::first();
            if (!$user) {
                $user = \App\Models\User::create([
                    'name' => 'Admin User',
                    'email' => 'admin-' . rand(1000, 9999) . '@example.com',
                    'password' => bcrypt('password'),
                    'phone' => '123456789' . rand(100, 999),
                    'branch_id' => $branch->id,
                    'status' => 1
                ]);
            }

            // 6. Test Stock Auto-Deduction on Order Payment Status Paid
            $order = Order::create([
                'user_id' => $user->id,
                'branch_id' => $branch->id,
                'order_serial_no' => 'TEST-ORD-01',
                'token' => '12345',
                'subtotal' => 500.0,
                'discount' => 0.0,
                'total' => 500.0,
                'order_type' => 1,
                'order_datetime' => now(),
                'payment_status' => PaymentStatus::UNPAID,
                'status' => OrderStatus::PENDING,
                'is_stock_deducted' => false
            ]);

            OrderItem::create([
                'order_id' => $order->id,
                'branch_id' => $branch->id,
                'item_id' => $item->id,
                'quantity' => 2,
                'discount' => 0.0,
                'price' => 250.0,
                'total_price' => 500.0,
                'item_variations' => '[]',
                'item_extras' => '[]'
            ]);

            // Trigger stock deduction by making order PAID and saving
            $order->payment_status = PaymentStatus::PAID;
            $order->save();

            $inventory->refresh();
            // Stock deduction: 2 * 0.2 KG = 0.4 KG
            // New stock: 5.0 - 0.4 = 4.6 KG
            if (abs($inventory->stock_quantity - 4.6) < 0.001) {
                $results['stock_deduction'] = 'PASSED: Stock successfully auto-deducted (5.0 -> 4.6 KG) with correct Gram-to-KG conversion.';
            } else {
                throw new Exception("Stock deduction mismatch. Expected 4.6, got {$inventory->stock_quantity}");
            }

            $order->refresh();
            if ($order->is_stock_deducted) {
                $results['stock_deducted_flag'] = 'PASSED: Order is_stock_deducted flag set to true.';
            } else {
                throw new Exception("Order is_stock_deducted is still false.");
            }

            // Assert InventoryTransaction log
            $transaction = InventoryTransaction::where('inventory_id', $inventory->id)->where('movement_type', 'use')->first();
            if ($transaction && abs($transaction->quantity - 0.4) < 0.001) {
                $results['inventory_transaction_logged'] = 'PASSED: InventoryTransaction log recorded correctly.';
            } else {
                throw new Exception("InventoryTransaction log missing or quantity mismatch.");
            }

            // 7. Test Negative Stock Prevention
            $order2 = Order::create([
                'user_id' => $user->id,
                'branch_id' => $branch->id,
                'order_serial_no' => 'TEST-ORD-02',
                'token' => '12346',
                'subtotal' => 7500.0,
                'discount' => 0.0,
                'total' => 7500.0,
                'order_type' => 1,
                'order_datetime' => now(),
                'payment_status' => PaymentStatus::UNPAID,
                'status' => OrderStatus::PENDING,
                'is_stock_deducted' => false
            ]);

            OrderItem::create([
                'order_id' => $order2->id,
                'branch_id' => $branch->id,
                'item_id' => $item->id,
                'quantity' => 30, // 30 * 0.2 KG = 6.0 KG (exceeds current 4.6 KG)
                'discount' => 0.0,
                'price' => 250.0,
                'total_price' => 7500.0,
                'item_variations' => '[]',
                'item_extras' => '[]'
            ]);

            $order2->payment_status = PaymentStatus::PAID;
            $order2->save();

            $inventory->refresh();
            // Stock should be clamped to 0
            if (abs($inventory->stock_quantity - 0.0) < 0.001) {
                $results['negative_stock_prevention'] = 'PASSED: Negative stock prevented (clamped to 0.0).';
            } else {
                throw new Exception("Negative stock prevention failed. Stock went below zero or mismatch: {$inventory->stock_quantity}");
            }

            // 8. Test Expenses
            $expense = Expense::create([
                'branch_id' => $branch->id,
                'name'      => 'Test Internet Bill',
                'category'  => 'Utilities',
                'amount'    => 150.0,
                'date'      => now(),
                'notes'     => 'Monthly test payment'
            ]);

            if ($expense->id) {
                $results['expense_creation'] = 'PASSED: Expense created successfully.';
            } else {
                throw new Exception("Expense creation failed.");
            }

            // 9. Test P&L Report Endpoint Calculation
            // Call the method directly to test logic
            $reportController = new InventoryReportController();
            $reportRequest = new Request();
            $reportRequest->merge([
                'branch_id' => $branch->id,
                'from_date' => now()->format('Y-m-d'),
                'to_date'   => now()->format('Y-m-d')
            ]);
            $reportJson = $reportController->profitLoss($reportRequest)->getData();

            if ($reportJson->status) {
                $reportData = $reportJson->data;
                // Sales: order1 (500) + order2 (7500) = 8000
                // Food Cost: order1 (2 items * 24) + order2 (30 items * 24) = 48 + 720 = 768
                // Expenses: 150
                // Net Profit: 8000 - 768 - 150 = 7082
                if ($reportData->sales == 8000 && $reportData->food_cost == 768 && $reportData->expenses == 150 && $reportData->net_profit == 7082) {
                    $results['profit_loss_report'] = 'PASSED: P&L Report calculations are 100% accurate.';
                } else {
                    throw new Exception("P&L report numbers mismatch. Got Sales: {$reportData->sales}, Food Cost: {$reportData->food_cost}, Expenses: {$reportData->expenses}, Profit: {$reportData->net_profit}");
                }
            } else {
                throw new Exception("P&L report request failed.");
            }

        } catch (Exception $e) {
            $errors['test_execution'] = $e->getMessage();
        } finally {
            DB::rollBack();
        }

        return response()->json([
            'status'  => empty($errors),
            'results' => $results,
            'errors'  => $errors
        ]);
    }
}
