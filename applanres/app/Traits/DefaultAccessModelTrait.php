<?php

namespace App\Traits;


use App\Models\DefaultAccess;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Dipokhalder\Settings\Facades\Settings;


trait DefaultAccessModelTrait
{
    public function branch()
    {
        if (!App::runningInConsole() && Auth::check()) {
            $user = Auth::user();
            $access = DefaultAccess::where(['user_id' => $user->id, 'name' => 'branch_id'])->first();
            if ($access) {
                if ($user->hasRole(\App\Enums\Role::ADMIN)) {
                    return $access->default_id;
                }
                $assignedIds = $user->assignedBranchIds();
                if (in_array((int)$access->default_id, $assignedIds)) {
                    return $access->default_id;
                }
            }

            if (!$user->hasRole(\App\Enums\Role::ADMIN)) {
                $assignedIds = $user->assignedBranchIds();
                if (count($assignedIds) > 0) {
                    return $assignedIds[0];
                }
            }

            if ($user->branch_id == 0) {
                return Settings::group('site')->get('site_default_branch');
            } else {
                return $user->branch_id;
            }
        } else {
            return Settings::group('site')->get('site_default_branch');
        }
    }

    public function setBranch($branchId)
    {
        if (!App::runningInConsole() && Auth::check()) {
            if ($branchId != '0' && ($branchId == '' || $branchId == null)) {
                $branchId = $this->branch();
            } elseif ($branchId == '0' && $branchId == Auth::user()->branch_id) {
                $branchId = 0;
            } else {
                $this->branch();
            }
        } elseif ($branchId != 0) {
            if (App::runningInConsole()) {
                $branchId = $branchId;
            } else {
                $branchId = Settings::group('site')->get('site_default_branch');
            }
        }
        return $branchId;
    }

    public function currentBranchId(): int
    {
        if (Auth::check() && (int) Auth::user()->branch_id > 0) {
            return (int) Auth::user()->branch_id;
        }

        return (int) $this->branch();
    }
}

