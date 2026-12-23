<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\BelongsToShop;

class Supplier extends Model
{
    use SoftDeletes, BelongsToShop;

    protected $fillable = [
        'shop_id',
        'name',
        'company_name',
        'phone',
        'whatsapp',
        'email',
        'address',
        'city',
        'country',
        'tax_id',
        'opening_balance',
        'notes',
        'is_active',
    ];

    protected $casts = [
        'opening_balance' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function purchases()
    {
        return $this->hasMany(Purchase::class);
    }

    public function payments()
    {
        return $this->hasMany(SupplierPayment::class);
    }

    public function purchaseReturns()
    {
        return $this->hasMany(PurchaseReturn::class);
    }

    /**
     * Current payable balance = opening balance + non-cancelled purchase
     * totals − recorded supplier payments.
     */
    public function getPayableBalanceAttribute(): float
    {
        $purchases = $this->relationLoaded('purchases')
            ? (float) $this->purchases->where('status', '!=', Purchase::STATUS_CANCELLED)->sum('grand_total')
            : (float) $this->purchases()->where('status', '!=', Purchase::STATUS_CANCELLED)->sum('grand_total');

        $paid = $this->relationLoaded('payments')
            ? (float) $this->payments->sum('amount')
            : (float) $this->payments()->sum('amount');

        // Active purchase returns reduce the amount owed to the supplier.
        $returned = $this->relationLoaded('purchaseReturns')
            ? (float) $this->purchaseReturns->where('status', PurchaseReturn::STATUS_ACTIVE)->sum('grand_total')
            : (float) $this->purchaseReturns()->where('status', PurchaseReturn::STATUS_ACTIVE)->sum('grand_total');

        return (float) ($this->opening_balance ?? 0) + $purchases - $returned - $paid;
    }

    public function getLocalizedNameAttribute(): string
    {
        return tdb($this->name);
    }
}
