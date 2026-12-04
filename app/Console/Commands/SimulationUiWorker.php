<?php
namespace App\Console\Commands;

use App\Models\ResearchExperiment;
use App\Services\{DockerExperimentSimulation, ExperimentAnalyticsService, LocalSimulationPortal, SimulationDatabaseGuard};
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SimulationUiWorker extends Command
{
    protected $signature='research:simulation-ui {run} {action}';
    protected $description='Guarded isolated simulation worker for the local administrator UI';

    public function handle(DockerExperimentSimulation $simulation,LocalSimulationPortal $portal,ExperimentAnalyticsService $analytics): int
    {
        $run=$this->argument('run');$action=$this->argument('action');$folder=$portal->folder($run);
        if(!in_array($action,['setup','run','cleanup-preview','cleanup'],true)||!is_file($folder.'/specification.json'))return self::FAILURE;
        $expected=str_replace('\\','/',storage_path('app/simulation/lmms_ccs_simulation_ui_'.$run.'.sqlite'));
        if(config('database.connections.sqlite.database')!==$expected||config('database.default')!=='sqlite')return self::FAILURE;
        $spec=json_decode(file_get_contents($folder.'/specification.json'),true,512,JSON_THROW_ON_ERROR);
        if(($spec['run_id']??null)!==$run)return self::FAILURE;
        $stage='isolation_check';
        try{
            app(SimulationDatabaseGuard::class)->check($action==='setup');
            if($action==='setup'){$stage='database_initialization';$simulation->initialize(false);$stage='assessment_setup';$result=$simulation->setup($run,$spec['exam'],$spec['configuration'],false);}
            elseif($action==='run'){$stage='synthetic_simulation';$result=$simulation->simulate($run,false);}
            else {$stage='cleanup';$result=$simulation->cleanup($run,$action==='cleanup-preview');}
            if($action==='cleanup-preview'){$this->save($folder.'/cleanup-preview.json',$result);return self::SUCCESS;}
            if($action!=='cleanup'){
                $stage='analytics';
                $row=DB::table(DockerExperimentSimulation::TABLE)->where('run_id',$run)->first();$payload=json_decode($row->payload,true,512,JSON_THROW_ON_ERROR);
                $data=$analytics->build(ResearchExperiment::findOrFail($payload['ids']['experiment']));
                $data['metadata']['web_input_source']=($spec['upload_source']??null)?array_intersect_key($spec['upload_source'],array_flip(['sha256','normalized_sha256','admin_edited'])):['method'=>'manual'];
                $data['metadata']['simulation_schedule']=['clock'=>'isolated_virtual_replay','mode'=>$spec['configuration']['schedule_mode']??'manual','timezone'=>config('app.timezone'),...array_intersect_key($spec['configuration'],array_flip(\App\Services\SimulationSchedule::FIELDS))];
                $data['metadata']['resource_coverage']=$spec['configuration']['resource_coverage']??['source'=>'historical_simulation_configuration'];
                $version=$action==='setup'?'prepared':'simulated';
                $this->save($folder.'/analytics.'.$version.'.json',$data);
                $stage='statistical_export';
                $zip=new \ZipArchive;$tmp=$folder.'/statistics.'.$version.'.tmp.zip';
                if($zip->open($tmp,\ZipArchive::CREATE|\ZipArchive::OVERWRITE)!==true)throw new \RuntimeException('Cannot prepare private statistical export.');
                foreach($analytics->files($data) as $name=>$content)$zip->addFromString($name,$content);
                $zip->close();rename($tmp,$folder.'/statistics.'.$version.'.zip');
            }
            $stage='report_state';
            $this->save($folder.'/state.json',['run_id'=>$run,'state'=>match($action){'setup'=>'prepared','run'=>'simulated','cleanup'=>'cleaned'},
                'data_origin'=>'simulation','created_at'=>$spec['created_at'],'updated_at'=>now()->toIso8601String(),'purpose'=>$spec['configuration']['purpose'],
                'question_count'=>$spec['exam']['question_count'],'counts'=>$spec['configuration']['students_per_group'],'result'=>$result]);
            return self::SUCCESS;
        }catch(\Throwable $e){
            $safe=\App\Services\SimulationExecutionFailure::description($e);
            $stored='not_created';
            if($stage!=='isolation_check')try{$stored=DB::table(DockerExperimentSimulation::TABLE)->where('run_id',$run)->value('state')??'not_created';}catch(\Throwable){}
            if($stored==='simulated'){$safe['corrective_action']='The synthetic attempts are already stored. Do not rerun simulation. Review the private diagnostic and regenerate reports only.';}
            $diagnostic=['stored_run_state'=>$stored,'run_id'=>$run,'stage'=>$stage,'status'=>$stored==='simulated'?'report_failed':($action==='setup'?'setup_failed':'operation_failed'),...$safe,'action'=>$action,'at'=>now()->toIso8601String()];
            $this->save($folder.'/error.json',$diagnostic);
            if(!is_file($folder.'/state.json'))$this->save($folder.'/state.json',['run_id'=>$run,'state'=>'setup_failed','data_origin'=>'simulation','purpose'=>$spec['configuration']['purpose'],'question_count'=>$spec['exam']['question_count'],'counts'=>$spec['configuration']['students_per_group'],'created_at'=>$spec['created_at'],'diagnostic'=>$diagnostic]);
            // Private diagnostics omit bindings, SQL values and request payloads.
            $this->save($folder.'/diagnostic.json',[
                'exception_class'=>get_class($e),
                'driver_error'=>$e instanceof \Illuminate\Database\QueryException ? ($e->errorInfo[2]??null) : null,
                'frames'=>array_map(fn($frame)=>array_intersect_key($frame,array_flip(['file','line','class','function'])),array_slice($e->getTrace(),0,18)),
            ]);
            $this->save($folder.'/failure.json',['action'=>$action,'exception_class'=>get_class($e),'safe_reason'=>in_array(get_class($e),[\RuntimeException::class,\ErrorException::class],true)?$e->getMessage():'See isolated diagnostics','at'=>now()->toIso8601String()]);
            $this->error('Isolated operation failed ('.class_basename($e).').');return self::FAILURE;
        }
    }
    private function save(string $path,array $value): void
    {
        file_put_contents($path.'.tmp',json_encode($value,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));rename($path.'.tmp',$path);
    }
}
