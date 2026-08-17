<?php

namespace App\Services;


use Exception;
use Illuminate\Support\Str;
use App\Traits\DefaultAccessModelTrait;
use App\Models\ItemCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use App\Http\Requests\PaginateRequest;
use App\Libraries\QueryExceptionLibrary;
use App\Http\Requests\ItemCategoryRequest;

class ItemCategoryService
{
    use DefaultAccessModelTrait;

    protected $itemCateFilter = [
        'name',
        'slug',
        'description',
        'status'
    ];

    protected $exceptFilter = [
        'excepts'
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
            $branchId    = $this->resolveBranchId($request);

            return ItemCategory::with('media', 'branch')->where('branch_id', $branchId)->where(function ($query) use ($requests) {
                foreach ($requests as $key => $request) {
                    if (in_array($key, $this->itemCateFilter)) {
                        if ($key == "status") {
                            $query->where($key, $request);
                        } else {
                            $query->where($key, 'like', '%' . $request . '%');
                        }
                    }

                    if (in_array($key, $this->exceptFilter)) {
                        $explodes = explode('|', $request);
                        if (is_array($explodes)) {
                            foreach ($explodes as $explode) {
                                $query->where('id', '!=', $explode);
                            }
                        }
                    }
                }
            })->orderBy($orderColumn, $orderType)->$method(
                $methodValue
            );
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function store(ItemCategoryRequest $request)
    {
        try {
            $itemCategory = ItemCategory::create($request->validated() + [
                'branch_id' => $this->currentBranchId(),
                'slug'      => Str::slug($request->name)
            ]);
            if ($request->image) {
                $itemCategory->addMediaFromRequest('image')->toMediaCollection('item-category');
            }
            return $itemCategory;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function update(ItemCategoryRequest $request, ItemCategory $itemCategory): ItemCategory
    {
        try {
            $this->guardBranchAccess($itemCategory);
            $itemCategory->update($request->validated() + ['slug' => Str::slug($request->name)]);
            if ($request->image) {
                $itemCategory->clearMediaCollection('item-category');
                $itemCategory->addMediaFromRequest('image')->toMediaCollection('item-category');
            }
            return $itemCategory;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function destroy(ItemCategory $itemCategory)
    {
        try {
            $this->guardBranchAccess($itemCategory);
            $checkItem = $itemCategory->items->whereNull('deleted_at');
            if (!blank($checkItem)) {
                $itemCategory->delete();
            } else {
                DB::statement('SET FOREIGN_KEY_CHECKS=0');
                $itemCategory->delete();
                DB::statement('SET FOREIGN_KEY_CHECKS=1');
            }
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function show(ItemCategory $itemCategory)
    {
        try {
            $this->guardBranchAccess($itemCategory);
            return $itemCategory->load('items');
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function sortCategory(Request $request)
    {
        try {
            DB::transaction(function () use ($request) {
                $branchId = $this->currentBranchId();
                foreach ($request->category_id as $index => $id) {
                    ItemCategory::where(['id' => $id, 'branch_id' => $branchId])->update(['sort' => $index + 1]);
                }
            });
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

    private function resolveBranchId(Request $request): int
    {
        $requestedBranchId = (int) $request->get('branch_id', 0);

        // Frontend/table menu requests must honor explicit branch_id even if user is logged in.
        if ($this->isFrontendOrTableRequest($request) && $requestedBranchId > 0) {
            return $requestedBranchId;
        }

        if (Auth::check()) {
            $userBranchId = (int) Auth::user()->branch_id;
            if ($userBranchId > 0) {
                return $userBranchId;
            }

            if ($requestedBranchId > 0) {
                return $requestedBranchId;
            }

            return $this->currentBranchId();
        }

        if ($requestedBranchId > 0) {
            return $requestedBranchId;
        }

        return $this->currentBranchId();
    }

    private function guardBranchAccess(ItemCategory $itemCategory): void
    {
        if ($this->isFrontendOrTableRequest(request())) {
            return;
        }

        if (!Auth::check()) {
            return;
        }

        if ((int) $itemCategory->branch_id !== $this->currentBranchId()) {
            throw new Exception('Unauthorized action for this branch category.', 403);
        }
    }

    private function isFrontendOrTableRequest(Request $request): bool
    {
        return $request->is('api/frontend/*') || $request->is('api/table/*');
    }
}
