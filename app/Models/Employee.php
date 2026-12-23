<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToShop;

class Employee extends Model
{
    use BelongsToShop;

    protected $fillable = [
        'shop_id',
        'name',
        'designation',
        'phone',
        'user_id',
        'salary_type',
        'monthly_salary',
        'hourly_rate',
        'commission_rate',
        'joining_date',
        'salary_status',
    ];

    protected $casts = [
        'joining_date' => 'date',
        'monthly_salary' => 'decimal:2',
        'hourly_rate' => 'decimal:2',
        'commission_rate' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    protected static function booted()
    {
        static::saved(function ($emp) {
            if (!empty($emp->name)) {
                \App\Services\TranslationService::warmCache($emp->name);
            }
            if (!empty($emp->designation)) {
                \App\Services\TranslationService::warmCache($emp->designation);
            }
        });
    }
}
