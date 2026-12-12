<?php

namespace App\Models;

use App\Enums\Permission;
use App\Models\Concerns\Searchable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Collection;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens;
    use HasFactory;
    use HasRoles;
    use Searchable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'is_active',
    ];

    protected $attributes = [
        'is_active' => true,
    ];

    protected $hidden = [
        'password',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * The one question every policy asks: do the user's roles allow this,
     * and does the token used for this request allow it too?
     */
    public function isAllowedTo(Permission $permission): bool
    {
        return $this->checkPermissionTo($permission->value) && $this->tokenCan($permission->value);
    }

    /**
     * @return Collection<int, string>
     */
    public function allowedPermissions(): Collection
    {
        return collect(Permission::cases())
            ->filter(fn (Permission $permission): bool => $this->isAllowedTo($permission))
            ->map(fn (Permission $permission): string => $permission->value)
            ->values();
    }

    /**
     * Nobody can hand out, or take away, access they do not have themselves.
     *
     * @param  iterable<int, string>  $permissions
     */
    public function holdsAll(iterable $permissions): bool
    {
        return collect($permissions)->diff($this->allowedPermissions())->isEmpty();
    }

    /**
     * Someone with more access than you is out of your reach, even if you manage users.
     */
    public function canManage(self|Role $subject): bool
    {
        $permissions = $subject instanceof self ? $subject->getAllPermissions() : $subject->permissions;

        return $this->holdsAll($permissions->pluck('name'));
    }
}
