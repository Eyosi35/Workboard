<?php

namespace App\Providers;

use App\Models\Organization;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::define('manage-organization-members', function (
            User $user,
            Organization $organization
        ) {
            return $user->organizations()
                ->where('organizations.id', $organization->id)
                ->wherePivot('role', 'admin')
                ->exists();
        });

        Gate::define('view-organization-members', function (
            User $user,
            Organization $organization
        ) {
            return $user->organizations()
                ->where('organizations.id', $organization->id)
                ->exists();
        });

        Gate::define('create-project', function (
            User $user,
            Organization $organization
        ) {
            return $user->organizations()
                ->where('organizations.id', $organization->id)
                ->wherePivotIn('role', ['admin', 'manager'])
                ->exists();
        });

        Gate::define('view-organization-projects', function (
            User $user,
            Organization $organization
        ) {
            return $user->organizations()
                ->where('organizations.id', $organization->id)
                ->exists();
        });

        Gate::define('access-project', function (
            User $user,
            Project $project
        ) {
            $membership = $user->organizations()
                ->where('organizations.id', $project->organization_id)
                ->first();

            if (!$membership) {
                return false;
            }

            if ($membership->pivot->role === 'admin') {
                return true;
            }

            return $project->users()
                ->where('users.id', $user->id)
                ->exists();
        });

        Gate::define('manage-project-members', function (
            User $user,
            Project $project
        ) {
            $membership = $user->organizations()
                ->where('organizations.id', $project->organization_id)
                ->first();

            if (!$membership) {
                return false;
            }

            return $membership->pivot->role === 'admin'
                || $project->created_by === $user->id;
        });

        Gate::define('update-project', function (
            User $user,
            Project $project
        ) {
            $membership = $user->organizations()
                ->where('organizations.id', $project->organization_id)
                ->first();

            if (!$membership) {
                return false;
            }

            return $membership->pivot->role === 'admin'
                || $project->created_by === $user->id;
        });

        Gate::define('delete-project', function (User $user,Project $project
        ) {
            $membership = $user->organizations()
                ->where('organizations.id', $project->organization_id)
                ->first();

            if (!$membership) {
                return false;
            }

            return $membership->pivot->role === 'admin'
                || $project->created_by === $user->id;
        });

        Gate::define('task-belongs-to-project', function (User $user,Project $project,Task $task
        ) {
            return $task->project_id === $project->id;
        });

        Gate::define('manage-tasks', function (User $user, Project $project) {
            return $user->organizations()
                ->where('organizations.id', $project->organization_id)
                ->wherePivotIn('role', ['admin', 'manager'])
                ->exists();
        });
    }
}
