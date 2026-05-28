<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class DashboardVisibilityService
{
    public function canViewCendolBata(User $user): bool
    {
        return $user->hasRole('admin');
    }

    public function visibleEmployeeIds(User $user): ?array
    {
        if ($user->hasRole('admin')) {
            return null;
        }

        if ($user->hasRole('manager')) {
            $departmentId = $user->position?->department_id;

            if (! $departmentId) {
                return [];
            }

            return User::query()
                ->whereKeyNot($user->id)
                ->whereHas('position', fn (Builder $query) => $query->where('department_id', $departmentId))
                ->whereDoesntHave('roles', fn (Builder $query) => $query->whereIn('name', ['admin', 'manager']))
                ->pluck('id')
                ->all();
        }

        return [$user->id];
    }

    public function applyVisibleEmployees(Builder $query, User $user, string $column = 'users.id'): Builder
    {
        $visibleEmployeeIds = $this->visibleEmployeeIds($user);

        if ($visibleEmployeeIds === null) {
            return $query;
        }

        return $query->whereIn($column, $visibleEmployeeIds);
    }
}
