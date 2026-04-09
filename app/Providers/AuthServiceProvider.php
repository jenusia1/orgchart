<?php

namespace App\Providers;

use App\Http\Helpers\HashIdHelper;
use App\Models\Schema\Employee;
use App\Models\Schema\Schema;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use function dd;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        Route::bind('schema', function ($value) {
            $id = HashIdHelper::decode($value);
            return Schema::where('id', $id)->firstOrFail();
        });

        Gate::define('create_schema', function (User $user) {
            return $user->hasPermission('create_schema');
        });

        Gate::define('edit_schema', function (User $user, Schema $schema) {
            return $user->hasPermission('edit_schema') && $user->id === $schema->user_id;
        });

        Gate::define('publish_schema', function (User $user, Schema $schema) {
            return $user->hasPermission('publish_schema') && $user->id === $schema->user_id;
        });

        Gate::define('view_schema', function (User $user, Schema $schema) {
            if ($user->hasPermission('view_schema')) {
                if ($user->id === $schema->user_id) return true;

                $isEmployee = Employee::where('schema_id', $schema->id)
                    ->where('email', $user->email)
                    ->exists();

                return $isEmployee && $schema->type === 'published';
            }
            return false;
        });
    }
}
