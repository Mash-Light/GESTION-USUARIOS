<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['person_id', 'name', 'email', 'password', 'username', 'role', 'failed_attempts', 'locked_at', 'active_session_hash', 'must_change_password'])]
#[Hidden(['password', 'remember_token', 'active_session_hash'])]
class User extends Authenticatable
{
    use HasFactory,Notifiable,SoftDeletes;

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'locked_at' => 'datetime', 'must_change_password' => 'boolean'];
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class)->with('permissions');
    }

    public function hasPermissionTo(string $name): bool
    {
        return $this->roles->contains(fn (Role $r) => $r->permissions->contains('name', $name));
    }

    public function isAdministrator(): bool
    {
        return $this->roles->contains('name', 'admin');
    }

    public function permissionNames(): array
    {
        return $this->roles->flatMap(fn (Role $r) => $r->permissions->pluck('name'))->unique()->values()->all();
    }
}
