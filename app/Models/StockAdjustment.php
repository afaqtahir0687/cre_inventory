<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\BelongsToShop;

class StockAdjustment extends Model
{
    use SoftDeletes, BelongsToShop;

    public const REASONS = [
        'damaged' => 'Damaged',
        'expired' => 'Expired',
        'lost' => 'Lost',
        'found' => 'Found',
        'counting_correction' => 'Counting Correction',
        'opening_correction' => 'Opening Correction',
        'other' => 'Other',
    ];

    protected $fillable = [
        'shop_id', 'product_id', 'adjustment_date', 'direction',
        'quantity', 'reason', 'notes', 'stock_before', 'stock_after', 'created_by',
    ];

    protected $casts = [
        'adjustment_date' => 'date',
        'quantity' => 'decimal:2',
        'stock_before' => 'integer',
        'stock_after' => 'integer',
    ];

    public function product() { return $this->belongsTo(Product::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
}
