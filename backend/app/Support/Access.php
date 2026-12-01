<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * The single place permissions are decided. Lists and single records use the
 * same query constraint, so a record hidden from a list cannot be opened by id.
 */
class Access
{
    /** @return array<int, string> */
    public function scopes(User $user, string $ability): array
    {
        // Clients hold no internal permission, even if a role were ever attached.
        if (! $user->isStaff() || ! $user->isActive()) {
            return [];
        }

        // Deliberately not cached: a revoked role must stop working at once.
        return DB::table('role_user')
            ->join('role_permissions', 'role_permissions.role_id', '=', 'role_user.role_id')
            ->where('role_user.user_id', $user->id)
            ->where('role_permissions.permission', $ability)
            ->distinct()
            ->pluck('role_permissions.scope')
            ->all();
    }

    public function can(User $user, string $ability): bool
    {
        return $this->scopes($user, $ability) !== [];
    }

    public function constrain(Builder $query, User $user, string $ability): Builder
    {
        $scopes = $this->scopes($user, $ability);

        if (in_array('company', $scopes, true)) {
            return $query;
        }

        if ($scopes === []) {
            return $query->whereRaw('1 = 0');
        }

        $model = $query->getModel();

        return $query->where(function (Builder $any) use ($scopes, $model, $user) {
            foreach ($scopes as $scope) {
                $any->orWhere(function (Builder $one) use ($scope, $model, $user) {
                    $model instanceof Scopable
                        ? $model->applyScope($one, $user, $scope)
                        : $one->whereRaw('1 = 0');
                });
            }
        });
    }

    public function allows(User $user, string $ability, ?Model $record = null): bool
    {
        if ($record === null) {
            return $this->can($user, $ability);
        }

        return $this->constrain($record->newQuery(), $user, $ability)
            ->whereKey($record->getKey())
            ->exists();
    }

    public function authorize(User $user, string $ability, ?Model $record = null): void
    {
        abort_unless($this->allows($user, $ability, $record), 403);
    }
}
