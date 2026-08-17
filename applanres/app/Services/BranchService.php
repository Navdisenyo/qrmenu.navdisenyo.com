<?php

namespace App\Services;


use App\Http\Requests\BranchRequest;
use App\Http\Requests\PaginateRequest;
use App\Models\Branch;
use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Dipokhalder\Settings\Facades\Settings;
use App\Libraries\QueryExceptionLibrary;

class BranchService
{
    protected array $branchFilter = [
        'name',
        'email',
        'phone',
        'latitude',
        'longitude',
        'city',
        'state',
        'zip_code',
        'address',
        'status'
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

            return Branch::with('media')->where(function ($query) use ($requests) {
                foreach ($requests as $key => $request) {
                    if (in_array($key, $this->branchFilter)) {
                        $query->where($key, 'like', '%' . $request . '%');
                    }
                }
            })->when(Auth::check() && !Auth::user()->hasRole(\App\Enums\Role::ADMIN), function ($query) {
                $query->whereIn('id', Auth::user()->assignedBranchIds());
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
    public function store(BranchRequest $request)
    {
        try {
            if (Auth::check() && Auth::user()->branch_id != 0) {
                throw new Exception('Branch managers are not allowed to create branches.', 403);
            }

            $validated = $request->validated();
            if ($request->hasFile('google_review_url')) {
                $validated['google_review_url'] = null;
            }

            $branch = Branch::create($validated);
            if ($request->logo) {
                $branch->clearMediaCollection('branch-logo');
                $branch->addMediaFromRequest('logo')->toMediaCollection('branch-logo');
            }
            if ($request->hasFile('google_review_url')) {
                $branch->clearMediaCollection('branch-qr');
                $branch->addMediaFromRequest('google_review_url')->toMediaCollection('branch-qr');
            } elseif ($request->has('google_review_url') && is_string($request->google_review_url)) {
                $branch->clearMediaCollection('branch-qr');
            }

            // Clone global payment gateways to the new branch
            $globalGateways = \App\Models\PaymentGateway::withoutGlobalScopes()->where('branch_id', 0)->get();
            foreach ($globalGateways as $globalGateway) {
                $newGateway = $globalGateway->replicate(['id']);
                $newGateway->branch_id = $branch->id;
                $newGateway->save();

                $options = \App\Models\GatewayOption::withoutGlobalScopes()->where('model_id', $globalGateway->id)->where('model_type', 'App\Models\PaymentGateway')->get();
                foreach ($options as $option) {
                    $newOption = $option->replicate(['id']);
                    $newOption->branch_id = $branch->id;
                    $newOption->model_id = $newGateway->id;
                    $newOption->save();
                }
            }

            return $branch;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function update(BranchRequest $request, Branch $branch)
    {
        try {
            if (Auth::check() && !Auth::user()->hasRole(\App\Enums\Role::ADMIN) && !in_array((int) $branch->id, Auth::user()->assignedBranchIds())) {
                throw new Exception('Branch managers are not allowed to edit other branches.', 403);
            }

            $validated = $request->validated();
            if ($request->hasFile('google_review_url')) {
                $validated['google_review_url'] = null;
            }

            tap($branch)->update($validated);
            if ($request->logo) {
                $branch->clearMediaCollection('branch-logo');
                $branch->addMediaFromRequest('logo')->toMediaCollection('branch-logo');
            }
            if ($request->hasFile('google_review_url')) {
                $branch->clearMediaCollection('branch-qr');
                $branch->addMediaFromRequest('google_review_url')->toMediaCollection('branch-qr');
            } elseif ($request->has('google_review_url') && is_string($request->google_review_url)) {
                $branch->clearMediaCollection('branch-qr');
            }

            return $branch;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function destroy(Branch $branch): void
    {
        try {
            if (Auth::check() && !Auth::user()->hasRole(\App\Enums\Role::ADMIN)) {
                throw new Exception('Branch managers are not allowed to delete branches.', 403);
            }

            if (Settings::group('site')->get("site_default_branch") != $branch->id) {
                $branch->delete();
            } else {
                throw new Exception("Default branch not deletable", 422);
            }
        } catch (Exception $exception) {
            // Log::info($exception->getMessage());
            // throw new Exception(QueryExceptionLibrary::message($exception), 422);
            Log::info(QueryExceptionLibrary::message($exception));
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function show(Branch $branch): Branch
    {
        try {
            if (Auth::check() && !Auth::user()->hasRole(\App\Enums\Role::ADMIN) && !in_array((int) $branch->id, Auth::user()->assignedBranchIds())) {
                throw new Exception('Branch managers are not allowed to access other branches.', 403);
            }

            return $branch->loadMissing('media');
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }
}
