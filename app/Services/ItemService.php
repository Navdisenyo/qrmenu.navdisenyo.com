<?php

namespace App\Services;


use Exception;
use App\Enums\Ask;
use App\Models\Item;
use App\Enums\Status;
use Illuminate\Support\Str;
use App\Traits\DefaultAccessModelTrait;
use App\Models\ItemVariation;
use App\Http\Requests\ItemRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use App\Http\Requests\PaginateRequest;
use App\Libraries\QueryExceptionLibrary;
use App\Http\Requests\ChangeImageRequest;

class ItemService
{
    use DefaultAccessModelTrait;

    public $item;
    protected $itemFilter = [
        'name',
        'slug',
        'item_category_id',
        'price',
        'is_featured',
        'item_type',
        'tax_id',
        'status',
        'order',
        'description',
        'except'
    ];

    /**
     * @throws Exception
     */
    public function list(PaginateRequest $request)
    {
        try {
            $requests = $request->all();
            $method = $request->get('paginate', 0) == 1 ? 'paginate' : 'get';
            $methodValue = $request->get('paginate', 0) == 1 ? $request->get('per_page', 10) : '*';
            $orderColumn = $request->get('order_column') ?? 'id';
            $orderType = $request->get('order_type') ?? 'desc';
            $branchId = $this->resolveBranchId($requests);

            $queryBuilder = Item::with('media', 'category', 'tax');
            $this->applyBranchScope($queryBuilder, $branchId);

            return $queryBuilder->where(function ($query) use ($requests) {
                foreach ($requests as $key => $request) {
                    if (in_array($key, $this->itemFilter)) {
                        if ($key == "except") {
                            $explodes = explode('|', $request);
                            if (count($explodes)) {
                                foreach ($explodes as $explode) {
                                    $query->where('id', '!=', $explode);
                                }
                            }
                        } else {
                            if ($key == "item_category_id") {
                                $query->where($key, $request);
                            } else {
                                $query->where($key, 'like', '%' . $request . '%');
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

    public function simpleList(PaginateRequest $request)
    {
        try {
            $requests = $request->all();
            $method = $request->get('paginate', 0) == 1 ? 'paginate' : 'get';
            $methodValue = $request->get('paginate', 0) == 1 ? $request->get('per_page', 10) : '*';
            $orderColumn = $request->get('order_column') ?? 'id';
            $orderType = $request->get('order_type') ?? 'desc';
            $branchId = $this->resolveBranchId($requests);

            $queryBuilder = Item::with('media', 'category', 'offer', 'tax');
            $this->applyBranchScope($queryBuilder, $branchId);

            $searchTerm = isset($requests['name']) ? trim($requests['name']) : '';

            $queryBuilder->where(function ($query) use ($requests) {
                foreach ($requests as $key => $request) {
                    if (in_array($key, $this->itemFilter)) {
                        if ($key == "except") {
                            $explodes = explode('|', $request);
                            if (count($explodes)) {
                                foreach ($explodes as $explode) {
                                    $query->where('id', '!=', $explode);
                                }
                            }
                        } else {
                            if ($key == "item_category_id") {
                                $query->where($key, $request);
                            } elseif ($key != "name") {
                                $query->where($key, 'like', '%' . $request . '%');
                            }
                        }
                    }
                }
            });

            if (empty($searchTerm)) {
                return $queryBuilder->orderBy($orderColumn, $orderType)->$method($methodValue);
            }

            // Fetch and process items with case-insensitive and metaphone-based fuzzy match
            $items = $queryBuilder->get();
            $searchTermLower = mb_strtolower($searchTerm);
            $searchMetaphone = metaphone($searchTermLower);

            $filteredItems = [];
            foreach ($items as $item) {
                $itemNameLower = mb_strtolower($item->name);
                $score = 0;

                if ($itemNameLower === $searchTermLower) {
                    $score = 100; // Exact match
                } elseif (str_starts_with($itemNameLower, $searchTermLower)) {
                    $score = 90; // Starts with
                } elseif (str_contains($itemNameLower, $searchTermLower)) {
                    $score = 80; // Substring contains
                } else {
                    // Split search term into words to match parts
                    $words = explode(' ', $itemNameLower);
                    $wordMatch = false;
                    foreach ($words as $word) {
                        if (str_starts_with($word, $searchTermLower)) {
                            $score = 75;
                            $wordMatch = true;
                            break;
                        } elseif (str_contains($word, $searchTermLower)) {
                            $score = 70;
                            $wordMatch = true;
                            break;
                        }
                    }

                    // Check Metaphone phonetic matching for fuzzy support (e.g. "cok" -> "Coca Cola")
                    if (!$wordMatch && !empty($searchMetaphone)) {
                        $itemMetaphone = metaphone($item->name);
                        if (str_contains($itemMetaphone, $searchMetaphone)) {
                            $score = 50; // Phonetic fuzzy match
                        }
                    }
                }

                if ($score > 0) {
                    $item->search_score = $score;
                    $filteredItems[] = $item;
                }
            }

            // Sort by search_score descending, then by name alphabetically
            usort($filteredItems, function ($a, $b) {
                if ($a->search_score === $b->search_score) {
                    return strcmp($a->name, $b->name);
                }
                return $b->search_score <=> $a->search_score;
            });

            $filteredCollection = collect($filteredItems);

            if ($method === 'paginate') {
                $currentPage = \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPage();
                $perPage = (int)$methodValue;
                $currentItems = $filteredCollection->slice(($currentPage - 1) * $perPage, $perPage)->values();
                return new \Illuminate\Pagination\LengthAwarePaginator(
                    $currentItems,
                    $filteredCollection->count(),
                    $perPage,
                    $currentPage,
                    ['path' => \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPath()]
                );
            }

            return $filteredCollection;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function store(ItemRequest $request)
    {
        try {
            DB::transaction(function () use ($request) {
                $branchId = (int) $this->branch();
                $this->item = Item::create($request->validated() + ['slug' => Str::slug($request->name), 'branch_id' => $branchId]);
                if ($request->image) {
                    $this->item->addMedia($request->image)->toMediaCollection('item');
                }
                if ($request->variations) {
                    $this->item->variations()->createMany(json_decode($request->variations, true));
                }
            });
            return $this->item;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            DB::rollBack();
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function update(ItemRequest $request, Item $item): Item
    {
        try {
            DB::transaction(function () use ($request, $item) {
                $item->update($request->validated() + ['slug' => Str::slug($request->name)]);
                if ($request->image) {
                    $item->addMedia($request->image)->toMediaCollection('item');
                }
                if ($request->variations) {
                    $variationIdsArray = [];
                    $variationDeleteArray = [];
                    $oldVariations = $item->variations->pluck('id')->toArray();
                    foreach (json_decode($request->variations, true) as $variation) {
                        if (isset($variation['id'])) {
                            $variationIdsArray[] = $variation['id'];
                            ItemVariation::where('id', $variation['id'])->update([
                                'name' => $variation['name'],
                                'price' => $variation['price'],
                            ]);
                        } else {
                            $item->variations()->create($variation);
                        }
                    }

                    if ($variationIdsArray) {
                        foreach ($oldVariations as $oldVariation) {
                            if (!in_array($oldVariation, $variationIdsArray)) {
                                $variationDeleteArray[] = $oldVariation;
                            }
                        }
                    }

                    if ($variationDeleteArray) {
                        ItemVariation::whereIn('id', $variationDeleteArray)->delete();
                    }
                }
            });
            return Item::find($item->id);
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            DB::rollBack();
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function destroy(Item $item)
    {
        try {
            DB::transaction(function () use ($item) {
                $item->variations()->delete();
                $item->extras()->delete();
                $item->addons()->delete();
                $item->delete();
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
    public function show(Item $item): Item
    {
        try {
            return $item->load('media', 'category', 'tax', 'offer', 'addons', 'variations', 'extras');
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function changeImage(ChangeImageRequest $request, Item $item): Item
    {
        try {
            if ($request->image) {
                $item->clearMediaCollection('item');
                $item->addMedia($request->image)->toMediaCollection('item');
            }
            return $item;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    public function featuredItems()
    {
        try {
            $branchId = $this->resolveBranchId();
            $queryBuilder = Item::with('media', 'category', 'offer')->where(['is_featured' => Ask::YES, 'status' => Status::ACTIVE]);
            $this->applyBranchScope($queryBuilder, $branchId);

            return $queryBuilder->inRandomOrder()->limit(8)->get();
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    public function mostPopularItems()
    {
        try {
            $branchId = $this->resolveBranchId();
            $queryBuilder = Item::with('media', 'category', 'offer')->withCount('orders')->where(['status' => Status::ACTIVE]);
            $this->applyBranchScope($queryBuilder, $branchId);

            return $queryBuilder->orderBy('orders_count', 'desc')->limit(6)->get();
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    public function itemReport(PaginateRequest $request)
    {
        try {
            $requests = $request->all();
            $method = $request->get('paginate', 0) == 1 ? 'paginate' : 'get';
            $methodValue = $request->get('paginate', 0) == 1 ? $request->get('per_page', 10) : '*';
            $branchId = $this->resolveBranchId($requests);

            $queryBuilder = Item::with(['category', 'tax']);

            $orderFilter = function ($q) use ($requests) {
                if (isset($requests['from_date']) && isset($requests['to_date'])) {
                    $first_date = date('Y-m-d', strtotime($requests['from_date']));
                    $last_date = date('Y-m-d', strtotime($requests['to_date']));
                    $q->whereDate('created_at', '>=', $first_date)
                      ->whereDate('created_at', '<=', $last_date);
                }
            };

            $queryBuilder->withSum(['orders as total_quantity' => $orderFilter], 'quantity')
                         ->withSum(['orders as total_discount' => $orderFilter], 'discount')
                         ->withSum(['orders as total_tax_amount' => $orderFilter], 'tax_amount')
                         ->withSum(['orders as total_price' => $orderFilter], 'total_price');

            $this->applyBranchScope($queryBuilder, $branchId);

            return $queryBuilder->where(function ($query) use ($requests) {

                foreach ($requests as $key => $request) {
                    if (in_array($key, $this->itemFilter)) {
                        if ($key == "except") {
                            $explodes = explode('|', $request);
                            if (count($explodes)) {
                                foreach ($explodes as $explode) {
                                    $query->where('id', '!=', $explode);
                                }
                            }
                        } else {
                            $query->where($key, 'like', '%' . $request . '%');
                        }
                    }
                }
            })->orderBy('total_quantity', 'desc')->$method(
                    $methodValue
                );
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    public function itemDetails(Item $item)
    {
        return $item->load('media', 'category', 'tax', 'offer', 'addons', 'variations', 'extras');
    }

    private function resolveBranchId(array $requests = []): ?int
    {
        $requestedBranchId = isset($requests['branch_id']) ? (int) $requests['branch_id'] : 0;

        // Frontend/table menu requests must honor explicit branch_id even if user is logged in.
        if ($this->isFrontendOrTableRequest() && $requestedBranchId > 0) {
            return $requestedBranchId;
        }

        if (Auth::check()) {
            return (int) $this->branch();
        }

        if ($requestedBranchId > 0) {
            return $requestedBranchId;
        }

        $defaultBranchId = (int) $this->branch();
        return $defaultBranchId > 0 ? $defaultBranchId : null;
    }

    private function isFrontendOrTableRequest(): bool
    {
        $request = request();

        return $request->is('api/frontend/*') || $request->is('api/table/*');
    }

    private function applyBranchScope($queryBuilder, ?int $branchId): void
    {
        if ($branchId && $branchId > 0) {
            $queryBuilder->where('items.branch_id', $branchId);
        }
    }
}
