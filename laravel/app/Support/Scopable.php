<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/** A model whose rows can be limited by a permission scope. */
interface Scopable
{
    /**
     * Add the constraint for one non-company scope. Implementations must match
     * nothing for a scope they do not understand.
     */
    public function applyScope(Builder $query, User $user, string $scope): void;
}
