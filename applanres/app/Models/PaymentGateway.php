<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

use App\Models\Scopes\BranchScope;
use App\Traits\MultiTenantModelTrait;

class PaymentGateway extends Model implements HasMedia
{
    use InteractsWithMedia;
    use MultiTenantModelTrait;

    protected $table = "payment_gateways";
    protected $fillable = ['branch_id', 'name', 'slug', 'misc', 'status'];

    protected $casts = [
        'id'        => 'integer',
        'branch_id' => 'integer',
        'name'      => 'string',
        'slug'      => 'string',
        'misc'      => 'string',
        'status'    => 'integer',
    ];

    protected static function boot()
    {
        parent::boot();
        static::addGlobalScope(new BranchScope());
    }

    public function gatewayOptions()
    {
        return $this->morphMany(GatewayOption::class, 'model');
    }

    public function getImageAttribute(): string
    {
        if (!empty($this->getFirstMediaUrl('payment-gateway'))) {
            return asset($this->getFirstMediaUrl('payment-gateway'));
        }
        return asset('images/payment-gateway/paypal.png');
    }
}
