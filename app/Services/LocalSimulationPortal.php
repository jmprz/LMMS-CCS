<?php
namespace App\Services;

use App\Models\{LearningTopic, ResearchExperiment};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Process;

/** The web request keeps its original connection. Only a fresh guarded PHP child uses SQLite. */
class LocalSimulationPortal
{
    public function guard(): void
    {
        abort_unless(app()->environment(['local','testing']),404);
        abort_unless(auth()->user()?->role==='admin',403);
        abort_unless(in_array(request()->server('REMOTE_ADDR'),['127.0.0.1','::1'],true),403);
        abort_if(config('research_simulation.enabled'),409,'Use the familiar administrator interface, not the inspection-only simulation site.');
        $c=config('database.connections.'.config('database.default'),[]);
        abort_if(!empty($c['url'])||!empty($c['read'])||!empty($c['write'])||(($c['driver']??'')==='mysql'&&!in_array($c['host']??null,['localhost','127.0.0.1'],true)),409,'A verified local reference connection is required.');
    }

    public function folder(string $run): string
    {
        if(!preg_match('/\Aweb-[a-z0-9-]{6,27}\z/',$run))throw new \RuntimeException('Invalid web simulation identifier.');
        $base=storage_path('app/simulation/ui');$path=$base.'/'.$run;
        if(is_link($base)||is_link($path))throw new \RuntimeException('Simulation directory aliases are forbidden.');
        if(is_dir($base)&&strcasecmp(str_replace('\\','/',realpath($base)),str_replace('\\','/',$base))!==0)throw new \RuntimeException('Ambiguous simulation directory.');
        return $path;
    }

    public function specification(array $input): array
    {
        $schedule=app(SimulationSchedule::class)->resolve($input,(int)$input['time_limit']);
        $fail=fn($m)=>throw ValidationException::withMessages(['simulation'=>$m]);
        $e=ResearchExperiment::with('groups.labSession')->findOrFail($input['experiment_id']);
        $groups=$e->groups->whereIn('id',$input['group_ids']);
        if($groups->count()!==2||$groups->pluck('group_type')->sort()->values()->all()!==['control','experimental'])$fail('Select the existing experimental and control reference groups from this experiment.');
        if($groups->contains(fn($g)=>!$g->labSession)||$groups->pluck('labSession.subject_name')->unique()->count()!==1)$fail('Both reference classes must have the same subject.');
        $subject=$groups->first()->labSession->subject_name;$scope=strtoupper(Str::slug($subject,'_'));
        $rows=$input['questions'];$allowNew=(bool)($input['allow_new_topics']??false);
        $exam=app(SimulationExamSpecification::class)->exam($rows,$input['topic_mode'],$input['ranges']??[]);
        $topicReferences=$this->resolveTopics($exam,$groups,$allowNew);
        if(count(array_unique($exam['topics']))>10)$fail('Use at most ten topics per simulation examination.');
        $counts=[];foreach($groups as $g){$n=$input['count_mode']==='reference'?DB::table('class_student as cs')->join('users as u','u.id','=','cs.user_id')->where('cs.lab_session_id',$g->lab_session_id)->where('u.role','student')->distinct()->count('u.id'):(int)$input[$g->group_type.'_count'];$rosterMode=($input['engine']??null)===RosterQuizSimulation::ENGINE;if($n<($rosterMode?1:2)||$n>($rosterMode?2000:100))$fail($rosterMode?'Choose non-empty classes with at most 2000 enrolled references each.':'Use 2-100 synthetic students per group.');$counts[$g->group_type]=$n;}
        $counts=['experimental'=>$counts['experimental'],'control'=>$counts['control']];
        $cfg=['web_spec'=>true,'topic_mode'=>$input['topic_mode'],'students_per_group'=>$counts,'year_level'=>(int)$groups->first()->labSession->year_level,
            'subject_name'=>$subject,'program'=>$groups->first()->labSession->program,'quiz_topic'=>'Simulation assessment','topic_references'=>$topicReferences,
            'experiment_title'=>$e->title,'experiment_description'=>$e->description,'reference_experiment_id'=>$e->id,
            'recommendation_threshold'=>(float)$e->weak_topic_threshold,'topic_threshold'=>(float)($e->personalization_policy['topic_threshold']??70),
            'seed'=>(int)$input['seed'],'time_limit'=>(int)$input['time_limit'],'purpose'=>$input['purpose'],
            'pretest_title'=>$input['pretest_title'],'posttest_title'=>$input['posttest_title'],
            'missing_scenarios'=>(bool)($input['missing_scenarios']??false),'engagement_scenarios'=>(bool)($input['engagement_scenarios']??false),
            ...$schedule];
        $ranges=[];foreach($exam['topics'] as $number=>$name)$ranges[$number.'-'.$number]=$name;
        $cfg['topic_ranges']=$ranges;
        $names=$exam['topics']?array_values(array_unique($exam['topics'])):['composite'];
        $keys=$groups->pluck('labSession.class_code')->map(fn($v)=>strtoupper(trim($v)))->push($scope)->unique()->all();
        $matches=DB::table('learning_resources as r')->join('learning_resource_topic as p','p.learning_resource_id','=','r.id')
            ->join('learning_topics as t','t.id','=','p.learning_topic_id')->where('r.status','approved')->whereIn('r.subject_key',$keys)
            ->whereIn('t.id',collect($topicReferences)->flatten()->filter()->unique()->values()->all())
            ->where(fn($q)=>$q->whereNull('r.program')->orWhere('r.program',$cfg['program']))->whereIn('t.name',$names)
            ->orderBy('r.id')->get(['r.id','r.title','r.type','r.content','r.subject_key','t.name as topic','t.id as topic_id']);
        $matches=$matches->filter(fn($r)=>$groups->contains(fn($g)=>(strtoupper(trim($r->subject_key))===$scope||strtoupper($g->labSession->class_code)===strtoupper(trim($r->subject_key)))&&($topicReferences[$r->topic][$g->lab_session_id]??null)==$r->topic_id))->values();
        $cfg['resources']=$matches->take(10)->map(function($r)use($groups,$scope,$topicReferences){
            $resourceKey=strtoupper(trim($r->subject_key));$allowed=$groups->filter(fn($g)=>($resourceKey===$scope||strtoupper($g->labSession->class_code)===$resourceKey)&&($topicReferences[$r->topic][$g->lab_session_id]??null)==$r->topic_id)->pluck('group_type')->values()->all();
            return ['title'=>$r->title,'type'=>$r->type,'content'=>$r->content,'url'=>$r->content,'topic'=>$r->topic,'allowed_groups'=>$allowed,'approved_for_simulation'=>true];
        })->all();
        $cfg['resource_coverage']=['source'=>'approved_subject_library','approved_topic_matches'=>$matches->count(),'copied_mappings'=>count($cfg['resources']),
            'topics_without_resources'=>array_values(array_diff($names,array_column($cfg['resources'],'topic'))),'omitted_over_limit'=>max(0,$matches->count()-10)];
        $cfg['profiles']=app(SimulationExamSpecification::class)->profiles($exam,$cfg);
        return ['exam'=>$exam,'configuration'=>$cfg,'reference'=>['experiment_id'=>$e->id,'subject'=>$subject,'group_ids'=>array_values($input['group_ids']),'counts'=>$counts],
            'warnings'=>['SIMULATION — NOT RESEARCH DATA. No real participants are copied.',$cfg['resources']?'Only approved subject/program/topic-matched resource metadata is copied; no source uploader accounts are copied.':'No approved resources match these subject topics. Weak topics will still be recorded; zero recommendations is a coverage limitation, not execution failure.','Existing per-student question/choice shuffling is retained; no new randomization policy.']];
    }

    /** Same-subject professor topics, plus the existing shared administrator catalog. */
    public function topicCompatible(LearningTopic $topic, \App\Models\LabSession $class): bool
    {
        $topic->loadMissing('creator');$admin=$topic->creator?->role==='admin';
        $scope=$topic->subject_key;
        // Legacy administrator topics were intentionally global; do not infer/rewrite a subject.
        if(($scope===null||$scope==='')&&$admin)return true;
        return $scope===strtoupper(Str::slug($class->subject_name,'_'))&&($admin||(int)$topic->created_by===(int)$class->faculty_id);
    }

    private function resolveTopics(array $exam, $groups, bool $allowNew): array
    {
        $out=[];$catalog=LearningTopic::with('creator')->whereIn('name',array_values($exam['topics']))->orderBy('id')->get();
        foreach(array_unique($exam['topics']) as $name){
            $explicit=collect($exam['topics'])->filter(fn($v)=>$v===$name)->keys()->map(fn($n)=>$exam['topic_ids'][$n]??null)->filter()->unique()->values();
            $fail=fn($message)=>throw ValidationException::withMessages(['examination'=>'Topic "'.$name.'": '.$message]);
            if($explicit->count()>1)$fail('conflicting explicit selections. Use one compatible topic per name.');
            $named=$catalog->where('name',$name);
            foreach($groups as $group){$class=$group->labSession;
                $valid=$named->filter(fn($t)=>$this->topicCompatible($t,$class));
                if($explicit->isNotEmpty()){
                    $valid=$valid->where('id',$explicit->first());
                    if($valid->isEmpty())$fail('selected record is unavailable, has a different name/subject, or is not owned by '.$class->class_code.'\'s professor or an authorized shared administrator. Choose a compatible existing topic; nothing was reassigned.');
                }elseif($valid->count()>1)$fail('multiple compatible records exist for '.$class->class_code.'. Select the exact existing topic from the topic selector.');
                if($valid->isEmpty()&&$named->isNotEmpty())$fail('no compatible record for '.$class->class_code.' (subject '.strtoupper(Str::slug($class->subject_name,'_')).'). Another professor/subject owns the matching name, or a professor topic has no verified scope. Select an authorized topic; no duplicate will be created.');
                if($valid->isEmpty()&&!$allowNew)$fail('no existing compatible topic. Choose an existing topic or explicitly allow simulation-only names.');
                $out[$name][$class->id]=$valid->first()?->id;
            }
        }
        return $out;
    }

    public function prepareForCreation(array $spec): array
    {
        $cfg=$spec['configuration'];
        // Old confirmed previews without a mode keep their original manual dates.
        $spec['configuration']=array_replace($cfg,app(SimulationSchedule::class)->resolve($cfg+['schedule_mode'=>'manual'],(int)$cfg['time_limit']));
        return $spec;
    }

    public function create(array $spec): string
    {
        $spec=$this->prepareForCreation($spec);
        $run='web-'.now()->format('YmdHis').'-'.bin2hex(random_bytes(4));$folder=$this->folder($run);
        if(!is_dir(dirname($folder)))mkdir(dirname($folder),0700,true);
        if(!mkdir($folder,0700))throw new \RuntimeException('Duplicate run or inaccessible private storage.');
        $spec['run_id']=$run;$spec['created_at']=now()->toIso8601String();
        $h=fopen($folder.'/specification.json','x');fwrite($h,json_encode($spec,JSON_THROW_ON_ERROR));fclose($h);
        $this->execute($run,'setup');return $run;
    }

    public function execute(string $run,string $action): void
    {
        $folder=$this->folder($run);
        if(!in_array($action,['setup','run','cleanup-preview','cleanup'],true)||!is_file($folder.'/specification.json'))throw new \RuntimeException('Unknown simulation action/run.');
        $lock=fopen($folder.'/operation.lock','c');if(!flock($lock,LOCK_EX|LOCK_NB)){fclose($lock);throw new \RuntimeException('This run is already processing.');}
        try{
            if(function_exists('set_time_limit')) @set_time_limit(330);
            // Apache/XAMPP can inherit a different, unusable Windows temp location.
            // SQLite also needs temporary files after the main DB has opened successfully.
            $runtime=[];
            foreach(['TEMP','TMP','TMPDIR','SQLITE_TMPDIR'] as $name){$value=getenv($name);$runtime[$name]=['path'=>$value?:null,'exists'=>$value?is_dir($value):false,'writable'=>$value?is_writable($value):false];}
            $temp=$folder.'/runtime-tmp';
            if(is_link($temp)||(!is_dir($temp)&&!mkdir($temp,0700)))throw new \RuntimeException('Cannot create this run’s private temporary directory.');
            $probe=$temp.'/probe-'.bin2hex(random_bytes(6));$handle=@fopen($probe,'x');
            if(!$handle)throw new \RuntimeException('This run’s private temporary directory is not writable by the local PHP account.');
            fwrite($handle,'simulation temporary-file check');fclose($handle);unlink($probe);
            file_put_contents($folder.'/runtime.json',json_encode(['inherited_temp'=>$runtime,'private_temp'=>$temp,'private_temp_writable'=>true],JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));
            $php=PHP_BINARY;
            if(PHP_SAPI!=='cli'){
                $php=null;
                foreach([PHP_BINDIR.'/php.exe',dirname(PHP_BINARY).'/php.exe',dirname(base_path(),2).'/php/php.exe',PHP_BINDIR.'/php'] as $candidate)if(is_file($candidate)){$php=realpath($candidate);break;}
                if(!$php)throw new \RuntimeException('Local PHP CLI executable was not found. Configure/install the matching local PHP runtime; no database operation started.');
            }
            $env=['APP_ENV'=>'local','APP_CONFIG_CACHE'=>storage_path('app/simulation/no-ui-config-cache.php'),
                'DB_CONNECTION'=>'sqlite','DB_DATABASE'=>str_replace('\\','/',storage_path('app/simulation/lmms_ccs_simulation_ui_'.$run.'.sqlite')),
                'DB_URL'=>'','LMMS_SIMULATION_ENABLED'=>'true','LMMS_SIMULATION_PASSWORD'=>bin2hex(random_bytes(20)),
                'APP_KEY'=>config('app.key'),'CACHE_STORE'=>'array','SESSION_DRIVER'=>'array','QUEUE_CONNECTION'=>'sync','MAIL_MAILER'=>'array',
                'RESEARCH_ML_ENABLED'=>'false','BCRYPT_ROUNDS'=>'4'];
            $env+=['TEMP'=>$temp,'TMP'=>$temp,'TMPDIR'=>$temp,'SQLITE_TMPDIR'=>$temp];
            $process=new Process([$php,'-d','sys_temp_dir='.$temp,'-d','log_errors=1','-d','error_log='.$folder.'/runtime-php.log',base_path('artisan'),'research:simulation-ui',$run,$action],base_path(),$env,null,300);
            // The worker publishes private JSON diagnostics. Avoid Symfony's separate
            // Windows output-temp files, which otherwise still use the parent's temp.
            $process->disableOutput();
            $process->run();
            if(!$process->isSuccessful()) {
                $diagnostic=is_file($folder.'/error.json')?json_decode(file_get_contents($folder.'/error.json'),true):[
                    'run_id'=>$run,'stage'=>'worker_startup','status'=>'failed','code'=>'worker_failed','description'=>'The local PHP worker exited before completing the run.','corrective_action'=>'Check the matching PHP CLI runtime and private run diagnostics.'];
                throw new SimulationExecutionFailure($diagnostic);
            }
        }catch(SimulationExecutionFailure $e){throw $e;
        }catch(\Throwable $e){
            $timedOut=$e instanceof \Symfony\Component\Process\Exception\ProcessTimedOutException;
            $diagnostic=['run_id'=>$run,'stage'=>'worker_runtime','status'=>'operation_failed',
                'code'=>$timedOut?'worker_timeout':'worker_startup',
                'description'=>$timedOut?'The isolated worker exceeded its execution time limit.':'The local worker could not start or prepare its private runtime.',
                'corrective_action'=>'Review private runtime diagnostics and the isolated run state before retrying. An interrupted operation may already have committed; do not repeat simulation blindly.'];
            file_put_contents($folder.'/error.json',json_encode($diagnostic,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));
            file_put_contents($folder.'/failure.json',json_encode(['action'=>$action,'exception_class'=>get_class($e),'at'=>now()->toIso8601String()],JSON_THROW_ON_ERROR));
            throw new SimulationExecutionFailure($diagnostic);
        }finally{flock($lock,LOCK_UN);fclose($lock);}
    }

    public function history(): array
    {
        $rows=[];foreach(glob(storage_path('app/simulation/ui/web-*/specification.json'))?:[] as $file){$folder=dirname($file);
            if(is_file($folder.'/state.json'))$r=json_decode(file_get_contents($folder.'/state.json'),true);
            elseif(is_file($folder.'/failure.json')){$spec=json_decode(file_get_contents($file),true);$r=['run_id'=>basename($folder),'state'=>'setup_failed','counts'=>$spec['configuration']['students_per_group']];}
            else continue;if(is_array($r))$rows[]=$r;
        }
        usort($rows,fn($a,$b)=>strcmp($b['run_id'],$a['run_id']));return $rows;
    }
}
