<?php
namespace App\Http\Middleware;

use App\Services\DockerExperimentSimulation;
use Closure;
use Illuminate\Http\Request;

/** Inspection-only loopback website; rejects unsafe target before session/auth DB access. */
class IsolatedSimulationBrowser
{
    public function handle(Request $request, Closure $next)
    {
        $db = config('database.connections.'.config('database.default').'.database');
        $looksSim = str_starts_with(basename(str_replace('\\', '/', (string) $db)), 'lmms_ccs_simulation_');
        if (! config('research_simulation.enabled') && ! $looksSim) return $next($request);
        abort_unless(in_array($request->server('REMOTE_ADDR'), ['127.0.0.1', '::1'], true), 403, 'Simulation is loopback-only.');
        app(DockerExperimentSimulation::class)->assertEnvironment();
        abort_if($request->is('local-research-ml*', '*official-outcome*', '*risk*', 'register', '*password*'), 403, 'Unavailable in inspection-only simulation.');
        abort_unless($request->isMethod('GET') || $request->isMethod('HEAD') || $request->is('login', 'logout'), 403, 'Simulation browser is inspection-only. Use the guarded CLI to create activity.');
        config(['mail.default' => 'array']);
        $response = $next($request);
        if ($request->isMethod('POST') && $request->is('login') && $request->user()?->role === 'professor') {
            $experiment = \App\Models\ResearchExperiment::where('created_by', $request->user()->id)->latest('id')->first();
            if ($experiment && $response instanceof \Symfony\Component\HttpFoundation\RedirectResponse) $response->setTargetUrl(route('experiment-statistics.show', $experiment));
        }
        if (str_contains((string) $response->headers->get('Content-Type'), 'text/html') && method_exists($response, 'getContent')) {
            $html = $response->getContent();
            $banner = '<div role="alert" style="position:fixed;bottom:0;left:0;right:0;z-index:99999;padding:12px;background:#fef3c7;color:#78350f;font-weight:bold;text-align:center">SIMULATION — NOT RESEARCH DATA · isolated SQLite · inspection only</div>';
            $response->setContent(preg_replace('/(<body\b[^>]*>)/i', '$1'.$banner, $html, 1));
        }
        $response->headers->set('Cache-Control', 'private, no-store');
        return $response;
    }
}
