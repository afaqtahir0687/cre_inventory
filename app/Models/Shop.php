<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Shop extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'tagline',
        'slug',
        'email',
        'phone',
        'cr_number',
        'license_number',
        'address',
        'city',
        'country',
        'currency_symbol',
        'invoice_prefix',
        'quote_prefix',
        'status',
        'business_type',
        'enabled_modules',
        'status_reason',
        'status_message',
        'grace_period_days',
        'action_deadline',
        'status_updated_at',
        'logo',
        'bank_stamp_logo',
        'notes',
        'package_id',
        'subscription_starts_at',
        'subscription_expires_at',
        'subscription_expiry_notified_at',
        'subscription_status',
        'parent_shop_id',
        'owner_id',
    ];

    protected $casts = [
        'enabled_modules' => 'array',
        'action_deadline' => 'date',
        'status_updated_at' => 'datetime',
        'grace_period_days' => 'integer',
        'subscription_starts_at' => 'datetime',
        'subscription_expires_at' => 'datetime',
        'subscription_expiry_notified_at' => 'datetime',
    ];

    /**
     * Users belonging to this shop.
     */
    public function users()
    {
        return $this->hasMany(User::class);
    }

    /**
     * Shop admins.
     */
    public function admins()
    {
        return $this->hasMany(User::class)->where('role', 'admin');
    }

    /**
     * Employees belonging to this shop.
     */
    public function employees()
    {
        return $this->hasMany(Employee::class);
    }

    /**
     * Customers belonging to this shop.
     */
    public function customers()
    {
        return $this->hasMany(Customer::class);
    }

    /**
     * Products belonging to this shop.
     */
    public function products()
    {
        return $this->hasMany(Product::class);
    }

    /**
     * Quotes belonging to this shop.
     */
    public function quotes()
    {
        return $this->hasMany(Quote::class);
    }

    /**
     * Job orders belonging to this shop.
     */
    public function jobOrders()
    {
        return $this->hasMany(JobOrder::class);
    }

    /**
     * Invoices belonging to this shop.
     */
    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * Delivery notes belonging to this shop.
     */
    public function deliveryNotes()
    {
        return $this->hasMany(DeliveryNote::class);
    }

    /**
     * Departments belonging to this shop.
     */
    public function departments()
    {
        return $this->hasMany(Department::class);
    }

    /**
     * Shop settings.
     */
    public function setting()
    {
        return $this->hasOne(Setting::class);
    }

    /**
     * System logs belonging to this shop.
     */
    public function systemLogs()
    {
        return $this->hasMany(SystemLog::class);
    }

    /**
     * Scope active shops.
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope inactive shops.
     */
    public function scopeInactive($query)
    {
        return $query->where('status', 'inactive');
    }

    /**
     * Scope suspended shops.
     */
    public function scopeSuspended($query)
    {
        return $query->where('status', 'suspended');
    }

    /**
     * Check if shop is active.
     */
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Check if shop is inactive (temporary).
     */
    public function isInactive(): bool
    {
        return $this->status === 'inactive';
    }

    /**
     * Check if shop is suspended (permanent / blocked).
     */
    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }

    /**
     * Get soft badge class for current status.
     */
    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'active' => 'badge-soft-success',
            'inactive' => 'badge-soft-warning',
            'suspended' => 'badge-soft-danger',
            default => 'badge-soft-secondary',
        };
    }

    /**
     * Get human label for status.
     */
    public function statusLabel(): string
    {
        return match ($this->status) {
            'active' => 'Active',
            'inactive' => 'Inactive (Temporary)',
            'suspended' => 'Suspended (Blocked)',
            default => ucfirst($this->status),
        };
    }

    /**
     * Formatted display string for shop phone number.
     */
    public function getFormattedPhoneAttribute(): string
    {
        $phone = $this->phone;
        if (!$phone) {
            return '';
        }

        if (preg_match('/^\+966(\d{2})(\d{3})(\d{4})$/', $phone, $m)) {
            return "+966 {$m[1]} {$m[2]} {$m[3]}";
        }
        if (preg_match('/^\+92(\d{3})(\d{7})$/', $phone, $m)) {
            return "+92 {$m[1]} {$m[2]}";
        }
        if (preg_match('/^\+971(\d{2})(\d{3})(\d{4})$/', $phone, $m)) {
            return "+971 {$m[1]} {$m[2]} {$m[3]}";
        }

        return $phone;
    }

    /**
     * The package assigned to this shop.
     */
    public function package()
    {
        return $this->belongsTo(Package::class);
    }

    /**
     * All subscriptions/payment logs for this shop.
     */
    public function subscriptions()
    {
        return $this->hasMany(Subscription::class)->latest('id');
    }

    /**
     * Current active subscription log.
     */
    public function activeSubscription()
    {
        return $this->hasOne(Subscription::class)->where('status', 'active')->latestOfMany();
    }

    /**
     * Sub-shops / Branches under this main shop.
     */
    public function branches()
    {
        return $this->hasMany(Shop::class, 'parent_shop_id');
    }

    /**
     * Main / parent shop if this is a branch.
     */
    public function parentShop()
    {
        return $this->belongsTo(Shop::class, 'parent_shop_id');
    }

    /**
     * The business owner / admin user.
     */
    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * Check if shop has an active, unexpired subscription.
     */
    public function hasActiveSubscription(): bool
    {
        if ($this->parent_shop_id && $this->parentShop) {
            return $this->parentShop->hasActiveSubscription();
        }

        if ($this->subscription_status !== 'active') {
            return false;
        }

        if ($this->subscription_expires_at && $this->subscription_expires_at->isPast()) {
            return false;
        }

        return true;
    }

    /**
     * Check if subscription has expired.
     */
    public function isSubscriptionExpired(): bool
    {
        return !$this->hasActiveSubscription();
    }

    /**
     * Days remaining until subscription expires.
     */
    public function subscriptionDaysRemaining(): int
    {
        $target = ($this->parent_shop_id && $this->parentShop) ? $this->parentShop : $this;

        if (!$target->subscription_expires_at) {
            return 999;
        }

        return (int) now()->startOfDay()->diffInDays($target->subscription_expires_at->startOfDay(), false);
    }

    /**
     * Check if shop is on Business (multi-shop) plan.
     */
    public function isBusinessAccount(): bool
    {
        $target = ($this->parent_shop_id && $this->parentShop) ? $this->parentShop : $this;
        return $target->package && $target->package->allowsMultiShop();
    }

    /**
     * Check if shop is on Test Trial plan.
     */
    public function isTrialAccount(): bool
    {
        $target = ($this->parent_shop_id && $this->parentShop) ? $this->parentShop : $this;
        return $target->package && $target->package->isTrial();
    }

    /**
     * Check if this shop can add more branches.
     */
    public function canAddBranch(): bool
    {
        if (!$this->isBusinessAccount()) {
            return false;
        }

        $target = ($this->parent_shop_id && $this->parentShop) ? $this->parentShop : $this;
        $maxShops = $target->package->max_shops ?? 5;
        $currentBranchesCount = $target->branches()->count() + 1; // including main shop

        return $currentBranchesCount < $maxShops;
    }

    /**
     * Get all shop IDs within the same business organization (parent shop + all sister branches).
     */
    public function allBranchAndParentShopIds(): array
    {
        $mainShop = ($this->parent_shop_id && $this->parentShop) ? $this->parentShop : $this;
        $branchIds = $mainShop->branches()->pluck('id')->all();
        return array_unique(array_merge([$mainShop->id], $branchIds));
    }

    /**
     * Relationship with BusinessType model.
     */
    public function businessTypeModel()
    {
        return $this->belongsTo(BusinessType::class, 'business_type', 'slug');
    }

    /**
     * All available business categories / industries (Dynamically fetched from DB with safe fallback).
     */
    public static function availableBusinessTypes(): array
    {
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('business_types')) {
                $types = BusinessType::active()->ordered()->get();
                if ($types->isNotEmpty()) {
                    $result = [];
                    foreach ($types as $type) {
                        if ($type->slug === 'travel_umrah') {
                            continue;
                        }
                        $defaultModules = is_array($type->default_modules) ? $type->default_modules : [];
                        $defaultModules = array_values(array_diff($defaultModules, ['travel_tourism']));
                        $result[$type->slug] = [
                            'id' => $type->id,
                            'name' => $type->name,
                            'name_ar' => $type->name_ar ?: $type->name,
                            'icon' => $type->icon ?: 'fas fa-briefcase',
                            'description' => $type->description,
                            'description_ar' => $type->description_ar ?: $type->description,
                            'default_modules' => $defaultModules,
                            'default_departments' => $type->default_departments ?? [],
                            'is_system' => (bool) $type->is_system,
                        ];
                    }
                    return $result;
                }
            }
        } catch (\Throwable $e) {
            // Safe fallback if database table is not yet accessible
        }

        return [
            'printing_advertising' => [
                'name' => 'Printing, Signage & Advertising',
                'name_ar' => 'الطباعة واللوحات الإعلانية',
                'icon' => 'fas fa-print',
                'description' => 'Flex printing, 3D channel signage, vehicle graphics, job order production.',
                'default_modules' => ['job_orders', 'quotations', 'invoices', 'delivery_notes', 'customers', 'products', 'services', 'categories', 'units', 'brands', 'suppliers', 'purchases', 'purchase_returns', 'sales_returns', 'stock_adjustments', 'stock_movements', 'inventory_reports', 'employees', 'departments'],
                'default_departments' => ['Printing & Production', 'Graphic Design & Creative', 'Installation & Fabrication', 'Sales & Marketing'],
            ],
            'general_trading' => [
                'name' => 'General Trading & Retail Store',
                'name_ar' => 'التجارة العامة ونقاط البيع',
                'icon' => 'fas fa-shopping-cart',
                'description' => 'Inventory, products, sales invoices, customer ledger balances.',
                'default_modules' => ['invoices', 'customers', 'products', 'categories', 'units', 'brands', 'suppliers', 'purchases', 'purchase_returns', 'sales_returns', 'stock_adjustments', 'stock_movements', 'inventory_reports', 'employees', 'departments'],
                'default_departments' => ['Sales & Showroom', 'Warehouse & Inventory', 'Purchasing & Procurement', 'Accounts & Finance'],
            ],
            'services_agency' => [
                'name' => 'Digital & Professional Services',
                'name_ar' => 'الخدمات الرقمية والاستشارية',
                'icon' => 'fas fa-laptop-code',
                'description' => 'Client proposals, project milestones, hourly/fixed services billing.',
                'default_modules' => ['quotations', 'invoices', 'customers', 'services', 'employees', 'departments'],
                'default_departments' => ['Consulting & Strategy', 'Development & Tech Services', 'Client Success & Support', 'Finance & Administration'],
            ],
            'custom' => [
                'name' => 'Custom / Full Enterprise Suite',
                'name_ar' => 'أعمال مخصصة شاملة لجميع الوحدات',
                'icon' => 'fas fa-cubes',
                'description' => 'Tailor-fit permissions with all ERP modules selectable.',
                'default_modules' => array_keys(self::availableModules()),
                'default_departments' => ['Executive Management', 'Operations & Fulfillment', 'Accounts & Finance'],
            ],
        ];
    }

    /**
     * All available modular features.
     */
    public static function availableModules(): array
    {
        return [
            'job_orders' => [
                'name' => 'Job Orders & Workshop Production',
                'name_ar' => 'أوامر التشغيل والإنتاج في الورشة',
                'icon' => 'fas fa-tasks',
                'category' => 'sales',
            ],
            'quotations' => [
                'name' => 'Quotations & Cost Estimates',
                'name_ar' => 'عروض الأسعار والتقديرات',
                'icon' => 'fas fa-file-invoice',
                'category' => 'sales',
            ],
            'invoices' => [
                'name' => 'Sales Invoices & Billing',
                'name_ar' => 'فواتير المبيعات والتحصيل',
                'icon' => 'fas fa-file-invoice-dollar',
                'category' => 'sales',
            ],
            'delivery_notes' => [
                'name' => 'Delivery Notes (Challan)',
                'name_ar' => 'سندات التسليم والشحن',
                'icon' => 'fas fa-truck',
                'category' => 'sales',
            ],
            'customers' => [
                'name' => 'Customer Relationship Management (CRM)',
                'name_ar' => 'إدارة العملاء وكشوفات الحساب',
                'icon' => 'fas fa-user-friends',
                'category' => 'crm',
            ],
            'products' => [
                'name' => 'Products & Materials Catalog',
                'name_ar' => 'المنتجات وخامات المستودع',
                'icon' => 'fas fa-boxes',
                'category' => 'inventory',
            ],
            'services' => [
                'name' => 'Custom Services Catalog',
                'name_ar' => 'دليل الخدمات المخصصة',
                'icon' => 'fas fa-concierge-bell',
                'category' => 'inventory',
            ],
            'categories' => [
                'name' => 'Product & Material Categories',
                'name_ar' => 'تصنيفات الأصناف والمواد',
                'icon' => 'fas fa-tags',
                'category' => 'inventory',
            ],
            'units' => [
                'name' => 'Units of Measurement',
                'name_ar' => 'وحدات القياس (متر، سم، طقم...)',
                'icon' => 'fas fa-balance-scale',
                'category' => 'inventory',
            ],
            'brands' => [
                'name' => 'Product Brands',
                'name_ar' => 'العلامات التجارية للمنتجات',
                'icon' => 'fas fa-copyright',
                'category' => 'inventory',
            ],
            'suppliers' => [
                'name' => 'Suppliers & Vendors',
                'name_ar' => 'الموردين والموزعين',
                'icon' => 'fas fa-truck-loading',
                'category' => 'inventory',
            ],
            'purchases' => [
                'name' => 'Purchases',
                'name_ar' => 'المشتريات',
                'icon' => 'fas fa-shopping-cart',
                'category' => 'inventory',
            ],
            'purchase_returns' => [
                'name' => 'Purchase Returns',
                'name_ar' => 'مرتجعات المشتريات',
                'icon' => 'fas fa-undo-alt',
                'category' => 'inventory',
            ],
            'sales_returns' => [
                'name' => 'Sales Returns',
                'name_ar' => 'مرتجعات المبيعات',
                'icon' => 'fas fa-rotate-left',
                'category' => 'inventory',
            ],
            'stock_adjustments' => [
                'name' => 'Stock Adjustments',
                'name_ar' => 'تسويات المخزون',
                'icon' => 'fas fa-sliders-h',
                'category' => 'inventory',
            ],
            'stock_movements' => [
                'name' => 'Stock Movements',
                'name_ar' => 'حركات المخزون',
                'icon' => 'fas fa-exchange-alt',
                'category' => 'inventory',
            ],
            'inventory_reports' => [
                'name' => 'Inventory Reports',
                'name_ar' => 'تقارير المخزون',
                'icon' => 'fas fa-chart-bar',
                'category' => 'inventory',
            ],
            'employees' => [
                'name' => 'Employees & Staff (HRM)',
                'name_ar' => 'الموظفين والموارد البشرية',
                'icon' => 'fas fa-id-badge',
                'category' => 'hrm',
            ],
            'departments' => [
                'name' => 'Departments & Machine Units',
                'name_ar' => 'الأقسام ووحدات التشغيل',
                'icon' => 'fas fa-cogs',
                'category' => 'hrm',
            ],
        ];
    }

    /**
     * Default modules by business type (Dynamically fetched from DB with safe fallback).
     */
    public static function defaultModulesForType(string $type): array
    {
        if ($type === 'travel_umrah') {
            $type = 'printing_advertising';
        }

        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('business_types')) {
                $bt = BusinessType::where('slug', $type)->first();
                if ($bt && is_array($bt->default_modules) && !empty($bt->default_modules)) {
                    return array_values(array_diff($bt->default_modules, ['travel_tourism']));
                }
            }
        } catch (\Throwable $e) {
            // Fallback
        }

        return match ($type) {
            'general_trading' => [
                'invoices',
                'delivery_notes',
                'customers',
                'products',
                'categories',
                'units',
                'brands',
                'suppliers',
                'purchases',
                'purchase_returns',
                'sales_returns',
                'stock_adjustments',
                'stock_movements',
                'inventory_reports',
                'employees',
                'departments',
            ],
            'services_agency' => [
                'quotations',
                'invoices',
                'customers',
                'services',
                'employees',
                'departments',
            ],
            'custom' => array_keys(self::availableModules()),
            default => [ // 'printing_advertising'
                'job_orders',
                'quotations',
                'invoices',
                'delivery_notes',
                'customers',
                'products',
                'services',
                'categories',
                'units',
                'brands',
                'suppliers',
                'purchases',
                'purchase_returns',
                'sales_returns',
                'stock_adjustments',
                'stock_movements',
                'inventory_reports',
                'employees',
                'departments',
            ],
        };
    }

    /**
     * Check if a specific module is enabled for this shop.
     */
    public function hasModule(string $moduleKey): bool
    {
        if (is_array($this->enabled_modules) && count($this->enabled_modules) > 0) {
            return in_array($moduleKey, $this->enabled_modules, true);
        }

        $type = $this->business_type ?: 'printing_advertising';
        $defaults = self::defaultModulesForType($type);
        return in_array($moduleKey, $defaults, true);
    }

    protected static function booted()
    {
        static::saved(function ($shop) {
            if (!empty($shop->name)) {
                \App\Services\TranslationService::warmCache($shop->name);
            }
            if (!empty($shop->city)) {
                \App\Services\TranslationService::warmCache($shop->city);
            }
            if (!empty($shop->notes)) {
                \App\Services\TranslationService::warmCache($shop->notes);
            }
        });
    }
}
