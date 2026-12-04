<?php

namespace App\Providers;

use Illuminate\Console\Events\CommandStarting;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

/** Environment separation only; genuine research feature/export behavior is unchanged. */
class SimulationSafetyServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Event::listen(CommandStarting::class, function (CommandStarting $event) {
            $connection = config('database.connections.'.config('database.default'), []);
            $simulation = config('research_simulation.enabled') === true
                || str_starts_with(basename(str_replace('\\', '/', (string) ($connection['database'] ?? ''))), 'lmms_ccs_simulation_');
            if ($simulation && str_starts_with((string) $event->command, 'risk:')) {
                throw new RuntimeException('Research risk commands are blocked in simulation environments. Use simulation-only reports; never export synthetic records as genuine research.');
            }
        });
    }
}
