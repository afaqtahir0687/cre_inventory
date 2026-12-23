<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\BelongsToShop;

class SupplierPayment extends Model
{
    use SoftDeletes, BelongsToShop;

    public const METHODS = ['cash', 'bank', 'card', 'cheque', 'other'];

    protected $fillable = [
        'shop_id',
        'supplier_id',
        'purchase_id',
        'payment_date',
        'amount',
        'payment_method',
        'reference_no',
        'note',
        'created_by',
    ];

    protected $casts = [
        'payment_date' => 'date',
        'amount' => 'decimal:2',
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function purchase()
    {
        return $this->belongsTo(Purchase::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
