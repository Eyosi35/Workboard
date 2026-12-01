<?php

namespace App\Providers;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void{
        Gate::define('manage-organization-members', function (
        User $user,
        Organization $organization
    ) {
        return $user->organizations()
            ->where('organizations.id', $organization->id)
            ->wherePivot('role', 'admin')
            ->exists();
    });

    Gate::define('view-organization-members', function(
        User $user,
        Organization $organization,    
    ){
        return $user->organizations()
            ->Where('organizations.id', $organization->id)
            ->exists();
    });

    Gate::define('create-project', function (
        User $user,
        Organization $organization){
            return $user->organizations()
                ->where('organizations.id', $organization->id)
                ->wherePivotIn('role', ['admin','manager'])
                ->exists();
    });

    Gate::define('view-organization-projects', function (
        User $user,
        Organization $organization) {
            return $user->organizations()
                ->where('organizations.id', $organization->id)
                ->exists();
    });
    
    }
}
