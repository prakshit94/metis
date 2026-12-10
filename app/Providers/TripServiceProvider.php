<?php

namespace App\Providers;

use App\Http\Middleware\EnsureUserIsActive;
use App\Modules\Trips\Controllers\TripController;
use App\Modules\Trips\Controllers\TripMapSettingsController;
use App\Modules\Trips\Controllers\TripOptionController;
use App\Services\TeamContext;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class TripServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        \Illuminate\Support\Facades\Gate::define('trips-review-direct-reports', fn ($user) => \App\Modules\Users\Models\User::where('manager_id', $user->id)->where('id', '!=', $user->id)->exists());
        $this->loadMigrationsFrom(database_path('migrations/trips'));
        if ($this->app->routesAreCached()) {
            return;
        }
        Route::middleware(['web', 'auth', 'verified', TeamContext::class, EnsureUserIsActive::class])->prefix('admin/trips')->name('trips.')->group(function () {
            Route::get('/', [TripController::class, 'workspace'])->name('index');
            Route::get('/maps-settings', [TripMapSettingsController::class, 'workspace'])->name('maps.settings');
            Route::get('/maps-settings/preview', [TripMapSettingsController::class, 'preview'])->name('maps.preview');
            Route::get('/settings', [TripOptionController::class, 'workspace'])->name('settings');
        });
        foreach (['api', 'web'] as $stack) {
            $prefix = $stack === 'api' ? 'api/trips' : 'admin/trip-data';
            Route::middleware([$stack, $stack === 'api' ? 'auth:sanctum' : 'auth', TeamContext::class, EnsureUserIsActive::class, 'throttle:120,1'])->prefix($prefix)->name($stack.'.trips.')->group(function () {
                Route::get('/', [TripController::class, 'index'])->name('index');
                Route::post('/', [TripController::class, 'store'])->name('store');
                Route::get('/options', [TripOptionController::class, 'index'])->name('options.index');
                Route::get('/options/archived', [TripOptionController::class, 'archived'])->name('options.archived');
                Route::post('/options/bulk', [TripOptionController::class, 'bulk'])->name('options.bulk');
                Route::post('/options/import', [TripOptionController::class, 'import'])->name('options.import');
                Route::post('/options', [TripOptionController::class, 'store'])->name('options.store');
                Route::patch('/options/{option}', [TripOptionController::class, 'update'])->name('options.update');
                Route::delete('/options/{option}', [TripOptionController::class, 'destroy'])->name('options.destroy');
                Route::post('/options/{option}/restore', [TripOptionController::class, 'restore'])->name('options.restore');
                Route::get('/maps-settings', [TripMapSettingsController::class, 'show'])->name('maps.settings.show');
                Route::put('/maps-settings', [TripMapSettingsController::class, 'update'])->name('maps.settings.update');
                Route::get('/customers', [TripController::class, 'customers'])->name('customers');
                Route::get('/active', [TripController::class, 'active'])->name('active');
                Route::get('/{trip}/mobile-map', [TripController::class, 'mobileMap'])->name('mobile-map');
                Route::get('/{trip}', [TripController::class, 'show'])->name('show');
                Route::post('/{trip}/submit', [TripController::class, 'submit'])->name('submit');
                Route::post('/{trip}/review', [TripController::class, 'review'])->name('review');
                Route::patch('/{trip}/visits/{visit}', [TripController::class, 'visit'])->name('visits.update');
                Route::post('/{trip}/end', [TripController::class, 'end'])->name('end');
                Route::post('/{trip}/logs', [TripController::class, 'logs'])->name('logs');
                Route::get('/{trip}/logs', [TripController::class, 'logIndex'])->name('logs.index');
                Route::post('/{trip}/photos', [TripController::class, 'photo'])->name('photos');
                Route::get('/{trip}/photos/{photo}', [TripController::class, 'download'])->name('photos.show');
            });
        }
    }
}
