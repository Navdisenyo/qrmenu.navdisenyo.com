<?php

namespace App\Services;

use Exception;
use App\Models\Inventory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use App\Traits\DefaultAccessModelTrait;
use App\Http\Requests\PaginateRequest;
use App\Libraries\QueryExceptionLibrary;
use App\Models\InventoryTransaction;
use App\Http\Requests\InventoryRequest;
use App\Http\Requests\InventoryStockUpdateRequest;

class InventoryService
{
    use DefaultAccessModelTrait;

    public Inventory $inventory;

    protected array $inventoryFilter = [
        'name',
        'sku',
        'unit',
        'status',
    ];

    /**
     * @throws Exception
     */
    public function list(PaginateRequest $request)
    {
        try {
            $requests    = $request->all();
            $method      = $request->get('paginate', 0) == 1 ? 'paginate' : 'get';
            $methodValue = $request->get('paginate', 0) == 1 ? $request->get('per_page', 10) : '*';
            $orderColumn = $request->get('order_column') ?? 'id';
            $orderType   = $request->get('order_type') ?? 'desc';
            $branchId    = $this->resolveBranchId($requests);

            return Inventory::with('branch')->where('branch_id', $branchId)->where(function ($query) use ($requests) {
                foreach ($requests as $key => $request) {
                    if (in_array($key, $this->inventoryFilter)) {
                        if ($request === null || $request === '') {
                            continue;
                        }

                        if ($key === 'status') {
                            $query->where($key, $request);
                        } else {
                            $query->where($key, 'like', '%' . $request . '%');
                        }
                    }
                }
            })->orderBy($orderColumn, $orderType)->$method($methodValue);
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function store(InventoryRequest $request): Inventory
    {
        try {
            DB::transaction(function () use ($request) {
                $this->inventory = Inventory::create([
                    'branch_id'         => $this->currentBranchId(),
                    'name'              => $request->name,
                    'sku'               => $this->nullableValue($request->sku),
                    'unit'              => $request->unit,
                    'stock_quantity'    => $request->stock_quantity ?? 0,
                    'alert_quantity'    => $request->alert_quantity ?? 0,
                    'cost_price'        => $request->cost_price ?? 0,
                    'purchase_price'    => $request->purchase_price ?? 0,
                    'purchase_quantity' => $request->purchase_quantity ?? 0,
                    'supplier'          => $request->supplier ?? null,
                    'status'            => $request->status,
                ]);

                if ((float) $this->inventory->stock_quantity > 0) {
                    InventoryTransaction::create([
                        'inventory_id'   => $this->inventory->id,
                        'branch_id'      => $this->inventory->branch_id,
                        'user_id'        => Auth::id(),
                        'movement_type'  => 'in',
                        'quantity'       => $this->inventory->stock_quantity,
                        'previous_stock' => 0,
                        'current_stock'  => $this->inventory->stock_quantity,
                        'note'           => 'Initial stock',
                    ]);
                }
            });

            return $this->inventory->load('branch');
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            DB::rollBack();
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function show(Inventory $inventory): Inventory
    {
        try {
            $this->guardBranchAccess($inventory);
            return $inventory->load([
                'branch',
                'transactions' => fn($query) => $query->latest()->limit(30),
                'transactions.user',
                'wastages' => fn($query) => $query->latest()->limit(30),
            ]);
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function update(InventoryRequest $request, Inventory $inventory): Inventory
    {
        try {
            $this->guardBranchAccess($inventory);

            DB::transaction(function () use ($request, $inventory) {
                $inventory->update([
                    'name'              => $request->name,
                    'sku'               => $this->nullableValue($request->sku),
                    'unit'              => $request->unit,
                    'alert_quantity'    => $request->alert_quantity ?? 0,
                    'cost_price'        => $request->cost_price ?? 0,
                    'purchase_price'    => $request->purchase_price ?? 0,
                    'purchase_quantity' => $request->purchase_quantity ?? 0,
                    'supplier'          => $request->supplier ?? null,
                    'status'            => $request->status,
                ]);
                app(\App\Services\RecipeService::class)->recalculateAllCosts();
            });

            return $inventory->load('branch');
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            DB::rollBack();
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function destroy(Inventory $inventory): void
    {
        try {
            $this->guardBranchAccess($inventory);
            DB::transaction(function () use ($inventory) {
                $inventory->delete();
            });
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            DB::rollBack();
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function stockUpdate(InventoryStockUpdateRequest $request, Inventory $inventory): Inventory
    {
        try {
            $this->guardBranchAccess($inventory);

            if ($this->canUseOnlyStock() && $request->movement_type !== 'use') {
                throw new Exception('You are allowed to use stock only.', 422);
            }

            DB::transaction(function () use ($request, $inventory) {
                $previousStock = (float) $inventory->stock_quantity;
                $quantity = (float) $request->quantity;

                $currentStock = match ($request->movement_type) {
                    'in' => $previousStock + $quantity,
                    'out', 'use' => $previousStock - $quantity,
                    default => $previousStock,
                };

                if ($currentStock < 0) {
                    throw new Exception('Insufficient stock quantity.', 422);
                }

                $inventory->update(['stock_quantity' => $currentStock]);

                InventoryTransaction::create([
                    'inventory_id'   => $inventory->id,
                    'branch_id'      => $inventory->branch_id,
                    'user_id'        => Auth::id(),
                    'movement_type'  => $request->movement_type,
                    'quantity'       => $quantity,
                    'previous_stock' => $previousStock,
                    'current_stock'  => $currentStock,
                    'note'           => $request->note,
                ]);
            });

            return $inventory->fresh()->load([
                'branch',
                'transactions' => fn($query) => $query->latest()->limit(30),
                'transactions.user',
            ]);
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            DB::rollBack();
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    private function currentBranchId(): int
    {
        if (Auth::check() && (int) Auth::user()->branch_id > 0) {
            return (int) Auth::user()->branch_id;
        }

        return (int) $this->branch();
    }

    private function resolveBranchId(array $requests = []): int
    {
        if (Auth::check() && (int) Auth::user()->branch_id > 0) {
            return (int) Auth::user()->branch_id;
        }

        if (isset($requests['branch_id']) && (int) $requests['branch_id'] > 0) {
            return (int) $requests['branch_id'];
        }

        return $this->currentBranchId();
    }

    private function guardBranchAccess(Inventory $inventory): void
    {
        if (!Auth::check()) {
            return;
        }

        if ((int) Auth::user()->branch_id > 0 && (int) Auth::user()->branch_id !== (int) $inventory->branch_id) {
            throw new Exception('Unauthorized action for this branch inventory.', 403);
        }
    }

    private function canUseOnlyStock(): bool
    {
        if (!Auth::check()) {
            return false;
        }

        return Auth::user()->can('inventory_use') && !Auth::user()->can('inventory_stock_update');
    }

    private function nullableValue(mixed $value): mixed
    {
        if (is_string($value) && trim($value) === '') {
            return null;
        }

        return $value;
    }
}
