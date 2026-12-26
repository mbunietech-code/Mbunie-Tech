<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'status', 'last_login_at'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'last_login_at' => 'datetime'];
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    public function isActive(): bool
    {
        // A client account also stops when its company's portal is switched off.
        return $this->status === 'active' && (! $this->isClient() || (bool) $this->client()->value('portal_enabled'));
    }

    // A freshly created model may not have loaded the column's default yet.
    public function isStaff(): bool
    {
        return ($this->type ?? 'staff') === 'staff';
    }

    public function isClient(): bool
    {
        return $this->type === 'client';
    }

    /** Use for every list of people inside the company. */
    public function scopeStaff($query)
    {
        return $query->where('users.type', 'staff');
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    /** Departments this user belongs to or heads. */
    public function departmentIds(): array
    {
        return Department::where('head_user_id', $this->id)->pluck('id')
            ->push($this->employee()->value('department_id'))
            ->filter()->unique()->values()->all();
    }

    /** Subquery of user ids that report directly to this user. */
    public function reportIdsQuery()
    {
        return Employee::query()->select('user_id')->where('manager_user_id', $this->id);
    }
}
