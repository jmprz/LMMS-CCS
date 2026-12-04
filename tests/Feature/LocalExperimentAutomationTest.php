<?php
namespace Tests\Feature;

use App\Models\{User,LabSession,ResearchExperiment,ResearchGroup};
use App\Services\{LocalSimulationPortal,SimulationExamSpecification,LocalRiskPythonRunner};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LocalExperimentAutomationTest extends TestCase
{
    use RefreshDatabase;
    private array $runs=[];
    public function test_setup_failure_has_safe_diagnostics_and_restores_configuration_without_source_writes():void{
        $input=$this->input();$this->post(route('admin.local-quiz-simulator.preview'),$input)->assertRedirect();$preview=session('simulation_preview');
        $preview['specification']['exam']['questions'][0]['text']=null;$this->withSession(['simulation_preview'=>$preview]);
        $response=$this->post(route('admin.local-quiz-simulator.store'),['token'=>$preview['token'],'confirmation'=>1])->assertRedirect();
        $run=basename($response->headers->get('Location'));$this->runs[]=$run;$folder=app(LocalSimulationPortal::class)->folder($run);
        $error=json_decode(file_get_contents($folder.'/error.json'),true);$this->assertSame('assessment_setup',$error['stage']);$this->assertSame('setup_failed',$error['status']);
        $hash=hash_file('sha256',$folder.'/specification.json');
        $this->get(route('admin.local-quiz-simulator.results',$run))->assertOk()->assertSee($run)->assertSee('assessment_setup')->assertSee('No completed analytics snapshot')->assertDontSee('SQLSTATE')->assertDontSee('Stack trace');
        $this->post(route('admin.local-quiz-simulator.restore',$run))->assertRedirect();$restored=json_decode(session()->getOldInput('payload'),true);
        $this->assertNull($restored['questions'][0]['text']);$this->assertSame($input['group_ids'],session()->getOldInput('group_ids'));
        $this->assertSame($hash,hash_file('sha256',$folder.'/specification.json'));$this->assertSame(0,DB::table('quizzes')->count());
    }
    public function test_child_uses_private_writable_temp_even_when_inherited_windows_temp_is_invalid():void{
        $old=[];foreach(['TEMP','TMP','TMPDIR','SQLITE_TMPDIR'] as $name){$old[$name]=getenv($name);putenv($name.'=Z:\\lmms-nonexistent-temp');}
        try{
            $run=$this->create($this->input());$folder=app(LocalSimulationPortal::class)->folder($run);
            $this->post(route('admin.local-quiz-simulator.run',$run),['confirmation'=>1])->assertRedirect()->assertSessionHasNoErrors();
            $this->assertSame('simulated',json_decode(file_get_contents($folder.'/state.json'),true)['state']);
            $runtime=json_decode(file_get_contents($folder.'/runtime.json'),true);$this->assertTrue($runtime['private_temp_writable']);
            $this->assertFalse($runtime['inherited_temp']['TEMP']['exists']);$this->assertDirectoryExists($runtime['private_temp']);
        }finally{foreach($old as $name=>$value)putenv($value===false?$name:$name.'='.$value);}
    }
    protected function setUp():void{
        parent::setUp();$this->withServerVariables(['REMOTE_ADDR'=>'127.0.0.1']);config(['research_simulation.enabled'=>false]);
        $this->mock(LocalRiskPythonRunner::class)->shouldNotReceive('run');
        $this->actingAs(User::factory()->create(['role'=>'admin','is_activated'=>true]));
    }
    private function input(string $purpose='both'):array{
        $prof=User::factory()->create(['role'=>'professor']);$e=ResearchExperiment::create(['title'=>'Reference study','description'=>'Keep unchanged','status'=>'draft','weak_topic_threshold'=>70,'created_by'=>$prof->id]);$ids=[];
        foreach(['experimental','control'] as $g){$c=LabSession::create(['class_code'=>'REF-'.$g,'subject_name'=>'Systems Administration and Maintenance','faculty_id'=>$prof->id,'program'=>'BSIT','year_level'=>4,'section'=>$g,'is_active'=>true]);$group=ResearchGroup::create(['research_experiment_id'=>$e->id,'lab_session_id'=>$c->id,'group_type'=>$g,'recommendations_enabled'=>$g==='experimental']);$ids[]=$group->id;}
        foreach(['Topic A','Topic B'] as $name){$topic=\App\Models\LearningTopic::create(['name'=>$name,'slug'=>\Illuminate\Support\Str::slug($name),'created_by'=>$prof->id,'subject_key'=>'SYSTEMS_ADMINISTRATION_AND_MAINTENANCE']);
            $resource=\App\Models\LearningResource::create(['title'=>'Approved '.$name,'type'=>'url','content'=>'https://example.invalid/approved','subject_key'=>'SYSTEMS_ADMINISTRATION_AND_MAINTENANCE','program'=>'BSIT','status'=>'approved','uploaded_by'=>$prof->id]);$resource->learningTopics()->attach($topic->id);}
        $qs=[];for($i=1;$i<=6;$i++)$qs[]=['text'=>'Question '.$i,'points'=>2,'type'=>'multiple','options'=>['One '.$i,'Two '.$i,'Three '.$i,'Four '.$i],'answers'=>['A'],'topic'=>$i<=3?'Topic A':'Topic B'];
        $qs[0]=['text'=>'True or false?','type'=>'true_false','points'=>3,'options'=>['True','False'],'answers'=>['B'],'topic'=>'Topic A'];
        $qs[1]=['text'=>'Select both correct choices','type'=>'select_all','points'=>2,'options'=>['Yes one','Yes two','No'],'answers'=>['A','B'],'topic'=>'Topic A'];
        return ['engine'=>'isolated-legacy-v1','input_method'=>'manual','experiment_id'=>$e->id,'group_ids'=>$ids,'purpose'=>$purpose,'pretest_title'=>'Imported Pre','posttest_title'=>'Imported Post','seed'=>42,'time_limit'=>60,'count_mode'=>'custom','experimental_count'=>4,'control_count'=>4,'topic_mode'=>'question-level','allow_new_topics'=>1,'missing_scenarios'=>1,'engagement_scenarios'=>1,
            'pretest_opens_at'=>now()->addDays(7)->toIso8601String(),'pretest_closes_at'=>now()->addDays(7)->addHour()->toIso8601String(),'posttest_opens_at'=>now()->addDays(7)->addHours(2)->toIso8601String(),'posttest_closes_at'=>now()->addDays(7)->addHours(3)->toIso8601String(),
            'payload'=>json_encode(['questions'=>$qs,'ranges'=>[]])];
    }
    private function create(array $input):string{
        $this->post(route('admin.local-quiz-simulator.preview'),$input)->assertRedirect();
        $preview=session('simulation_preview');$this->assertNotNull($preview);
        $response=$this->post(route('admin.local-quiz-simulator.store'),['token'=>$preview['token'],'confirmation'=>1]);
        $this->assertFalse(session()->has('errors'),json_encode(session('errors')?->all()));
        $run=basename($response->headers->get('Location'));$this->assertStringStartsWith('web-',$run);$this->runs[]=$run;return $run;
    }
    protected function tearDown():void{
        try {foreach($this->runs as $run){$folder=app(LocalSimulationPortal::class)->folder($run);if(is_file($folder.'/state.json')&&!in_array(json_decode(file_get_contents($folder.'/state.json'),true)['state'],['cleaned','setup_failed']))app(LocalSimulationPortal::class)->execute($run,'cleanup');
            foreach(glob($folder.'/*')?:[] as $f)if(is_file($f))unlink($f);if(is_dir($folder.'/runtime-tmp')&&!glob($folder.'/runtime-tmp/*'))@rmdir($folder.'/runtime-tmp');/* Windows may defer deletion of recently downloaded ZIP handles; empty private directories are harmless. */
            $db=storage_path('app/simulation/lmms_ccs_simulation_ui_'.$run.'.sqlite');if(is_file($db))unlink($db);
        }}finally{parent::tearDown();}
    }
    public function test_generic_txt_preview_is_private_authorized_and_creates_no_database_rows():void{
        $text="1. First?\r\nA. Yes\r\nB. No\r\nC. Other\r\nD. None\r\n2. Second?\r\nA. A2\r\nB. B2\r\nC. C2\r\nD. D2\r\n| No | Answer | No | Answer |\r\n| --- | --- | --- | --- |\r\n| 1 | A | 2 | D |\r\n";
        DB::enableQueryLog();DB::flushQueryLog();
        $r=$this->postJson(route('admin.local-quiz-simulator.import'),['examination'=>UploadedFile::fake()->createWithContent('exam.txt',$text),'points'=>2])->assertOk()->assertJsonPath('question_count',2)->assertJsonPath('choice_count',8)->assertJsonPath('total_points',4)->assertJsonPath('questions.1.answers.0','D');
        foreach(DB::getQueryLog() as $q)$this->assertDoesNotMatchRegularExpression('/^\s*(insert|update|delete)\b/i',$q['query']);DB::disableQueryLog();
        $this->postJson(route('admin.local-quiz-simulator.import'),['examination'=>UploadedFile::fake()->createWithContent('bad.txt',str_replace('| 2 | D |','| 2 | Z |',$text)),'points'=>1])->assertStatus(422);
        $this->actingAs(User::factory()->create(['role'=>'student']))->postJson(route('admin.local-quiz-simulator.import'),['examination'=>UploadedFile::fake()->createWithContent('exam.txt',$text),'points'=>1])->assertForbidden();
    }
    public function test_paired_drafts_simulation_exports_and_cleanup_never_write_reference_database():void{
        $input=$this->input();$snapshot=ResearchExperiment::first()->getRawOriginal();$originalConfig=config('database.default');
        $run=$this->create($input);$folder=app(LocalSimulationPortal::class)->folder($run);
        $state=json_decode(file_get_contents($folder.'/state.json'),true);$this->assertSame(4,$state['result']['assessments']);$this->assertSame('prepared',$state['state']);
        $spec=json_decode(file_get_contents($folder.'/specification.json'),true);
        $this->assertSame('automatic',$spec['configuration']['schedule_mode']);
        $this->assertTrue(\Illuminate\Support\Carbon::parse($spec['configuration']['pretest_opens_at'])->gt(now()));
        $this->assertSame(0,DB::table('quizzes')->count());$this->assertSame(0,DB::table('quiz_attempts')->count());
        $this->post(route('admin.local-quiz-simulator.run',$run),['confirmation'=>1])->assertRedirect();
        $state=json_decode(file_get_contents($folder.'/state.json'),true);$this->assertSame('simulated',$state['state'], is_file($folder.'/failure.json')?file_get_contents($folder.'/failure.json'):json_encode(session('errors')?->all()));$this->assertSame(16,$state['result']['attempts']);
        $this->assertTrue(\Illuminate\Support\Carbon::parse($spec['configuration']['pretest_opens_at'])->gt(now()),'Simulation executes without waiting for its future opening.');
        $data=json_decode(file_get_contents($folder.'/analytics.simulated.json'),true);
        $this->assertSame('isolated_virtual_replay',$data['metadata']['simulation_schedule']['clock']);
        $this->assertSame('automatic',$data['metadata']['simulation_schedule']['mode']);
        $participants=collect($data['participant_scores'])->keyBy('participant_id');
        foreach($data['participant_scores'] as $row)if($row['matched_pair']){
            $this->assertTrue(\Illuminate\Support\Carbon::parse($row['posttest_completed_at'])->gt($row['pretest_completed_at']));
        }
        foreach($data['recommendation_engagement'] as $engagement)if($engagement['opened_at']){
            $row=$participants[$engagement['participant_id']];
            $this->assertTrue(\Illuminate\Support\Carbon::parse($engagement['opened_at'])->gte($row['pretest_completed_at']));
            $this->assertTrue(\Illuminate\Support\Carbon::parse($engagement['closed_at'])->gte($engagement['opened_at']));
            if($engagement['before_individual_posttest_completion'])$this->assertTrue(\Illuminate\Support\Carbon::parse($engagement['closed_at'])->lte($row['posttest_completed_at']));
            if($engagement['after_individual_posttest_completion'])$this->assertTrue(\Illuminate\Support\Carbon::parse($engagement['opened_at'])->gte($row['posttest_completed_at']));
        }
        $this->get(route('admin.local-quiz-simulator.results',$run))->assertOk()->assertSee('SIMULATION')->assertSee('Assessment & Intervention Analytics',false);
        $this->get(route('admin.local-quiz-simulator.export',$run))->assertOk();$z=new \ZipArchive;$z->open($folder.'/statistics.simulated.zip');$this->assertSame(9,$z->numFiles);$metadata=json_decode($z->getFromName('metadata.json'),true);$this->assertSame('simulation',$metadata['data_origin']);$z->close();
        $this->assertSame($originalConfig,config('database.default'));$this->assertSame($snapshot,ResearchExperiment::first()->getRawOriginal());$this->assertSame(0,DB::table('quiz_attempts')->count());
        $this->post(route('admin.local-quiz-simulator.run',$run),['confirmation'=>1])->assertStatus(409);
        $this->delete(route('admin.local-quiz-simulator.cleanup',$run),['confirmation'=>1,'run_confirmation'=>$run])->assertStatus(409);
        $this->post(route('admin.local-quiz-simulator.cleanup-preview',$run))->assertRedirect();
        $this->delete(route('admin.local-quiz-simulator.cleanup',$run),['confirmation'=>1,'run_confirmation'=>$run])->assertRedirect();
        $this->assertSame('cleaned',json_decode(file_get_contents($folder.'/state.json'),true)['state']);$this->assertFileExists($folder.'/statistics.simulated.zip');
    }
    public function test_single_phase_drafts_and_legacy_mapping_are_supported_without_simulating_missing_phases():void{
        $input=$this->input('posttest');$input['topic_mode']='quiz-level-composite';$input['schedule_mode']='manual';$run=$this->create($input);$s=json_decode(file_get_contents(app(LocalSimulationPortal::class)->folder($run).'/state.json'),true);$this->assertSame(2,$s['result']['assessments']);
        $spec=json_decode(file_get_contents(app(LocalSimulationPortal::class)->folder($run).'/specification.json'),true);
        foreach(\App\Services\SimulationSchedule::FIELDS as $field)$this->assertSame($input[$field],$spec['configuration'][$field]);
        $this->post(route('admin.local-quiz-simulator.run',$run),['confirmation'=>1])->assertStatus(409);
    }
    public function test_preview_rejects_overlaps_duplicates_incompatible_groups_and_unconfirmed_generation():void{
        $i=$this->input();$p=json_decode($i['payload'],true);$p['ranges']=[['start'=>1,'end'=>3,'topic'=>'Topic A'],['start'=>3,'end'=>6,'topic'=>'Topic B']];$i['payload']=json_encode($p);
        $this->postJson(route('admin.local-quiz-simulator.preview'),$i)->assertStatus(422);
        $i['group_ids']=[$i['group_ids'][0],$i['group_ids'][0]];$this->postJson(route('admin.local-quiz-simulator.preview'),$i)->assertStatus(422);
        $this->post(route('admin.local-quiz-simulator.store'),['token'=>'invented','confirmation'=>1])->assertStatus(409);
        $this->post(route('admin.local-quiz-simulator.simulate'),[])->assertStatus(409);
        $this->assertSame(0,DB::table('quizzes')->count());
    }
    public function test_ui_get_and_history_are_read_only_and_authorization_and_locality_are_enforced():void{
        $this->input();DB::enableQueryLog();DB::flushQueryLog();$this->get(route('admin.local-quiz-simulator.index'))->assertOk()->assertSee('Manual question entry')->assertSee('Import from TXT')->assertSee('Isolated Run History');
        foreach(DB::getQueryLog() as $q)$this->assertDoesNotMatchRegularExpression('/^\s*(insert|update|delete)\b/i',$q['query']);DB::disableQueryLog();
        $this->withServerVariables(['REMOTE_ADDR'=>'192.168.1.2'])->get(route('admin.local-quiz-simulator.index'))->assertForbidden();
        $this->withServerVariables(['REMOTE_ADDR'=>'127.0.0.1'])->actingAs(User::factory()->create(['role'=>'professor']))->get(route('admin.local-quiz-simulator.index'))->assertForbidden();
    }
    public function test_full_docker_txt_reference_counts_run_through_web_boundary_without_copying_students():void{
        $input=$this->input();$input['count_mode']='reference';$input['input_method']='txt';$groups=\App\Models\ResearchGroup::all();
        foreach($groups as $g){$n=$g->group_type==='experimental'?58:51;foreach(User::factory()->count($n)->create(['role'=>'student']) as $student)DB::table('class_student')->insert(['lab_session_id'=>$g->lab_session_id,'user_id'=>$student->id,'joined_at'=>now()]);}
        $raw=file_get_contents(storage_path('app/research/sysadm-docker/System-Ad-test.txt'));
        $import=$this->postJson(route('admin.local-quiz-simulator.import'),['examination'=>UploadedFile::fake()->createWithContent('original.txt',$raw),'points'=>1])->assertOk()->assertJsonPath('question_count',50)->json();
        $questions=$import['questions'];$names=array_values(\App\Services\DockerExamImporter::TOPIC_RANGES);foreach($questions as $i=>&$q)$q['topic']=$names[(int)floor($i/10)];unset($q);
        foreach($names as $name){
            $topic=\App\Models\LearningTopic::create(['name'=>$name,'slug'=>\Illuminate\Support\Str::slug($name),'created_by'=>ResearchExperiment::first()->created_by,'subject_key'=>'SYSTEMS_ADMINISTRATION_AND_MAINTENANCE']);
            $resource=\App\Models\LearningResource::create(['title'=>'Approved Docker '.$name,'type'=>'url','content'=>'https://example.invalid/docker','subject_key'=>'SYSTEMS_ADMINISTRATION_AND_MAINTENANCE','program'=>'BSIT','status'=>'approved','uploaded_by'=>ResearchExperiment::first()->created_by]);
            $resource->learningTopics()->attach($topic->id);
        }
        $input['payload']=json_encode(['questions'=>$questions]);$before=User::count();$run=$this->create($input);$folder=app(LocalSimulationPortal::class)->folder($run);
        $this->post(route('admin.local-quiz-simulator.run',$run),['confirmation'=>1])->assertRedirect();
        $state=json_decode(file_get_contents($folder.'/state.json'),true);$this->assertSame('simulated',$state['state'],is_file($folder.'/failure.json')?file_get_contents($folder.'/failure.json'):'');
        $this->assertSame([58,51],array_values($state['counts']));$this->assertSame(197,$state['result']['attempts']);$this->assertSame(9850,$state['result']['item_rows']);
        $analytics=json_decode(file_get_contents($folder.'/analytics.simulated.json'),true);$this->assertSame(0,$analytics['group_summary'][1]['recommended_participants']);
        $this->assertGreaterThan(0,$analytics['group_summary'][0]['recommended_participants']);
        $this->assertGreaterThan(0,$analytics['group_summary'][0]['engaged_participants']);
        $this->assertSame(985,count($analytics['topic_scores']));
        $this->assertSame(5,$analytics['metadata']['resource_coverage']['copied_mappings']);
        $this->assertSame($before,User::count());$this->assertSame(0,DB::table('quiz_attempts')->count());$this->assertSame('draft',ResearchExperiment::first()->status);
        $this->assertStringNotContainsString('@example',file_get_contents($folder.'/specification.json'));
    }
    public function test_unavailable_approved_resources_are_a_coverage_gap_not_an_execution_failure():void{
        $input=$this->input();DB::table('learning_resources')->update(['status'=>'pending']);
        $run=$this->create($input);$folder=app(LocalSimulationPortal::class)->folder($run);
        $spec=json_decode(file_get_contents($folder.'/specification.json'),true);$this->assertSame([],$spec['configuration']['resources']);
        $this->post(route('admin.local-quiz-simulator.run',$run),['confirmation'=>1])->assertRedirect()->assertSessionHasNoErrors();
        $data=json_decode(file_get_contents($folder.'/analytics.simulated.json'),true);
        $this->assertSame(0,$data['group_summary'][0]['recommended_participants']);
        $this->get(route('admin.local-quiz-simulator.results',$run))->assertOk()->assertSee('No approved resources');
    }
    public function test_legacy_new_experiment_omits_unavailable_optional_policy_and_rejects_genuine_opt_in():void{
        \Illuminate\Support\Facades\Schema::partialMock()->shouldReceive('hasColumn')->with('research_experiments','personalization_policy')->andReturn(false);
        $data=['title'=>'Legacy reference draft','description'=>'No schema migration','weak_topic_threshold'=>70,'personalization_mode'=>'legacy'];
        DB::enableQueryLog();DB::flushQueryLog();
        $this->post(route('admin.research-experiments.store'),$data)->assertRedirect();
        $this->assertSame('draft',ResearchExperiment::first()->status);
        foreach(DB::getQueryLog() as $q)if(str_starts_with(strtolower($q['query']),'insert'))$this->assertStringNotContainsString('personalization_policy',$q['query']);
        DB::disableQueryLog();
        $data['personalization_mode']='question-topics-v1';$this->postJson(route('admin.research-experiments.store'),$data)->assertStatus(422);
        $this->assertSame(1,ResearchExperiment::count());
    }
    public function test_existing_fullclass_archive_is_viewed_and_downloaded_without_mutation_or_new_login():void{
        $archive='docker-fullclass-v1-statistics-v1';$folder=storage_path('app/simulation-reports/'.$archive);
        if(!is_dir($folder))$this->markTestSkipped('Historical local simulation report is not distributed with source.');
        $before=[];foreach(glob($folder.'/*') as $f)$before[$f]=hash_file('sha256',$f);
        DB::enableQueryLog();DB::flushQueryLog();
        $this->get(route('admin.local-quiz-simulator.archive',$archive))->assertOk()->assertSee('SIMULATION')->assertSee('archived');
        $download=$this->get(route('admin.local-quiz-simulator.archive-export',$archive))->assertOk();
        $tmp=$download->baseResponse->getFile()->getPathname();$z=new \ZipArchive;$z->open($tmp);$this->assertSame(9,$z->numFiles);$z->close();@unlink($tmp);
        foreach(DB::getQueryLog() as $q)$this->assertDoesNotMatchRegularExpression('/^\s*(insert|update|delete)\b/i',$q['query']);DB::disableQueryLog();
        foreach($before as $f=>$hash)$this->assertSame($hash,hash_file('sha256',$f));
    }
    public function test_invalid_manual_schedule_preserves_latest_upload_topics_groups_and_errors():void{
        $input=$this->input();$this->post(route('admin.local-quiz-simulator.preview'),$input)->assertRedirect();
        $text="1. FreshUploadedQuestion?\r\nA. One\r\nB. Two\r\nC. Three\r\nD. Four\r\n| No | Answer |\r\n| --- | --- |\r\n| 1 | B |\r\n";
        $import=$this->postJson(route('admin.local-quiz-simulator.import'),['examination'=>UploadedFile::fake()->createWithContent('fresh.txt',$text),'points'=>2])->assertOk()->json();
        $import['questions'][0]['topic']='FreshTopicA';$input['payload']=json_encode(['questions'=>$import['questions'],'ranges'=>[['start'=>1,'end'=>1,'topic'=>'FreshTopicA']]]);
        $input['input_method']='txt';$input['schedule_mode']='manual';$input['pretest_opens_at']=now()->subDay()->toIso8601String();
        $this->from(route('admin.local-quiz-simulator.index'))->post(route('admin.local-quiz-simulator.preview'),$input)
            ->assertRedirect(route('admin.local-quiz-simulator.index'))->assertSessionHasErrors('pretest_opens_at');
        $this->assertNull(session('simulation_preview'),'An invalid new submission cannot retain an older examination confirmation.');
        $this->assertSame($input['payload'],session()->getOldInput('payload'));$this->assertSame($input['group_ids'],session()->getOldInput('group_ids'));
        $this->assertSame($input['experiment_id'],session()->getOldInput('experiment_id'));
        $this->get(route('admin.local-quiz-simulator.index'))->assertOk()->assertSee('FreshUploadedQuestion')->assertSee('FreshTopicA')->assertSee('fresh.txt')->assertSee('SIMULATION &mdash; NOT RESEARCH DATA',false);
        $this->assertSame(0,DB::table('quizzes')->count());$this->assertSame(0,DB::table('quiz_attempts')->count());
    }
    public function test_automatic_default_ignores_stale_manual_inputs_and_manual_preview_remains_available():void{
        $input=$this->input();foreach(\App\Services\SimulationSchedule::FIELDS as $field)$input[$field]='stale invalid manual value';
        $this->post(route('admin.local-quiz-simulator.preview'),$input)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('automatic',session('simulation_preview.specification.configuration.schedule_mode'));
        $manual=$input;$manual['schedule_mode']='manual';foreach(\App\Services\SimulationSchedule::FIELDS as $field)$manual[$field]=session('simulation_preview.specification.configuration.'.$field);
        $this->post(route('admin.local-quiz-simulator.preview'),$manual)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('manual',session('simulation_preview.specification.configuration.schedule_mode'));
        foreach(\App\Services\SimulationSchedule::FIELDS as $field)$this->assertSame($manual[$field],session('simulation_preview.specification.configuration.'.$field));
    }
    public function test_expired_manual_confirmation_keeps_the_preview_and_creates_no_run():void{
        $input=$this->input();$input['schedule_mode']='manual';
        $this->post(route('admin.local-quiz-simulator.preview'),$input)->assertRedirect()->assertSessionHasNoErrors();
        $preview=session('simulation_preview');$before=app(LocalSimulationPortal::class)->history();
        $this->travel(8)->days();
        $this->from(route('admin.local-quiz-simulator.index'))->post(route('admin.local-quiz-simulator.store'),['confirmation'=>1,'token'=>$preview['token']])
            ->assertRedirect(route('admin.local-quiz-simulator.index'))->assertSessionHasErrors('pretest_opens_at');
        $this->assertSame($preview,session('simulation_preview'));$this->assertSame($before,app(LocalSimulationPortal::class)->history());
        $this->assertSame(0,DB::table('quizzes')->count());
    }
}
