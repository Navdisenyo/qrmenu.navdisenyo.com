<?php

namespace App\Services;

use App\Models\Expense;
use App\Http\Requests\PaginateRequest;
use App\Traits\DefaultAccessModelTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Libraries\AppLibrary;
use App\Libraries\QueryExceptionLibrary;
use Exception;

class ExpenseService
{
    use DefaultAccessModelTrait;

    protected $expense;

    /**
     * List expenses based on branch and search filters.
     */
    public function list(PaginateRequest $request)
    {
        try {
            $requests = $request->all();
            $method = $requests['paginate'] ?? 'paginate';
            $limit = $requests['per_page'] ?? 15;
            $orderColumn = $requests['order_column'] ?? 'id';
            $orderType = $requests['order_by'] ?? 'desc';

            return Expense::with('branch')
                ->where(function ($query) use ($requests) {
                    $branchId = $this->resolveBranchId($requests);
                    $query->where('branch_id', $branchId);

                    if (!empty($requests['name'])) {
                        $query->where('name', 'like', '%' . $requests['name'] . '%');
                    }
                    if (!empty($requests['category'])) {
                        $query->where('category', 'like', '%' . $requests['category'] . '%');
                    }
                    if (!empty($requests['from_date']) && !empty($requests['to_date'])) {
                        $query->whereBetween('date', [$requests['from_date'], $requests['to_date']]);
                    }
                })
                ->orderBy($orderColumn, $orderType)
                ->$method($limit);
        } catch (Exception $exception) {
            Log::error($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * Store a new expense.
     */
    public function store(Request $request): Expense
    {
        try {
            $request->validate([
                'name'      => 'required|string|max:190',
                'category'  => 'required|string|max:100',
                'amount'    => 'required|numeric|min:0',
                'date'      => 'required|date',
                'notes'     => 'nullable|string',
                'branch_id' => 'nullable|integer',
            ]);

            DB::transaction(function () use ($request) {
                $this->expense = Expense::create([
                    'branch_id' => $this->resolveBranchId($request->all()),
                    'name'      => $request->name,
                    'category'  => $request->category,
                    'amount'    => $request->amount,
                    'date'      => $request->date,
                    'notes'     => $request->notes,
                ]);
            });

            return $this->expense->load('branch');
        } catch (Exception $exception) {
            Log::error($exception->getMessage());
            DB::rollBack();
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * Show expense details.
     */
    public function show(Expense $expense): Expense
    {
        try {
            $this->guardBranchAccess($expense);
            return $expense->load('branch');
        } catch (Exception $exception) {
            Log::error($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * Update an expense.
     */
    public function update(Request $request, Expense $expense): Expense
    {
        try {
            $this->guardBranchAccess($expense);

            $request->validate([
                'name'      => 'required|string|max:190',
                'category'  => 'required|string|max:100',
                'amount'    => 'required|numeric|min:0',
                'date'      => 'required|date',
                'notes'     => 'nullable|string',
                'branch_id' => 'nullable|integer',
            ]);

            DB::transaction(function () use ($request, $expense) {
                $expense->update([
                    'branch_id' => $this->resolveBranchId($request->all()),
                    'name'      => $request->name,
                    'category'  => $request->category,
                    'amount'    => $request->amount,
                    'date'      => $request->date,
                    'notes'     => $request->notes,
                ]);
            });

            return $expense->load('branch');
        } catch (Exception $exception) {
            Log::error($exception->getMessage());
            DB::rollBack();
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * Delete an expense.
     */
    public function destroy(Expense $expense): void
    {
        try {
            $this->guardBranchAccess($expense);
            DB::transaction(function () use ($expense) {
                $expense->delete();
            });
        } catch (Exception $exception) {
            Log::error($exception->getMessage());
            DB::rollBack();
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * Guard branch access: Branch managers can only access their branch's expenses.
     */
    private function guardBranchAccess(Expense $expense): void
    {
        if (Auth::check() && (int) Auth::user()->branch_id > 0) {
            if ((int) $expense->branch_id !== (int) Auth::user()->branch_id) {
                throw new Exception('Unauthorized access to branch data.', 403);
            }
        }
    }

    /**
     * Resolve branch ID helper.
     */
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
}
