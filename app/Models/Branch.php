<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Branch extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia;

    protected $table = "branches";
    protected $fillable = ['name', 'email', 'phone', 'latitude', 'longitude', 'city', 'state', 'zip_code', 'address', 'status', 'google_review_url', 'is_payment_enabled', 'is_auto_print_enabled'];
    protected $casts = [
        'id' => 'integer',
        'name' => 'string',
        'email' => 'string',
        'phone' => 'string',
        'latitude' => 'string',
        'longitude' => 'string',
        'city' => 'string',
        'state' => 'string',
        'zip_code' => 'string',
        'address' => 'string',
        'status' => 'integer',
        'google_review_url' => 'string',
        'is_payment_enabled' => 'integer',
        'is_auto_print_enabled' => 'integer',
    ];

    public function getLogoAttribute(): string
    {
        if (!empty($this->getFirstMediaUrl('branch-logo'))) {
            return asset($this->getFirstMediaUrl('branch-logo'));
        }

        return asset('images/theme/theme-logo.png');
    }

    public function getGoogleReviewUrlAttribute(): ?string
    {
        if (!empty($this->getFirstMediaUrl('branch-qr'))) {
            return asset($this->getFirstMediaUrl('branch-qr'));
        }

        $val = $this->attributes['google_review_url'] ?? null;
        if ($val && $val !== '#') {
            return $val;
        }
        return null;
    }

    public function users(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(User::class, 'branch_user', 'branch_id', 'user_id')->withTimestamps();
    }
}
