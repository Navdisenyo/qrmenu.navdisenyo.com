<?php

namespace App\Http\Controllers\Admin;

use Exception;
use App\Models\Inventory;
use App\Services\InventoryService;
use App\Http\Requests\PaginateRequest;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use App\Http\Requests\InventoryRequest;
use App\Http\Resources\InventoryResource;
use App\Http\Requests\InventoryStockUpdateRequest;

class InventoryController extends AdminController implements HasMiddleware
{
    public InventoryService $inventoryService;

    public function __construct(InventoryService $inventoryService)
    {
        parent::__construct();
        $this->inventoryService = $inventoryService;
    }

    public static function middleware(): array
    {
        return [
            new Middleware('permission:inventory', only: ['index']),
            new Middleware('permission:inventory_show', only: ['show']),
            new Middleware('permission:inventory_create', only: ['store']),
            new Middleware('permission:inventory_edit', only: ['update']),
            new Middleware('permission:inventory_delete', only: ['destroy']),
            new Middleware('permission:inventory_stock_update|inventory_use', only: ['stockUpdate']),
        ];
    }

    public function index(
        PaginateRequest $request
    ): \Illuminate\Http\Response | \Illuminate\Http\Resources\Json\AnonymousResourceCollection | \Illuminate\Contracts\Foundation\Application | \Illuminate\Contracts\Routing\ResponseFactory {
        try {
            return InventoryResource::collection($this->inventoryService->list($request));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function show(
        Inventory $inventory
    ): \Illuminate\Http\Response | InventoryResource | \Illuminate\Contracts\Foundation\Application | \Illuminate\Contracts\Routing\ResponseFactory {
        try {
            return new InventoryResource($this->inventoryService->show($inventory));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function store(
        InventoryRequest $request
    ): \Illuminate\Http\Response | InventoryResource | \Illuminate\Contracts\Foundation\Application | \Illuminate\Contracts\Routing\ResponseFactory {
        try {
            return new InventoryResource($this->inventoryService->store($request));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function update(
        InventoryRequest $request,
        Inventory $inventory
    ): \Illuminate\Http\Response | InventoryResource | \Illuminate\Contracts\Foundation\Application | \Illuminate\Contracts\Routing\ResponseFactory {
        try {
            return new InventoryResource($this->inventoryService->update($request, $inventory));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function destroy(
        Inventory $inventory
    ): \Illuminate\Http\Response | \Illuminate\Contracts\Foundation\Application | \Illuminate\Contracts\Routing\ResponseFactory {
        try {
            $this->inventoryService->destroy($inventory);
            return response('', 202);
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function stockUpdate(
        InventoryStockUpdateRequest $request,
        Inventory $inventory
    ): \Illuminate\Http\Response | InventoryResource | \Illuminate\Contracts\Foundation\Application | \Illuminate\Contracts\Routing\ResponseFactory {
        try {
            return new InventoryResource($this->inventoryService->stockUpdate($request, $inventory));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }
}
