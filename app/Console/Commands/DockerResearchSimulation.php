<?php

namespace App\Console\Commands;

use App\Services\DockerExamImporter;
use App\Services\DockerExperimentSimulation;
use Illuminate\Console\Command;

class DockerResearchSimulation extends Command
{
    protected $signature = 'research:docker-simulation {action : validate, init, upgrade, setup, run, results or cleanup}
        {--file= : Original examination TXT; default storage/app/research/sysadm-docker/System-Ad-test.txt}
        {--config= : Simulation configuration JSON}
        {--run= : Unique lowercase run identifier}
        {--points=1 : Integer points per question}
        {--dry-run : Validate/preview without writing}
        {--export : Export simulation-only matched pairs and report on results action}';

    protected $description = 'Isolated Docker examination import and deterministic software simulation; never genuine research evidence';

    public function handle(DockerExamImporter $importer, DockerExperimentSimulation $simulation): int
    {
        try {
            $action = $this->argument('action');
            $dry = (bool) $this->option('dry-run');
            $run = (string) $this->option('run');
            if (! in_array($action, ['validate', 'init', 'upgrade', 'setup', 'run', 'results', 'cleanup'], true)) throw new \InvalidArgumentException('Unknown action.');
            if (! preg_match('/\A[1-9][0-9]?\z|\A100\z/', (string) $this->option('points'))) throw new \InvalidArgumentException('Points must be an integer from 1 to 100.');
            if (in_array($action, ['validate', 'setup'], true)) {
                $exam = $importer->parse($this->option('file') ?: storage_path('app/research/sysadm-docker/System-Ad-test.txt'), (int) $this->option('points'));
            }
            $result = match ($action) {
                'validate' => array_diff_key($exam, ['questions' => true]) + ['database_access' => false],
                'init' => $simulation->initialize($dry),
                'upgrade' => $simulation->upgrade($dry),
                'setup' => $simulation->setup($run, $exam, $this->configuration(), $dry),
                'run' => $simulation->simulate($run, $dry),
                'results' => $simulation->results($run),
                'cleanup' => $simulation->cleanup($run, $dry),
            };
            if ($action === 'results' && $this->option('export') && ! $dry) $result['export_directory'] = isset($result['phase2']) ? app(\App\Services\DockerPhaseTwoSimulation::class)->export($run) : $this->export($result, $run);
            $this->line(json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
            return self::SUCCESS;
        } catch (\Throwable $error) {
            $message = $error instanceof \InvalidArgumentException || get_class($error) === \RuntimeException::class
                ? $error->getMessage() : 'Operation failed safely ('.class_basename($error).'); inspect isolated test diagnostics.';
            $this->error($message);
            return self::FAILURE;
        }
    }

    private function configuration(): array
    {
        $file = $this->option('config');
        if (! $file || ! is_file($file) || filesize($file) > 65536) throw new \InvalidArgumentException('A readable --config JSON file is required (up to 64 KiB).');
        $value = json_decode(file_get_contents($file), true, 32, JSON_THROW_ON_ERROR);
        if (! is_array($value)) throw new \InvalidArgumentException('Configuration must be a JSON object.');
        return $value;
    }

    private function export(array $report, string $run): string
    {
        if (($report['data_origin'] ?? '') !== 'simulation' || empty($report['cases'])) throw new \RuntimeException('Run the simulation before exporting matched results.');
        $directory = storage_path('app/simulation-reports/'.$run);
        if (file_exists($directory) || ! mkdir($directory, 0700, true)) throw new \RuntimeException('Simulation report directory already exists or cannot be created; no overwrite allowed.');
        $handle = fopen($directory.'/SIMULATION-matched-prepost.csv', 'x');
        $columns = ['data_origin', 'run_id', 'case', 'group', 'pre_points', 'post_points', 'total_points', 'pre_percentage', 'post_percentage'];
        fputcsv($handle, $columns);
        foreach ($report['cases'] as $row) fputcsv($handle, array_map(fn ($key) => $row[$key], $columns));
        fclose($handle);
        file_put_contents($directory.'/SIMULATION-results.json', json_encode($report, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
        return 'storage/app/simulation-reports/'.$run;
    }
}
