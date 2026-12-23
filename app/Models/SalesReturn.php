<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\BelongsToShop;

class SalesReturn extends Model
{
    use SoftDeletes, BelongsToShop;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'shop_id', 'return_number', 'invoice_id', 'customer_id', 'return_date',
        'status', 'grand_total', 'refund_amount', 'refund_status', 'refund_method',
        'reason', 'notes', 'created_by',
    ];

    protected $casts = [
        'return_date' => 'date',
        'grand_total' => 'decimal:2',
        'refund_amount' => 'decimal:2',
    ];

    public function invoice() { return $this->belongsTo(Invoice::class); }
    public function customer() { return $this->belongsTo(Customer::class); }
    public function items() { return $this->hasMany(SalesReturnItem::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }

    public function isActive(): bool { return $this->status === self::STATUS_ACTIVE; }
    public function isCancelled(): bool { return $this->status === self::STATUS_CANCELLED; }
}
