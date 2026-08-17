<?php

namespace App\Http\Controllers\Admin;

use Exception;
use App\Models\TableSession;
use Illuminate\Http\Request;
use App\Http\Resources\TableSessionResource;
use App\Http\Requests\PaginateRequest;
use App\Http\Resources\TableSessionDetailsResource;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use App\Libraries\QueryExceptionLibrary;

class TableSessionController extends AdminController
{
    public function __construct()
    {
        parent::__construct();
    }

    public static function middleware(): array
    {
        return [
            new Middleware('permission:table-orders', only: ['index', 'show', 'changeStatus', 'destroy']),
        ];
    }

    public function index(PaginateRequest $request): \Illuminate\Http\Response|\Illuminate\Http\Resources\Json\AnonymousResourceCollection|\Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\Routing\ResponseFactory
    {
        try {
            $requests = $request->all();
            $method = $request->get('paginate', 0) == 1 ? 'paginate' : 'get';
            $methodValue = $request->get('paginate', 0) == 1 ? $request->get('per_page', 10) : '*';
            $orderColumn = $request->get('order_column') ?? 'id';
            $orderType = $request->get('order_by') ?? 'desc';

            $sessions = TableSession::with('diningTable', 'branch', 'orderItems')->where(function ($query) use ($requests) {
                if (isset($requests['from_date']) && isset($requests['to_date'])) {
                    $first_date = Date('Y-m-d', strtotime($requests['from_date']));
                    $last_date = Date('Y-m-d', strtotime($requests['to_date']));
                    $query->whereDate('created_at', '>=', $first_date)->whereDate(
                        'created_at',
                        '<=',
                        $last_date
                    );
                }
                foreach ($requests as $key => $request_val) {
                    if (in_array($key, ['session_code', 'status', 'branch_id', 'dining_table_id'])) {
                        if ($key === "status") {
                            $query->where($key, $request_val);
                        } else {
                            $query->where($key, 'like', '%' . $request_val . '%');
                        }
                    }
                }
            })->orderBy($orderColumn, $orderType)->$method(
                    $methodValue
                );

            return TableSessionResource::collection($sessions);
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            return response(['status' => false, 'message' => QueryExceptionLibrary::message($exception)], 422);
        }
    }

    public function show(TableSession $tableSession): \Illuminate\Http\Response|TableSessionDetailsResource|\Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\Routing\ResponseFactory
    {
        try {
            return new TableSessionDetailsResource($tableSession->load('diningTable', 'branch', 'orderItems.product'));
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            return response(['status' => false, 'message' => QueryExceptionLibrary::message($exception)], 422);
        }
    }

    public function changeStatus(TableSession $tableSession, Request $request): \Illuminate\Http\Response|TableSessionDetailsResource|\Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\Routing\ResponseFactory
    {
        try {
            $request->validate([
                'status' => 'required|string|in:open,paid,closed'
            ]);

            $tableSession->status = $request->status;
            if ($request->status === 'paid' && !$tableSession->paid_at) {
                $tableSession->paid_at = now();
            }
            $tableSession->save();

            return new TableSessionDetailsResource($tableSession->load('diningTable', 'branch', 'orderItems.product'));
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            return response(['status' => false, 'message' => QueryExceptionLibrary::message($exception)], 422);
        }
    }

    public function destroy(TableSession $tableSession): \Illuminate\Http\Response|\Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\Routing\ResponseFactory
    {
        try {
            $tableSession->orderItems()->delete();
            $tableSession->delete();
            return response(['status' => true, 'message' => 'Table Session Deleted Successfully']);
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            return response(['status' => false, 'message' => QueryExceptionLibrary::message($exception)], 422);
        }
    }
}
