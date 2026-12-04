<?php
namespace Tests\Feature;

use App\Services\{SimulationSchedule,LocalSimulationPortal};
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SimulationScheduleTest extends TestCase
{
    public function test_automatic_windows_use_server_clock_and_include_time_limit_margin():void
    {
        $this->travelTo(now()->setDate(2026,11,19)->setTime(10,0,0));
        $schedule=app(SimulationSchedule::class)->resolve([],60);
        $this->assertSame('automatic',$schedule['schedule_mode']);
        $this->assertSame('2026-11-19T10:10:00+08:00',$schedule['pretest_opens_at']);
        $this->assertSame('2026-11-19T11:15:00+08:00',$schedule['pretest_closes_at']);
        $this->assertSame('2026-11-19T11:25:00+08:00',$schedule['posttest_opens_at']);
        $this->assertSame('2026-11-19T12:30:00+08:00',$schedule['posttest_closes_at']);
        $this->assertSame('Asia/Manila',$schedule['schedule_timezone']);
    }

    public function test_automatic_creation_refreshes_expired_preview_without_changing_questions():void
    {
        $spec=['exam'=>['original'=>'unchanged'],'configuration'=>['time_limit'=>15,...app(SimulationSchedule::class)->resolve([],15)]];
        $before=$spec;$this->travel(2)->days();
        $fresh=app(LocalSimulationPortal::class)->prepareForCreation($spec);
        $this->assertSame($before['exam'],$fresh['exam']);
        $this->assertTrue(\Illuminate\Support\Carbon::parse($fresh['configuration']['pretest_opens_at'])->gt(now()));
        $this->assertNotSame($before['configuration']['pretest_opens_at'],$fresh['configuration']['pretest_opens_at']);
        $this->assertSame($before,$spec);
    }

    public function test_manual_errors_identify_each_invalid_field_and_exact_five_minutes_is_rejected():void
    {
        $data=['schedule_mode'=>'manual','pretest_opens_at'=>now()->subMinute()->toIso8601String(),'pretest_closes_at'=>now()->addMinutes(4)->toIso8601String(),
            'posttest_opens_at'=>now()->addMinutes(4)->toIso8601String(),'posttest_closes_at'=>now()->addMinutes(9)->toIso8601String()];
        try{app(SimulationSchedule::class)->resolve($data,60);$this->fail('Invalid manual schedule accepted.');}
        catch(ValidationException $e){$this->assertEqualsCanonicalizing(SimulationSchedule::FIELDS,array_keys($e->errors()));
            $this->assertStringContainsString('current server time',$e->errors()['pretest_opens_at'][0]);
            $this->assertStringContainsString('longer than five minutes',$e->errors()['pretest_closes_at'][0]);
            $this->assertStringContainsString('later than pre-test closing',$e->errors()['posttest_opens_at'][0]);}
    }

    public function test_missing_invalid_and_impossible_manual_dates_are_specific():void
    {
        foreach([null,'','not-a-date','2026-02-30T12:00','tomorrow'] as $value){
            try{app(SimulationSchedule::class)->resolve(['schedule_mode'=>'manual','pretest_opens_at'=>$value],60);$this->fail('Invalid date accepted');}
            catch(ValidationException $e){$this->assertArrayHasKey('pretest_opens_at',$e->errors());$this->assertStringContainsString('Pre-test opening time',$e->errors()['pretest_opens_at'][0]);}
        }
    }

    public function test_valid_manual_dates_and_offsets_are_preserved_and_old_previews_do_not_rebase():void
    {
        $data=['schedule_mode'=>'manual','pretest_opens_at'=>now()->addDay()->toIso8601String(),'pretest_closes_at'=>now()->addDay()->addHour()->toIso8601String(),
            'posttest_opens_at'=>now()->addDay()->addHours(2)->toIso8601String(),'posttest_closes_at'=>now()->addDay()->addHours(3)->toIso8601String()];
        $schedule=app(SimulationSchedule::class)->resolve($data,60);
        foreach(SimulationSchedule::FIELDS as $field)$this->assertSame($data[$field],$schedule[$field]);
        unset($data['schedule_mode']);$this->travel(2)->days();
        try{app(LocalSimulationPortal::class)->prepareForCreation(['configuration'=>['time_limit'=>60,...$data]]);$this->fail('Expired manual preview rebased silently');}
        catch(ValidationException $e){$this->assertArrayHasKey('pretest_opens_at',$e->errors());}
    }
}
