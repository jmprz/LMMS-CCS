<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{LearningTopic,ResearchExperiment};
use App\Services\{DockerExamImporter,LocalSimulationPortal,RosterQuizSimulation};
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class LocalQuizSimulatorController extends Controller
{
    public function index(Request $request, LocalSimulationPortal $portal)
    {
        $portal->guard();
        $experiments=ResearchExperiment::with(['groups.labSession'=>fn($q)=>$q->withCount('students')])->latest()->get();
        $topics=LearningTopic::with('creator:id,role')->orderBy('name')->get(\Illuminate\Support\Facades\Schema::hasColumn('learning_topics','subject_key')?['id','name','subject_key','created_by']:['id','name','created_by']);
        return response()->view('admin.local-quiz-simulator.index',['experiments'=>$experiments,'topics'=>$topics,'history'=>array_merge(app(RosterQuizSimulation::class)->history(),$portal->history(),app(\App\Services\ArchivedSimulationReport::class)->history()),'preview'=>$request->session()->get('simulation_preview')])->header('Cache-Control','private, no-store');
    }
    public function import(Request $request, LocalSimulationPortal $portal, DockerExamImporter $parser)
    {
        $portal->guard();$request->validate(['examination'=>['required','file','mimes:txt','max:1024'],'points'=>['required','integer','between:1,100']]);
        try{$exam=$parser->parse($request->file('examination')->getRealPath(),$request->integer('points'),null);}
        catch(\InvalidArgumentException $e){throw ValidationException::withMessages(['examination'=>$e->getMessage()]);}
        $request->session()->put('simulation_upload_source',['filename'=>basename($request->file('examination')->getClientOriginalName()),'sha256'=>$exam['source_sha256'],'normalized_sha256'=>app(\App\Services\SimulationExamSpecification::class)->exam(array_map(fn($q)=>['text'=>$q['text'],'points'=>$q['points'],'type'=>'multiple','options'=>array_values($q['options']),'answers'=>[$q['answer']]],$exam['questions']),'quiz-level-composite')['content_sha256']]);
        return response()->json(['filename'=>basename($request->file('examination')->getClientOriginalName()),'question_count'=>$exam['question_count'],'choice_count'=>$exam['choice_count'],'correct_count'=>$exam['correct_count'],'total_points'=>$exam['total_points'],
            'source_sha256'=>$exam['source_sha256'],'warnings'=>['Preview only: no database records created. Answer keys remain administrator-only.'],
            'questions'=>array_map(fn($q)=>['text'=>$q['text'],'type'=>'multiple','points'=>$q['points'],'options'=>array_values($q['options']),'answers'=>[$q['answer']],'topic'=>''],$exam['questions'])])->header('Cache-Control','private, no-store');
    }
    public function preview(Request $request, LocalSimulationPortal $portal)
    {
        $portal->guard();
        // A new submission must never leave an older examination's confirmation usable.
        $request->session()->forget('simulation_preview');
        if (!$request->has('engine')) $request->merge(['engine'=>RosterQuizSimulation::ENGINE]);
        if ($request->input('engine') === RosterQuizSimulation::ENGINE) {
            // New file-only workflow always uses the enrolled roster and internal timing.
            $request->merge(['count_mode'=>'reference','experimental_count'=>2,'control_count'=>2,'schedule_mode'=>'automatic','allow_new_topics'=>1,
                'pretest_title'=>'Simulation Pre-test','posttest_title'=>'Simulation Post-test','time_limit'=>60]);
        }
        $input=$request->validate([
            'engine'=>'sometimes|in:roster-reference-v1,isolated-legacy-v1',
            'input_method'=>'required|in:manual,txt','experiment_id'=>'required|integer|exists:research_experiments,id','group_ids'=>'required|array|size:2','group_ids.*'=>'required|integer|distinct',
            'purpose'=>'required|in:pretest,posttest,both','pretest_title'=>'required|string|max:160','posttest_title'=>'required|string|max:160',
            'time_limit'=>'required|integer|between:1,240','seed'=>'required|integer|between:0,2147483647','count_mode'=>'required|in:reference,custom',
            'experimental_count'=>'required|integer|between:2,100','control_count'=>'required|integer|between:2,100',
            'topic_mode'=>'required|in:quiz-level-composite,question-level','payload'=>'required|string|max:500000',
            'allow_new_topics'=>'nullable|boolean','missing_scenarios'=>'nullable|boolean','engagement_scenarios'=>'nullable|boolean',
            'schedule_mode'=>'sometimes|in:automatic,manual',
            'pretest_opens_at'=>'exclude_unless:schedule_mode,manual|nullable','pretest_closes_at'=>'exclude_unless:schedule_mode,manual|nullable','posttest_opens_at'=>'exclude_unless:schedule_mode,manual|nullable','posttest_closes_at'=>'exclude_unless:schedule_mode,manual|nullable',
        ]);
        try{$payload=json_decode($input['payload'],true,32,JSON_THROW_ON_ERROR);}catch(\Throwable){throw ValidationException::withMessages(['payload'=>'Invalid examination JSON.']);}
        if(!is_array($payload)||!is_array($payload['questions']??null)||!is_array($payload['ranges']??[]))throw ValidationException::withMessages(['payload'=>'An examination and valid ranges are required.']);
        $spec=$portal->specification($input+['questions'=>$payload['questions'],'ranges'=>$payload['ranges']??[]]);
        if (($input['engine']??null) === RosterQuizSimulation::ENGINE) {
            $spec=app(RosterQuizSimulation::class)->bind($spec);
            $spec['warnings']=['SIMULATION — NOT RESEARCH DATA. Existing enrolled students are references only. No accounts, classes, assessments, consent or recommendations are written.',
                'Responses and resource engagement are hypothetical. Research consent is not inferred from enrollment.'];
        }
        $spec['upload_source']=$input['input_method']==='txt'?$request->session()->get('simulation_upload_source'):null;
        if($input['input_method']==='txt'&&!$spec['upload_source'])throw ValidationException::withMessages(['examination'=>'Validate the TXT upload before generating its preview.']);
        if($spec['upload_source']){$spec['upload_source']['admin_edited']=$spec['upload_source']['normalized_sha256']!==$spec['exam']['content_sha256'];$spec['exam']['source_sha256']=$spec['upload_source']['sha256'];}
        $token=bin2hex(random_bytes(24));$request->session()->put('simulation_preview',['token'=>$token,'specification'=>$spec]);
        return redirect()->route('admin.local-quiz-simulator.index')->withInput($request->except(['payload','_token']))->with('success','Preview validated. Review the examination and selected roster before running.');
    }
    public function store(Request $request,LocalSimulationPortal $portal)
    {
        $portal->guard();$request->validate(['confirmation'=>'accepted','token'=>'required|string']);$preview=$request->session()->get('simulation_preview');
        abort_unless($preview&&hash_equals($preview['token'],$request->input('token')),409,'Preview expired or already used.');
        if (($preview['specification']['engine']??null) === RosterQuizSimulation::ENGINE) {
            try { $run=app(RosterQuizSimulation::class)->run($preview['specification']); }
            catch(ValidationException $e){throw $e;}
            catch(\RuntimeException $e){return back()->withErrors(['simulation'=>$e->getMessage()]);}
            $request->session()->forget('simulation_preview');
            return redirect()->route('admin.local-quiz-simulator.results',$run)->with('success','Simulation completed. Genuine student records are unchanged.');
        }
        $spec=$portal->prepareForCreation($preview['specification']);
        $request->session()->forget('simulation_preview');
        try{$run=$portal->create($spec);}catch(\App\Services\SimulationExecutionFailure $e){
            $request->session()->put('simulation_preview',['token'=>bin2hex(random_bytes(24)),'specification'=>$spec]);
            return redirect()->route('admin.local-quiz-simulator.results',$e->diagnostic['run_id'])->withErrors(['simulation'=>$e->getMessage()]);
        }catch(\RuntimeException $e){return back()->withErrors(['simulation'=>$e->getMessage()]);}
        return redirect()->route('admin.local-quiz-simulator.results',$run)->with('success','Isolated draft assessments created. No attempts generated.');
    }
    public function simulate(Request $request,LocalSimulationPortal $portal,string $run='')
    {
        $portal->guard();abort_if(!$run,409,'Legacy simulation against enrolled genuine users is disabled. Use an isolated run.');
        $request->validate(['confirmation'=>'accepted']);$folder=$portal->folder($run);$state=$this->state($folder);
        abort_unless($state['state']==='prepared'&&$state['purpose']==='both',409,'Only a prepared paired pre/post run can simulate.');
        try{$portal->execute($run,'run');}catch(\RuntimeException $e){return back()->withErrors(['simulation'=>$e->getMessage()]);}
        return redirect()->route('admin.local-quiz-simulator.results',$run);
    }
    public function results(LocalSimulationPortal $portal,string $run)
    {
        if(str_starts_with($run,'roster-')){
            $portal->guard();$service=app(RosterQuizSimulation::class);$folder=$service->folder($run);abort_unless(is_file($folder.'/state.json'),404);
            $state=json_decode(file_get_contents($folder.'/state.json'),true,512,JSON_THROW_ON_ERROR);
            $analytics=json_decode(file_get_contents($folder.'/analytics.json'),true,512,JSON_THROW_ON_ERROR);
            $identities=$state['state']==='cleaned'?[]:$service->identities($run);
            return response()->view('admin.local-quiz-simulator.roster-results',compact('run','state','analytics','identities'))->header('Cache-Control','private, no-store');
        }
        $portal->guard();$folder=$portal->folder($run);$state=$this->state($folder);
        if(is_file($folder.'/failure.json'))$state['last_operation_failed']=true;
        $spec=json_decode(file_get_contents($folder.'/specification.json'),true,512,JSON_THROW_ON_ERROR);
        $schedule=array_intersect_key($spec['configuration'],array_flip(['schedule_mode','schedule_timezone',...\App\Services\SimulationSchedule::FIELDS]));
        $file=$folder.(is_file($folder.'/analytics.simulated.json')?'/analytics.simulated.json':'/analytics.prepared.json');
        $analytics=is_file($file)?json_decode(file_get_contents($file),true,512,JSON_THROW_ON_ERROR):null;
        $diagnostic=is_file($folder.'/error.json')?json_decode(file_get_contents($folder.'/error.json'),true):null;
        if(!$diagnostic&&!empty($state['last_operation_failed']))$diagnostic=['run_id'=>$run,'stage'=>'previous_execution','status'=>$state['state'],'description'=>'The previous worker did not record a detailed safe diagnostic.','corrective_action'=>'Review the private run diagnostic, then restore the configuration for a new isolated run.'];
        return response()->view('admin.local-quiz-simulator.results',compact('state','analytics','run','schedule','diagnostic'))->header('Cache-Control','private, no-store');
    }
    public function export(LocalSimulationPortal $portal,string $run)
    {
        if(str_starts_with($run,'roster-')){
            $portal->guard();$folder=app(RosterQuizSimulation::class)->folder($run);abort_unless(is_file($folder.'/state.json'),404);
            // ZIP lives inside the run; no system temp or SQLite worker is needed.
            $zip=new \ZipArchive;$file=$folder.'/statistics.zip';
            if(!is_file($file)){
                $handle=fopen($folder.'/export.lock','c');abort_unless($handle&&flock($handle,LOCK_EX),409);
                try{if(!is_file($file)){
                    if($zip->open($file.'.tmp',\ZipArchive::CREATE|\ZipArchive::OVERWRITE)!==true)abort(500,'Cannot prepare simulation export.');
                    foreach(['participant_scores.csv','assessment_scores_long.csv','item_responses.csv','topic_scores.csv','recommendation_engagement.csv','group_summary.csv','participation_status.csv','data_dictionary.csv','metadata.json'] as $name)$zip->addFile($folder.'/'.$name,$name);
                    $zip->close();rename($file.'.tmp',$file);
                }}finally{flock($handle,LOCK_UN);fclose($handle);}
            }
            return response()->download($file,'SIMULATION-'.$run.'-statistics.zip',['Cache-Control'=>'private, no-store']);
        }
        $portal->guard();$folder=$portal->folder($run);$this->state($folder);$file=$folder.(is_file($folder.'/statistics.simulated.zip')?'/statistics.simulated.zip':'/statistics.prepared.zip');abort_unless(is_file($file),404);
        return response()->download($file,'SIMULATION-'.$run.'-statistics.zip',['Cache-Control'=>'private, no-store']);
    }
    public function archive(LocalSimulationPortal $portal,string $archive)
    {
        $portal->guard();$analytics=app(\App\Services\ArchivedSimulationReport::class)->read($archive);
        $state=['state'=>'archived','question_count'=>'Historical','counts'=>array_column($analytics['group_summary'],'assigned'),'purpose'=>'saved evidence'];$run=$archive;
        $exportUrl=route('admin.local-quiz-simulator.archive-export',$archive);
        return response()->view('admin.local-quiz-simulator.results',compact('state','analytics','run','exportUrl'))->header('Cache-Control','private, no-store');
    }
    public function archiveExport(LocalSimulationPortal $portal,string $archive)
    {
        $portal->guard();$service=app(\App\Services\ArchivedSimulationReport::class);$service->read($archive);$folder=$service->folder($archive);
        $tmp=tempnam(sys_get_temp_dir(),'lmms-archive-');$zip=new \ZipArchive;if($zip->open($tmp,\ZipArchive::OVERWRITE)!==true){@unlink($tmp);abort(500);}
        foreach([...$service::TABLES,'metadata'] as $name){$file=$name.($name==='metadata'?'.json':'.csv');$zip->addFile($folder.'/'.$file,$file);}$zip->close();
        return response()->download($tmp,'SIMULATION-'.$archive.'.zip',['Cache-Control'=>'private, no-store'])->deleteFileAfterSend(true);
    }
    public function restore(Request $request,LocalSimulationPortal $portal,string $run)
    {
        $portal->guard();$folder=$portal->folder($run);$state=$this->state($folder);
        abort_unless(in_array($state['state'],['setup_failed','prepared'],true)&&is_file($folder.'/failure.json'),409,'Only a failed run may be restored for review.');
        $spec=json_decode(file_get_contents($folder.'/specification.json'),true,512,JSON_THROW_ON_ERROR);$cfg=$spec['configuration'];
        $input=['experiment_id'=>$spec['reference']['experiment_id'],'group_ids'=>$spec['reference']['group_ids'],'input_method'=>empty($spec['upload_source'])?'manual':'txt',
            'topic_mode'=>$cfg['topic_mode'],'schedule_mode'=>$cfg['schedule_mode']??'manual','count_mode'=>'custom','experimental_count'=>$cfg['students_per_group']['experimental'],'control_count'=>$cfg['students_per_group']['control'],
            'purpose'=>$cfg['purpose'],'time_limit'=>$cfg['time_limit'],'seed'=>$cfg['seed'],'pretest_title'=>$cfg['pretest_title'],'posttest_title'=>$cfg['posttest_title'],
            'missing_scenarios'=>$cfg['missing_scenarios']?1:0,'engagement_scenarios'=>$cfg['engagement_scenarios']?1:0];
        foreach(\App\Services\SimulationSchedule::FIELDS as $field)$input[$field]=\Illuminate\Support\Carbon::parse($cfg[$field])->format('Y-m-d\TH:i');
        $input['payload']=json_encode(['questions'=>array_map(fn($q)=>[...$q,'options'=>array_values($q['options']),'topic'=>$spec['exam']['topics'][$q['number']]??''],$spec['exam']['questions']),'ranges'=>[]],JSON_THROW_ON_ERROR);
        $request->session()->forget('simulation_preview');
        if(!empty($spec['upload_source']))$request->session()->put('simulation_upload_source',$spec['upload_source']);
        return redirect()->route('admin.local-quiz-simulator.index')->withInput($input)->with('success','Saved configuration restored. Review topic/resource coverage and preview a new isolated run; the failed run is preserved.');
    }
    public function cleanupPreview(Request $request,LocalSimulationPortal $portal,string $run)
    {
        if(str_starts_with($run,'roster-')){
            $portal->guard();$folder=app(RosterQuizSimulation::class)->folder($run);abort_unless(is_file($folder.'/state.json'),404);
            $request->session()->put('cleanup_'.$run,true);
            return back()->with('cleanup_preview',['operation'=>'Remove this run\'s private roster linkage only. Pseudonymous simulation reports and all genuine records are retained.']);
        }
        $portal->guard();$folder=$portal->folder($run);$this->state($folder);$portal->execute($run,'cleanup-preview');
        $preview=json_decode(file_get_contents($folder.'/cleanup-preview.json'),true,512,JSON_THROW_ON_ERROR);$request->session()->put('cleanup_'.$run,hash('sha256',json_encode($preview)));
        return back()->with('cleanup_preview',$preview);
    }
    public function cleanup(Request $request,LocalSimulationPortal $portal,string $run)
    {
        if(str_starts_with($run,'roster-')){
            $portal->guard();$request->validate(['confirmation'=>'accepted','run_confirmation'=>'required|string']);
            abort_unless($request->input('run_confirmation')===$run&&$request->session()->pull('cleanup_'.$run),409,'Preview cleanup and enter the exact run identifier first.');
            app(RosterQuizSimulation::class)->clean($run);
            return redirect()->route('admin.local-quiz-simulator.results',$run)->with('success','Private roster linkage removed. Pseudonymous simulated reports retained.');
        }
        $portal->guard();$request->validate(['confirmation'=>'accepted','run_confirmation'=>'required|string']);abort_unless($request->input('run_confirmation')===$run&&$request->session()->pull('cleanup_'.$run),409,'Preview cleanup and enter the exact run identifier first.');
        $portal->execute($run,'cleanup');return redirect()->route('admin.local-quiz-simulator.index')->with('success','Only the selected synthetic run was cleaned. Its statistical report remains in history.');
    }
    public function reset(Request $request,LocalSimulationPortal $portal){$portal->guard();abort(409,'Legacy reset is disabled. Use run-specific cleanup with preview.');}
    private function state(string $folder): array {
        if(is_file($folder.'/state.json'))return json_decode(file_get_contents($folder.'/state.json'),true,512,JSON_THROW_ON_ERROR);
        abort_unless(is_file($folder.'/failure.json')&&is_file($folder.'/specification.json'),404);
        $spec=json_decode(file_get_contents($folder.'/specification.json'),true,512,JSON_THROW_ON_ERROR);
        return ['run_id'=>basename($folder),'state'=>'setup_failed','purpose'=>$spec['configuration']['purpose'],'question_count'=>$spec['exam']['question_count'],'counts'=>$spec['configuration']['students_per_group']];
    }
}
