<?php
namespace App\Http\Controllers;

use App\Models\ResearchExperiment;
use App\Services\ExperimentAnalyticsService;
use Illuminate\Http\Request;

class ExperimentStatisticsController extends Controller
{
    public function show(Request $request, ResearchExperiment $experiment, ExperimentAnalyticsService $service)
    {
        $service->authorize($request->user(), $experiment);
        return view('admin.research-experiments.statistics', ['experiment' => $experiment, 'analytics' => $service->build($experiment)]);
    }

    public function export(Request $request, ResearchExperiment $experiment, ExperimentAnalyticsService $service)
    {
        $service->authorize($request->user(), $experiment);
        $files = $service->files($service->build($experiment));
        // A temporary ZIP is deleted after download. No student/database records are written.
        $path = tempnam(sys_get_temp_dir(), 'lmms-statistics-');
        $zip = new \ZipArchive;
        if ($zip->open($path, \ZipArchive::OVERWRITE) !== true) { @unlink($path); abort(500, 'Cannot create statistical package.'); }
        foreach ($files as $name => $content) $zip->addFromString($name, $content);
        $zip->close();
        return response()->download($path, 'experiment-'.$experiment->id.'-statistics.zip', ['Cache-Control' => 'private, no-store'])->deleteFileAfterSend(true);
    }
}
