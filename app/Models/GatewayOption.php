<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use App\Models\Scopes\BranchScope;
use App\Traits\MultiTenantModelTrait;

class GatewayOption extends Model
{
    use MultiTenantModelTrait;

    protected $table = "gateway_options";
    protected $fillable = ['branch_id', 'model_id', 'model_type', 'option', 'value', 'type', 'activities'];
    protected $casts = [
        'id'         => 'integer',
        'branch_id'  => 'integer',
        'model_id'   => 'integer',
        'model_type' => 'string',
        'option'     => 'string',
        'value'      => 'string',
        'type'       => 'integer',
        'activities' => 'string',
    ];

    protected static function boot()
    {
        parent::boot();
        static::addGlobalScope(new BranchScope());
    }

    public function model()
    {
        return $this->morphTo();
    }
}
