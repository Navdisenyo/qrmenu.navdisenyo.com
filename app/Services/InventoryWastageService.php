<?php

namespace App\Services;

use Exception;
use App\Models\Inventory;
use App\Models\InventoryWastage;
use App\Models\InventoryTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use App\Traits\DefaultAccessModelTrait;
use App\Http\Requests\PaginateRequest;
use App\Libraries\QueryExceptionLibrary;
use App\Http\Requests\InventoryWastageRequest;
use App\Mail\SendMail;
use Illuminate\Support\Facades\Mail;
use App\Models\User;

class InventoryWastageService
{
    use DefaultAccessModelTrait;

    protected array $wastageFilter = [
        'inventory_id',
        'reason',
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

            $query = InventoryWastage::with(['inventory', 'createdBy'])->where('branch_id', $branchId);

            if (!empty($requests['from_date']) && !empty($requests['to_date'])) {
                $query->whereBetween('created_at', [
                    $requests['from_date'] . ' 00:00:00',
                    $requests['to_date'] . ' 23:59:59'
                ]);
            }

            foreach ($requests as $key => $req) {
                if (in_array($key, $this->wastageFilter)) {
                    if ($req === null || $req === '') {
                        continue;
                    }
                    $query->where($key, $req);
                }
            }

            return $query->orderBy($orderColumn, $orderType)->$method($methodValue);
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function store(InventoryWastageRequest $request): InventoryWastage
    {
        try {
            $inventory = Inventory::findOrFail($request->inventory_id);
            $this->guardBranchAccess($inventory);

            $wastage = DB::transaction(function () use ($request, $inventory) {
                $previousStock = (float) $inventory->stock_quantity;
                $quantity = (float) $request->quantity;

                $currentStock = $previousStock - $quantity;

                if ($currentStock < 0) {
                    throw new Exception('Insufficient stock quantity for wastage.', 422);
                }

                $inventory->update(['stock_quantity' => $currentStock]);

                // Track cost dynamically based on current base cost of inventory.
                $cost_amount = (float) $inventory->cost_price * $quantity;

                $wastageRecord = InventoryWastage::create([
                    'branch_id'      => $inventory->branch_id,
                    'inventory_id'   => $inventory->id,
                    'quantity'       => $quantity,
                    'unit'           => $inventory->unit,
                    'reason'         => $request->reason,
                    'note'           => $request->note,
                    'cost_amount'    => $cost_amount,
                    'created_by'     => Auth::id(),
                ]);

                InventoryTransaction::create([
                    'inventory_id'   => $inventory->id,
                    'branch_id'      => $inventory->branch_id,
                    'user_id'        => Auth::id(),
                    'movement_type'  => 'out',
                    'quantity'       => $quantity,
                    'previous_stock' => $previousStock,
                    'current_stock'  => $currentStock,
                    'note'           => 'Wastage: ' . $request->reason . ($request->note ? (' - ' . $request->note) : ''),
                ]);

                // Check alert threshold. Assuming 10% total stock wastage
                // Total stock right now = $currentStock. Added waste = $quantity. Original stock = $previousStock
                if ($previousStock > 0 && ($quantity / $previousStock) >= 0.10) {
                     $this->sendWastageAlert($inventory, $quantity, $request->reason);
                }

                return $wastageRecord;
            });

            return $wastage->load(['inventory', 'createdBy']);
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            if ($exception->getCode() == 422) {
                throw new Exception($exception->getMessage(), 422);
            }
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    private function sendWastageAlert(Inventory $inventory, float $quantity, string $reason)
    {
        // Find branch manager of this branch
        $managers = User::where('branch_id', $inventory->branch_id)
            ->whereHas('roles', function($q){
                $q->where('name', 'Branch Manager');
            })->get();

        if ($managers->isEmpty()) {
            $managers = User::role('Admin')->get();
        }

        foreach ($managers as $manager) {
            if ($manager->email) {
                try {
                    // Assuming a basic mail template setup or we can just send raw text.
                    // Mail feature may fail if not configured, so wrap in try catch
                    Mail::raw("Alert: High Wastage Logged! \nItem: {$inventory->name} \nQuantity: {$quantity} \nReason: {$reason}", function($msg) use ($manager) {
                        $msg->to($manager->email)->subject('High Wastage Alert');
                    });
                } catch (\Exception $e) {
                    Log::info('Mail failed to send: ' . $e->getMessage());
                }
            }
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
}
