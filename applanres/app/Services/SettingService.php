<?php

namespace App\Services;

use App\Models\Branch;
use Dipokhalder\Settings\Facades\Settings;

class SettingService
{
    public function list($branchId = null): array
    {
        $array = [];
        $array = array_merge($array, Settings::group('company')->all());
        $array = array_merge($array, Settings::group('site')->all());
        $array = array_merge($array, Settings::group('theme')->all());
        $array = array_merge($array, Settings::group('otp')->all());
        $array = array_merge($array, Settings::group('social_media')->all());
        $array = array_merge($array, Settings::group('notification')->all());
        $array = array_merge($array, Settings::group('order_setup')->all());

        $resolvedBranchId = (int) ($branchId ?: $array['site_default_branch']);
        if ($resolvedBranchId <= 0) {
            $resolvedBranchId = (int) $array['site_default_branch'];
        }
        $array['branch_theme_logo'] = null;
        if ($resolvedBranchId > 0) {
            $array['branch_theme_logo'] = Branch::find($resolvedBranchId)?->logo;
        }

        return $array;
    }
}
