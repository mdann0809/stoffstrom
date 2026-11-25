<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Rechte (werden auf dem Server geprüft, nicht nur in der Oberfläche):
        // "buero"     = Büro-Bereich ansehen (Vollzugriff, Mitarbeiter, Nur lesen)
        // "verwalten" = ändern, anlegen (Vollzugriff und Mitarbeiter)
        // "admin"     = fremde Benutzer verwalten, endgültig löschen, Datensicherung,
        //               Archiv-Export (nur Vollzugriff, Mike 25.11.2026)
        Gate::define('buero', fn (User $user) => $user->role !== Role::Driver);
        Gate::define('verwalten', fn (User $user) => $user->role->canEdit());
        Gate::define('admin', fn (User $user) => $user->role === Role::Full);
        // "container" = Container-Bereich der Fahrer bedienen (Fahrer, Vollzugriff, Mitarbeiter)
        Gate::define('container', fn (User $user) => $user->role === Role::Driver || $user->role->canEdit());

        // Live: alle erzeugten Links mit https://
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        // Seiten-Navigation in langen Listen im eigenen, schlichten Design
        Paginator::defaultView('pagination');
        Paginator::defaultSimpleView('pagination');
    }
}
