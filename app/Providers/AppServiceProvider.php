<?php

namespace App\Providers;

use App\Models\Curriculum;
use App\Models\OfertaLaboral;
use App\Models\Postulacion;
use App\Models\Reclutador;
use App\Policies\CurriculumPolicy;
use App\Policies\OfertaPolicy;
use App\Policies\PostulacionPolicy;
use App\Policies\ReclutadorPolicy;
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
        Gate::policy(OfertaLaboral::class, OfertaPolicy::class);
        Gate::policy(Reclutador::class, ReclutadorPolicy::class);
        Gate::policy(Curriculum::class, CurriculumPolicy::class);
        Gate::policy(Postulacion::class, PostulacionPolicy::class);
    }
}
