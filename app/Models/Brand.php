<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\BelongsToShop;
use Illuminate\Support\Str;

class Brand extends Model
{
    use SoftDeletes, BelongsToShop;

    protected $fillable = [
        'shop_id',
        'name',
        'slug',
        'logo',
        'description',
        'status',
    ];

    protected $casts = [
        'status' => 'boolean',
    ];

    protected static function boot()
    {
        parent::boot();

        static::saving(function ($brand) {
            if (empty($brand->slug) && !empty($brand->name)) {
                $brand->slug = Str::slug($brand->name);
            }
        });

        static::saved(function ($brand) {
            if (!empty($brand->name)) {
                \App\Services\TranslationService::warmCache($brand->name);
            }
            if (!empty($brand->description)) {
                \App\Services\TranslationService::warmCache($brand->description);
            }
        });
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function getLocalizedNameAttribute(): string
    {
        return tdb($this->name);
    }
}
