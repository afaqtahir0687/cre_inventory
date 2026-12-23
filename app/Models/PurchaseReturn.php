<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\BelongsToShop;

class PurchaseReturn extends Model
{
    use SoftDeletes, BelongsToShop;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'shop_id', 'return_number', 'purchase_id', 'supplier_id', 'return_date',
        'status', 'grand_total', 'refund_amount', 'refund_status', 'refund_method',
        'reason', 'notes', 'created_by',
    ];

    protected $casts = [
        'return_date' => 'date',
        'grand_total' => 'decimal:2',
        'refund_amount' => 'decimal:2',
    ];

    public function purchase() { return $this->belongsTo(Purchase::class); }
    public function supplier() { return $this->belongsTo(Supplier::class); }
    public function items() { return $this->hasMany(PurchaseReturnItem::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }

    public function isActive(): bool { return $this->status === self::STATUS_ACTIVE; }
    public function isCancelled(): bool { return $this->status === self::STATUS_CANCELLED; }
}
