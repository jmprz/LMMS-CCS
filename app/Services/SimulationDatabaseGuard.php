<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Deny before connecting unless the effective target is an isolated SQLite file. */
class SimulationDatabaseGuard
{
    public function check(bool $initialize = false, bool $dryRun = false): string
    {
        if (! app()->environment(['local', 'testing']) || config('research_simulation.enabled') !== true || app()->configurationIsCached()) {
            throw new RuntimeException('Simulation requires local/testing, explicit LMMS_SIMULATION_ENABLED=true and uncached configuration.');
        }
        $config = config('database.connections.'.config('database.default'));
        if (! is_array($config) || ($config['driver'] ?? null) !== 'sqlite' || ! empty($config['url']) || ! empty($config['read']) || ! empty($config['write'])) {
            throw new RuntimeException('Only a dedicated simulation SQLite database is supported; research, production and network connections are rejected.');
        }
        $database = $config['database'] ?? '';
        if ($database === ':memory:' && app()->environment('testing')) {
            $this->verifySqlite();
            return $database;
        }
        $folder = storage_path('app/simulation');
        if (! is_string($database) || ! preg_match('/\Almms_ccs_simulation_[a-z0-9_-]+\.sqlite\z/', basename($database))) {
            throw new RuntimeException('Simulation filename must be lmms_ccs_simulation_<name>.sqlite under storage/app/simulation.');
        }
        if (! is_dir($folder) && $initialize && ! $dryRun) {
            mkdir($folder, 0700, true);
        }
        // Reject relative, aliased and symlinked targets before any connection.
        $expected = str_replace('\\', '/', $folder.'/'.basename($database));
        if (str_replace('\\', '/', $database) !== $expected || (file_exists($database) && is_link($database))) {
            throw new RuntimeException('Ambiguous simulation database path rejected.');
        }
        if (is_dir($folder) && strcasecmp(str_replace('\\', '/', realpath($folder)), str_replace('\\', '/', $folder)) !== 0) {
            throw new RuntimeException('Simulation directory aliases are not allowed.');
        }
        if (! file_exists($database)) {
            if ($initialize && ! $dryRun) {
                $handle = fopen($database, 'x');
                if (! $handle) throw new RuntimeException('Cannot create isolated simulation database.');
                fclose($handle);
            } elseif (! $initialize) {
                throw new RuntimeException('Initialize the isolated simulation database first.');
            } else {
                return $expected;
            }
        }
        $actual = DB::connection()->select('PRAGMA database_list')[0]->file ?? null;
        if (! $actual || strcasecmp(str_replace('\\', '/', $actual), str_replace('\\', '/', realpath($database))) !== 0) {
            throw new RuntimeException('Effective SQLite connection does not match the isolated simulation file.');
        }
        $this->verifySqlite();
        return $expected;
    }

    private function verifySqlite(): void
    {
        if (DB::connection()->getPdo()->getAttribute(\PDO::ATTR_DRIVER_NAME) !== 'sqlite'
            || (int) (DB::select('PRAGMA foreign_keys')[0]->foreign_keys ?? 0) !== 1) {
            throw new RuntimeException('Verified SQLite connection with foreign-key enforcement required.');
        }
    }
}
