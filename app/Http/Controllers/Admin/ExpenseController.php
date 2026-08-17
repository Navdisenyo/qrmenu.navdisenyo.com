<?php

namespace App\Http\Controllers\Admin;

use Exception;
use App\Models\Expense;
use App\Services\ExpenseService;
use App\Http\Requests\PaginateRequest;
use App\Http\Resources\ExpenseResource;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class ExpenseController extends AdminController implements HasMiddleware
{
    protected ExpenseService $expenseService;

    public function __construct(ExpenseService $expenseService)
    {
        parent::__construct();
        $this->expenseService = $expenseService;
    }

    public static function middleware(): array
    {
        return [
            new Middleware('permission:inventory', only: ['index', 'show', 'store', 'update', 'destroy']), // Reuse inventory permission or allow access
        ];
    }

    public function index(PaginateRequest $request)
    {
        try {
            return ExpenseResource::collection($this->expenseService->list($request));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function show(Expense $expense)
    {
        try {
            return new ExpenseResource($this->expenseService->show($expense));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function store(Request $request)
    {
        try {
            return new ExpenseResource($this->expenseService->store($request));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function update(Request $request, Expense $expense)
    {
        try {
            return new ExpenseResource($this->expenseService->update($request, $expense));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function destroy(Expense $expense)
    {
        try {
            $this->expenseService->destroy($expense);
            return response('', 202);
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }
}
