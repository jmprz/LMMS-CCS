<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process;

class LocalRiskPythonRunner
{
    public function run(array $payload): string
    {
        if (! app()->environment('local')) {
            throw new \RuntimeException('Local inference is unavailable outside the local environment.');
        }
        $python = $this->absoluteFile((string) config('research_ml.python'));
        $model = $this->absoluteFile((string) config('research_ml.model_path'));
        $script = $this->absoluteFile('ml/tools/predict_student.py');
        $cwd = realpath(base_path());
        $process = new Process([$python, $script, '--model', $model], $cwd);
        $environment = [];
        if (PHP_OS_FAMILY === 'Windows') {
            // Symfony's default environment filters getenv() through $_SERVER.
            // php artisan serve can omit SystemRoot there, breaking Windows socket
            // initialization while sklearn/joblib imports during model loading.
            $systemRoot = getenv('SystemRoot') ?: getenv('WINDIR');
            if (is_string($systemRoot) && $systemRoot !== '') {
                $environment['SystemRoot'] = $systemRoot;
            }
        }
        $process->setEnv($environment);
        $process->setInput(json_encode($payload, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION));
        $process->setTimeout((float) config('research_ml.timeout', 20));
        Log::debug('Local ML predictor types', ['types' => array_map('get_debug_type', $payload['predictors'] ?? [])]);
        try {
            $process->mustRun();
        } catch (ProcessFailedException $exception) {
            Log::warning('Local ML Python process failed', [
                'exit_code' => $process->getExitCode(),
                'stdout' => $this->safeStdout($process->getOutput()),
                'stderr' => $this->safeStderr($process->getErrorOutput()),
                'python_executable' => $python, 'model_path' => $model, 'working_directory' => $cwd,
            ]);
            throw $exception;
        }
        if (strlen($process->getOutput()) > 16384) {
            throw new \RuntimeException('Unexpected inference response size.');
        }
        return $process->getOutput();
    }

    private function absoluteFile(string $path): string
    {
        if ($path === '' || str_contains($path, "\0")) {
            throw new \RuntimeException('Local inference files unavailable.');
        }
        $absolute = preg_match('~^(?:[A-Za-z]:[\\\\/]|[\\\\/])~', $path) ? $path : base_path($path);
        $resolved = realpath($absolute);
        if ($resolved === false || ! is_file($resolved)) {
            throw new \RuntimeException('Local inference files unavailable.');
        }
        return $resolved;
    }

    private function safeStdout(string $output): array|string
    {
        if ($output === '') {
            return '';
        }
        $decoded = strlen($output) <= 16384 ? json_decode($output, true) : null;
        $decoded = is_array($decoded) ? $decoded : [];
        $codes = ['invalid_input', 'invalid_predictors', 'model_version_mismatch', 'untrusted_model_path',
            'model_integrity_error', 'model_contract_error', 'dependency_version_mismatch', 'invalid_model_output',
            'duplicate_input_key', 'invalid_arguments', 'input_too_large', 'inference_unavailable'];
        // Never log predictors_used, echoed values, arbitrary messages or raw non-JSON output.
        return ['status' => in_array($decoded['status'] ?? null, ['success', 'error', 'insufficient_data'], true) ? $decoded['status'] : 'redacted',
            'code' => in_array($decoded['code'] ?? null, $codes, true) ? $decoded['code'] : 'redacted',
            'other_output' => 'redacted', 'bytes' => strlen($output)];
    }

    private function safeStderr(string $output): string
    {
        if ($output === '') {
            return '';
        }
        preg_match_all('/\b(?:ModuleNotFoundError|ImportError|FileNotFoundError|PermissionError|RuntimeError|ValueError|TypeError|OSError)\b/', $output, $types);
        return 'Redacted stderr; bytes='.strlen($output).'; exception_types='.implode(',', array_unique($types[0]));
    }
}
