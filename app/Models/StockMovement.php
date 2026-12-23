<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToShop;

class StockMovement extends Model
{
    use BelongsToShop;

    /**
     * The table only tracks creation time (append-only ledger).
     */
    public $timestamps = false;

    public const TYPE_OPENING_STOCK = 'opening_stock';
    public const TYPE_PURCHASE_IN = 'purchase_in';
    public const TYPE_SALE_OUT = 'sale_out';
    public const TYPE_PURCHASE_RETURN_OUT = 'purchase_return_out';
    public const TYPE_SALES_RETURN_IN = 'sales_return_in';
    public const TYPE_ADJUSTMENT_IN = 'adjustment_in';
    public const TYPE_ADJUSTMENT_OUT = 'adjustment_out';

    public const TYPES = [
        self::TYPE_OPENING_STOCK,
        self::TYPE_PURCHASE_IN,
        self::TYPE_SALE_OUT,
        self::TYPE_PURCHASE_RETURN_OUT,
        self::TYPE_SALES_RETURN_IN,
        self::TYPE_ADJUSTMENT_IN,
        self::TYPE_ADJUSTMENT_OUT,
    ];

    protected $fillable = [
        'shop_id',
        'product_id',
        'movement_type',
        'qty_change',
        'unit_cost',
        'balance_after',
        'reference_type',
        'reference_id',
        'note',
        'user_id',
        'created_at',
    ];

    protected $casts = [
        'qty_change' => 'integer',
        'unit_cost' => 'decimal:2',
        'balance_after' => 'integer',
        'created_at' => 'datetime',
    ];

    protected static function booted()
    {
        static::creating(function ($movement) {
            if (empty($movement->created_at)) {
                $movement->created_at = now();
            }
        });
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Polymorphic reference to the document that caused this movement
     * (Invoice, Purchase, SalesReturn, StockAdjustment, etc.).
     */
    public function reference()
    {
        return $this->morphTo('reference', 'reference_type', 'reference_id');
    }
}
