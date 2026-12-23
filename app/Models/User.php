<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'username',
        'phone',
        'password',
        'role',
        'shop_id',
        'permissions',
    ];

    /**
     * The shop this user belongs to.
     */
    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    /**
     * Employee record linked to this user (if any).
     */
    public function employee()
    {
        return $this->hasOne(Employee::class);
    }

    /**
     * Role checks.
     */
    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function hasRole($roles): bool
    {
        if (is_array($roles)) {
            return in_array($this->role, $roles, true);
        }
        return $this->role === $roles;
    }

    public function isEmployee(): bool
    {
        return $this->role === 'employee' || $this->role === 'supervisor';
    }

    public function isSupervisor(): bool
    {
        if ($this->role === 'supervisor') {
            return true;
        }

        $emp = $this->employee;
        if ($emp && !empty($emp->designation)) {
            $des = mb_strtolower(trim($emp->designation));
            if (str_contains($des, 'supervisor') || str_contains($des, 'مشرف')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Can user manage the given shop or general administration?
     */
    public function canManageShop($shopId = null): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if ($this->isAdmin()) {
            return $shopId ? ((int)$this->shop_id === (int)$shopId) : true;
        }

        return false;
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'permissions' => 'array',
        ];
    }

    /**
     * All available system permissions list with grouped metadata.
     */
    public static function availablePermissions(): array
    {
        return [
            'management' => [
                'label' => __('Staff & Team Management / إدارة الموظفين والصلاحيات'),
                'icon' => 'fas fa-users-cog',
                'color' => '#8b5cf6',
                'permissions' => [
                    'manage_employees' => [
                        'label' => __('Manage Staff & Permissions / إدارة الموظفين والصلاحيات'),
                        'description' => __('Can add new employees/supervisors, edit profiles, and enable/disable individual permissions.'),
                        'icon' => 'fas fa-user-shield',
                        'badge' => __('Team Admin'),
                        'badge_class' => 'bg-primary text-white',
                    ],
                ],
            ],
        ];
    }

    /**
     * Default permissions granted to a Supervisor when not explicitly set.
     */
    public static function defaultSupervisorPermissions(): array
    {
        return [
            'manage_employees',
        ];
    }

    /**
     * Default permissions granted to a standard Operator / Employee when not explicitly set.
     */
    public static function defaultEmployeePermissions(): array
    {
        return [];
    }

    /**
     * Check if user has specific permission.
     */
    public function hasPermission(string $permission): bool
    {
        // 1. Super Admin and Shop Admin always have all permissions
        if ($this->isSuperAdmin() || $this->isAdmin()) {
            return true;
        }

        // 2. If permissions array is explicitly stored in DB, strictly respect it
        if (is_array($this->permissions)) {
            return in_array($permission, $this->permissions);
        }

        // 3. Fallback defaults when permissions column is null (not yet explicitly saved)
        if ($this->isSupervisor()) {
            return in_array($permission, static::defaultSupervisorPermissions());
        }

        return in_array($permission, static::defaultEmployeePermissions());
    }

    protected static function booted()
    {
        static::saved(function ($user) {
            if (!empty($user->name)) {
                \App\Services\TranslationService::warmCache($user->name);
            }
        });
    }
}
