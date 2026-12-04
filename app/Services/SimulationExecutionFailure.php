<?php
namespace App\Services;

/** Browser-safe diagnostic; raw SQL, bindings and traces stay private. */
class SimulationExecutionFailure extends \RuntimeException
{
    public function __construct(public array $diagnostic)
    {
        parent::__construct('Run '.$diagnostic['run_id'].' | '.$diagnostic['stage'].' | '.$diagnostic['status'].': '.$diagnostic['description'].' '.$diagnostic['corrective_action']);
    }
    public static function description(\Throwable $error): array
    {
        if($error instanceof \Illuminate\Database\QueryException){
            $driver=strtolower((string)($error->errorInfo[2]??''));
            if(str_contains($driver,'locked')||str_contains($driver,'busy'))return ['code'=>'database_busy','description'=>'The isolated SQLite database was busy or locked.','corrective_action'=>'Close any database editor using this run, then retry as a new isolated run.'];
            if(str_contains($driver,'unable to open'))return ['code'=>'sqlite_cannot_open','description'=>'SQLite could not open a required database or temporary file.','corrective_action'=>'Check this run’s private temporary-directory diagnostic and storage permissions; do not switch to the genuine database.'];
            if(str_contains($driver,'readonly'))return ['code'=>'database_permissions','description'=>'The isolated SQLite database is read-only.','corrective_action'=>'Verify the local web/PHP account can write storage/app/simulation; do not change the genuine database connection.'];
            if(str_contains($driver,'foreign key'))return ['code'=>'foreign_key','description'=>'An isolated assessment relationship failed its foreign-key constraint.','corrective_action'=>'Review the private run diagnostic and preserve the failed database before retrying.'];
            if(str_contains($driver,'unique constraint'))return ['code'=>'duplicate_record','description'=>'A duplicate isolated record violated a uniqueness constraint.','corrective_action'=>'Use a new isolated run; do not delete genuine or historical records.'];
            if(str_contains($driver,'no such')||str_contains($driver,'has no column'))return ['code'=>'schema_mismatch','description'=>'The isolated database schema does not match the current simulation code.','corrective_action'=>'Review isolated migrations; do not migrate or switch the genuine database automatically.'];
            return ['code'=>'database_constraint','description'=>'SQLite rejected an isolated database operation.','corrective_action'=>'Review this run’s private database diagnostic before retrying.'];
        }
        return ['code'=>'execution_failed','description'=>'The isolated operation did not finish successfully.','corrective_action'=>'Review the private run diagnostic. Do not repeat attempts or overwrite an existing successful run.'];
    }
}
