<?php
namespace Tests\Feature;

use App\Models\{User, LabSession, ResearchExperiment, ResearchGroup, LearningTopic, LearningResource};
use App\Services\{RosterQuizSimulation, LocalRiskPythonRunner};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class RosterQuizSimulationTest extends TestCase
{
    use RefreshDatabase;
    private array $runs=[];

    protected function setUp():void
    {
        parent::setUp();$this->withServerVariables(['REMOTE_ADDR'=>'127.0.0.1']);config(['research_simulation.enabled'=>false]);
        $this->actingAs(User::factory()->create(['role'=>'admin','is_activated'=>true]));
        $this->mock(LocalRiskPythonRunner::class)->shouldNotReceive('run');
    }
    private function input(int $n=6):array
    {
        $prof=User::factory()->create(['role'=>'professor']);
        $e=ResearchExperiment::create(['title'=>'Roster reference','status'=>'draft','weak_topic_threshold'=>70,'created_by'=>$prof->id]);$groups=[];
        $students=User::factory()->count($n)->create(['role'=>'student']);
        foreach(['experimental','control'] as $g){
            $c=LabSession::create(['class_code'=>'SYSADM-'.$g,'subject_name'=>'Systems Administration and Maintenance','faculty_id'=>$prof->id,'program'=>'BSIT','year_level'=>4,'section'=>$g,'is_active'=>true]);
            $groups[]=ResearchGroup::create(['research_experiment_id'=>$e->id,'lab_session_id'=>$c->id,'group_type'=>$g,'recommendations_enabled'=>$g==='experimental'])->id;
            foreach($students as $student)DB::table('class_student')->insert(['user_id'=>$student->id,'lab_session_id'=>$c->id,'joined_at'=>now()]);
        }
        $t=LearningTopic::create(['name'=>'Docker Fundamentals','slug'=>'docker','created_by'=>$prof->id,'subject_key'=>'SYSTEMS_ADMINISTRATION_AND_MAINTENANCE']);
        $r=LearningResource::create(['title'=>'Approved Docker guide','type'=>'url','content'=>'https://example.invalid/docker','status'=>'approved','program'=>'BSIT','subject_key'=>$t->subject_key,'uploaded_by'=>$prof->id]);$r->learningTopics()->attach($t->id);
        $qs=[];for($i=0;$i<10;$i++)$qs[]=['text'=>'Item '.$i,'type'=>'multiple','points'=>1,'options'=>['Yes','No','Other','None'],'answers'=>['A'],'topic'=>$t->name];
        return ['engine'=>RosterQuizSimulation::ENGINE,'experiment_id'=>$e->id,'group_ids'=>$groups,'input_method'=>'manual','topic_mode'=>'question-level','purpose'=>'both','seed'=>42,'missing_scenarios'=>1,'engagement_scenarios'=>1,'payload'=>json_encode(['questions'=>$qs])];
    }
    private function simulateRun(array $input):string
    {
        $this->post(route('admin.local-quiz-simulator.preview'),$input)->assertRedirect()->assertSessionHasNoErrors();
        $preview=session('simulation_preview');
        $response=$this->post(route('admin.local-quiz-simulator.store'),['token'=>$preview['token'],'confirmation'=>1])->assertRedirect()->assertSessionHasNoErrors();
        $run=basename($response->headers->get('Location'));$this->assertStringStartsWith('roster-',$run);$this->runs[]=$run;return $run;
    }
    private function data(string $run):array{return json_decode(file_get_contents(app(RosterQuizSimulation::class)->folder($run).'/analytics.json'),true);}

    public function test_roster_workflow_writes_no_database_records_scores_answers_and_exports_no_identities():void
    {
        $input=$this->input();$before=User::orderBy('id')->get()->toArray();
        DB::enableQueryLog();DB::flushQueryLog();$run=$this->simulateRun($input);
        $this->get(route('admin.local-quiz-simulator.results',$run))->assertOk()->assertSee('Approved Docker guide')->assertSee(User::where('role','student')->first()->first_name)->assertSee('SIMULATION &mdash; NOT RESEARCH DATA',false);
        $this->get(route('admin.local-quiz-simulator.export',$run))->assertOk();
        foreach(DB::getQueryLog() as $q)$this->assertDoesNotMatchRegularExpression('/^\s*(insert|update|delete|create|alter|drop|replace)\b/i',$q['query']);DB::disableQueryLog();
        $this->assertSame($before,User::orderBy('id')->get()->toArray());$this->assertDatabaseCount('quiz_attempts',0);$this->assertDatabaseCount('research_participants',0);$this->assertDatabaseCount('learning_recommendations',0);
        $data=$this->data($run);$this->assertCount(12,$data['participant_scores']);$this->assertSame(0,$data['group_summary'][1]['recommended_participants']);$this->assertGreaterThan(0,$data['group_summary'][0]['recommended_participants']);
        foreach($data['assessment_scores_long'] as $a){$items=collect($data['item_responses'])->where('participant_id',$a['participant_id'])->where('phase',$a['phase'])->where('class_id',$a['class_id']);
            // Same student may reference two classes; restrict to one occurrence's ten items.
            $this->assertSame((float)$a['score'],(float)$items->sum('points_earned'));}
        $folder=app(RosterQuizSimulation::class)->folder($run);$z=new \ZipArchive;$z->open($folder.'/statistics.zip');$this->assertSame(9,$z->numFiles);
        foreach(User::where('role','student')->get() as $u)foreach(['participant_scores.csv','metadata.json'] as $file){$this->assertStringNotContainsString($u->email,$z->getFromName($file));$this->assertStringNotContainsString($u->first_name,$z->getFromName($file));}
        $z->close();
        $ids=collect($data['participant_scores'])->groupBy('participant_id');$this->assertCount(6,$ids);foreach($ids as $set)$this->assertCount(2,$set);
    }

    public function test_single_phase_missing_and_zero_are_distinct_and_scoring_matches_normal_option_rules():void
    {
        $input=$this->input();foreach(['pretest','posttest'] as $phase){$input['purpose']=$phase;$run=$this->simulateRun($input);$data=$this->data($run);
            $this->assertCount(12,$data['assessment_scores_long']);foreach($data['participant_scores'] as $r){$this->assertSame(0,$r['matched_pair']);$this->assertNull($r[($phase==='pretest'?'posttest':'pretest').'_score']);}
            $this->assertContains(0,array_column($data['assessment_scores_long'],'score'));}
        $service=app(RosterQuizSimulation::class);$q=['points'=>3,'options'=>['A'=>' One ','B'=>'Two','C'=>'Wrong'],'answers'=>['A','B']];
        $this->assertSame(3.0,$service->score($q,['B','A']));$this->assertSame(0.0,$service->score($q,['A']));$this->assertSame(0.0,$service->score($q,[]));
    }

    public function test_changed_roster_requires_new_preview_and_authorization_is_enforced():void
    {
        $input=$this->input();$this->post(route('admin.local-quiz-simulator.preview'),$input)->assertRedirect();$p=session('simulation_preview');
        DB::table('class_student')->where('lab_session_id',ResearchGroup::first()->lab_session_id)->limit(1)->delete();
        $this->post(route('admin.local-quiz-simulator.store'),['token'=>$p['token'],'confirmation'=>1])->assertSessionHasErrors('group_ids');
        $run=$this->simulateRun($input);$this->actingAs(User::factory()->create(['role'=>'student']));
        $this->get(route('admin.local-quiz-simulator.results',$run))->assertForbidden();$this->get(route('admin.local-quiz-simulator.export',$run))->assertForbidden();
        $this->post(route('admin.local-quiz-simulator.cleanup-preview',$run))->assertForbidden();
    }

    public function test_cleanup_removes_only_run_linkage_and_keeps_exports_and_genuine_roster():void
    {
        $input=$this->input();$run=$this->simulateRun($input);$folder=app(RosterQuizSimulation::class)->folder($run);$hash=hash_file('sha256',$folder.'/participant_scores.csv');$count=DB::table('class_student')->count();
        $this->delete(route('admin.local-quiz-simulator.cleanup',$run),['confirmation'=>1,'run_confirmation'=>$run])->assertStatus(409);
        $this->post(route('admin.local-quiz-simulator.cleanup-preview',$run))->assertRedirect();
        $this->delete(route('admin.local-quiz-simulator.cleanup',$run),['confirmation'=>1,'run_confirmation'=>$run])->assertRedirect();
        $this->assertFileDoesNotExist($folder.'/roster.private.json');$this->assertSame($hash,hash_file('sha256',$folder.'/participant_scores.csv'));$this->assertSame($count,DB::table('class_student')->count());
        $this->get(route('admin.local-quiz-simulator.results',$run))->assertOk()->assertSee('cleaned');
    }

    public function test_full_docker_txt_uses_roster_counts_and_five_topics_without_new_accounts():void
    {
        $input=$this->input(58);$before=User::count();$input['input_method']='txt';
        $response=$this->postJson(route('admin.local-quiz-simulator.import'),['points'=>1,'examination'=>UploadedFile::fake()->createWithContent('Docker.txt',file_get_contents(storage_path('app/research/sysadm-docker/System-Ad-test.txt')))])->assertOk()->assertJsonPath('question_count',50)->assertJsonPath('choice_count',200)->assertJsonPath('correct_count',50)->json();
        $names=array_values(\App\Services\DockerExamImporter::TOPIC_RANGES);$qs=$response['questions'];foreach($qs as $i=>&$q)$q['topic']=$names[intdiv($i,10)];unset($q);$input['payload']=json_encode(['questions'=>$qs]);
        $run=$this->simulateRun($input);$data=$this->data($run);$this->assertCount(116,$data['participant_scores']);$this->assertCount(210,$data['assessment_scores_long']);$this->assertCount(10500,$data['item_responses']);$this->assertCount(1050,$data['topic_scores']);
        $this->assertSame(94,array_sum(array_column($data['group_summary'],'matched')));$this->assertSame($before,User::count());$this->assertDatabaseCount('quizzes',0);
    }

    public function test_default_request_uses_file_only_engine_and_does_not_expose_old_setup_controls():void
    {
        $input=$this->input();unset($input['engine']);$run=$this->simulateRun($input);
        $this->get(route('admin.local-quiz-simulator.index'))->assertOk()->assertSee('Run Simulation')->assertDontSee('Create Isolated Draft Assessments')->assertDontSee('Manual Schedule')->assertDontSee('Custom synthetic group counts');
        $this->assertSame(RosterQuizSimulation::ENGINE,$this->data($run)['metadata']['engine']);
    }

    public function test_same_name_in_another_subject_does_not_hide_the_compatible_topic():void
    {
        $other=User::factory()->create(['role'=>'professor']);
        LearningTopic::create(['name'=>'Docker Fundamentals','slug'=>'foreign-docker','created_by'=>$other->id,'subject_key'=>'OTHER_SUBJECT']);
        $input=$this->input();$count=LearningTopic::count();
        $this->post(route('admin.local-quiz-simulator.preview'),$input)->assertRedirect()->assertSessionHasNoErrors();
        $spec=session('simulation_preview.specification');$expected=LearningTopic::where('subject_key','SYSTEMS_ADMINISTRATION_AND_MAINTENANCE')->first()->id;
        foreach($spec['configuration']['topic_references']['Docker Fundamentals'] as $id)$this->assertSame($expected,$id);
        $this->assertSame($count,LearningTopic::count());
    }

    public function test_different_professors_resolve_their_own_scoped_topics_without_sharing_ownership():void
    {
        $input=$this->input();$other=User::factory()->create(['role'=>'professor']);$control=ResearchGroup::where('group_type','control')->first();$control->labSession->update(['faculty_id'=>$other->id]);
        $t=LearningTopic::create(['name'=>'Docker Fundamentals','slug'=>'second-prof-docker','created_by'=>$other->id,'subject_key'=>'SYSTEMS_ADMINISTRATION_AND_MAINTENANCE']);
        $this->post(route('admin.local-quiz-simulator.preview'),$input)->assertRedirect()->assertSessionHasNoErrors();
        $map=session('simulation_preview.specification.configuration.topic_references');$this->assertSame($t->id,$map['Docker Fundamentals'][$control->lab_session_id]);
        $experimental=ResearchGroup::where('group_type','experimental')->first();$this->assertNotSame($t->id,$map['Docker Fundamentals'][$experimental->lab_session_id]);
    }

    public function test_legacy_shared_admin_topic_works_without_subject_key_column_for_different_professors():void
    {
        $input=$this->input();$admin=User::factory()->create(['role'=>'admin']);
        $topic=LearningTopic::create(['name'=>'Docker','slug'=>'shared-docker','created_by'=>$admin->id]);
        $control=ResearchGroup::where('group_type','control')->first();$control->labSession->update(['faculty_id'=>User::factory()->create(['role'=>'professor'])->id]);
        $payload=json_decode($input['payload'],true);foreach($payload['questions'] as &$q){$q['topic']='Docker';$q['topic_id']=$topic->id;}unset($q);$input['payload']=json_encode($payload);
        \Illuminate\Support\Facades\Schema::table('learning_topics',fn($table)=>$table->dropColumn('subject_key'));
        $run=$this->simulateRun($input);$data=$this->data($run);$this->assertCount(12,$data['participant_scores']);
        $this->get(route('admin.local-quiz-simulator.index'))->assertOk();$this->assertSame($admin->id,$topic->fresh()->created_by);
    }

    public function test_ambiguous_name_requires_explicit_compatible_selection_and_rejects_wrong_ids():void
    {
        $input=$this->input();$admin=User::factory()->create(['role'=>'admin']);
        $topic=LearningTopic::create(['name'=>'Docker Fundamentals','slug'=>'admin-docker','created_by'=>$admin->id,'subject_key'=>'SYSTEMS_ADMINISTRATION_AND_MAINTENANCE']);
        $this->from(route('admin.local-quiz-simulator.index'))->post(route('admin.local-quiz-simulator.preview'),$input)->assertSessionHasErrors('examination');
        $this->assertStringContainsString('multiple compatible',session('errors')->first('examination'));
        $payload=json_decode($input['payload'],true);foreach($payload['questions'] as &$q)$q['topic_id']=$topic->id;unset($q);$input['payload']=json_encode($payload);
        $this->post(route('admin.local-quiz-simulator.preview'),$input)->assertRedirect()->assertSessionHasNoErrors();
        foreach(session('simulation_preview.specification.configuration.topic_references')['Docker Fundamentals'] as $id)$this->assertSame($topic->id,$id);
        $topic->update(['subject_key'=>'OTHER_SUBJECT']);
        $this->post(route('admin.local-quiz-simulator.preview'),$input)->assertSessionHasErrors('examination');
        $this->assertNull(session('simulation_preview'));
    }

    public function test_real_owner_conflict_preserves_uploaded_exam_groups_and_bulk_topic_selection():void
    {
        $input=$this->input();$control=ResearchGroup::where('group_type','control')->first();$control->labSession->update(['faculty_id'=>User::factory()->create(['role'=>'professor'])->id]);
        $this->postJson(route('admin.local-quiz-simulator.import'),['points'=>1,'examination'=>UploadedFile::fake()->createWithContent('Docker.txt',file_get_contents(storage_path('app/research/sysadm-docker/System-Ad-test.txt')))])->assertOk();
        $input['input_method']='txt';$payload=json_decode($input['payload'],true);$payload['ranges']=[['start'=>1,'end'=>10,'topic'=>'Docker Fundamentals']];$input['payload']=json_encode($payload);
        $before=LearningTopic::first()->getRawOriginal();
        $this->from(route('admin.local-quiz-simulator.index'))->post(route('admin.local-quiz-simulator.preview'),$input)->assertSessionHasErrors('examination')->assertSessionHasInput('payload',$input['payload']);
        $this->assertStringContainsString($control->labSession->class_code,session('errors')->first('examination'));
        $this->assertSame($input['group_ids'],session()->getOldInput('group_ids'));$this->assertSame('Docker.txt',session('simulation_upload_source.filename'));
        $this->assertSame($before,LearningTopic::first()->getRawOriginal());$this->assertDatabaseCount('learning_topics',1);
        $this->get(route('admin.local-quiz-simulator.index'))->assertOk()->assertSee('Docker Fundamentals')->assertSee('Docker.txt');
    }

    protected function tearDown():void
    {
        foreach($this->runs as $run){$folder=app(RosterQuizSimulation::class)->folder($run);foreach(glob($folder.'/*')?:[] as $file)if(is_file($file))@unlink($file);@rmdir($folder);}
        parent::tearDown();
    }
}
