<?php

namespace App\Http\Controllers\Admin;

use Exception;
use App\Services\InventoryWastageService;
use App\Http\Requests\PaginateRequest;
use App\Http\Requests\InventoryWastageRequest;
use App\Http\Resources\InventoryWastageResource;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class InventoryWastageController extends AdminController implements HasMiddleware
{
    public InventoryWastageService $wastageService;

    public function __construct(InventoryWastageService $wastageService)
    {
        parent::__construct();
        $this->wastageService = $wastageService;
    }

    public static function middleware(): array
    {
        // Viewers need inventory_show or we can add inventory_wastage_report
        return [
            new Middleware('permission:inventory_wastage|inventory_stock_update', only: ['store']),
        ];
    }

    public function index(
        PaginateRequest $request
    ): \Illuminate\Http\Response | \Illuminate\Http\Resources\Json\AnonymousResourceCollection | \Illuminate\Contracts\Foundation\Application | \Illuminate\Contracts\Routing\ResponseFactory {
        try {
            return InventoryWastageResource::collection($this->wastageService->list($request));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function store(
        InventoryWastageRequest $request
    ): \Illuminate\Http\Response | InventoryWastageResource | \Illuminate\Contracts\Foundation\Application | \Illuminate\Contracts\Routing\ResponseFactory {
        try {
            return new InventoryWastageResource($this->wastageService->store($request));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }
}
