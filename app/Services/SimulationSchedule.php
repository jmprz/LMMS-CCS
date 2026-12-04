<?php
namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/** Virtual assessment windows for new isolated UI simulations only. */
class SimulationSchedule
{
    public const FIELDS = ['pretest_opens_at','pretest_closes_at','posttest_opens_at','posttest_closes_at'];

    public function resolve(array $input, int $timeLimit): array
    {
        $mode=$input['schedule_mode']??'automatic';
        $now=Carbon::now(config('app.timezone'));
        if($mode==='automatic') {
            $duration=max(15,$timeLimit+5);
            $pre=$now->copy()->addMinutes(10)->startOfMinute();
            $close=$pre->copy()->addMinutes($duration);
            $post=$close->copy()->addMinutes(10);
            return ['schedule_mode'=>'automatic','schedule_timezone'=>config('app.timezone'),
                'pretest_opens_at'=>$pre->toIso8601String(),'pretest_closes_at'=>$close->toIso8601String(),
                'posttest_opens_at'=>$post->toIso8601String(),'posttest_closes_at'=>$post->copy()->addMinutes($duration)->toIso8601String()];
        }
        if($mode!=='manual')throw ValidationException::withMessages(['schedule_mode'=>'Choose Automatic Simulation Schedule or Manual Schedule.']);
        $labels=['pretest_opens_at'=>'Pre-test opening time','pretest_closes_at'=>'Pre-test closing time','posttest_opens_at'=>'Post-test opening time','posttest_closes_at'=>'Post-test closing time'];
        $dates=[];$errors=[];
        foreach($labels as $field=>$label) {
            $value=$input[$field]??null;
            if(!is_string($value)||trim($value)===''){$errors[$field]=$label.' is required for a manual schedule.';continue;}
            try{
                $parsed=date_parse($value);
                if($parsed['error_count']||$parsed['warning_count']||$parsed['year']===false||$parsed['month']===false||$parsed['day']===false)throw new \InvalidArgumentException;
                $dates[$field]=Carbon::parse($value,config('app.timezone'));
            }catch(\Throwable){$errors[$field]=$label.' must be a valid date and time ('.$now->timezoneName.' unless an explicit UTC offset is supplied).';}
        }
        $pre=$dates['pretest_opens_at']??null;$close=$dates['pretest_closes_at']??null;
        $post=$dates['posttest_opens_at']??null;$end=$dates['posttest_closes_at']??null;
        if($pre&&!$pre->gt($now))$errors['pretest_opens_at']='Pre-test opening time must be after the current server time: '.$now->toIso8601String().'.';
        if($pre&&$close) {
            if(!$close->gt($pre))$errors['pretest_closes_at']='Pre-test closing time must be later than pre-test opening time.';
            elseif(!$close->gt($pre->copy()->addMinutes(5)))$errors['pretest_closes_at']='Pre-test window must be longer than five minutes; extend its closing time.';
        }
        if($close&&$post&&!$post->gt($close))$errors['posttest_opens_at']='Post-test opening time must be later than pre-test closing time.';
        if($post&&$end) {
            if(!$end->gt($post))$errors['posttest_closes_at']='Post-test closing time must be later than post-test opening time.';
            elseif(!$end->gt($post->copy()->addMinutes(5)))$errors['posttest_closes_at']='Post-test window must be longer than five minutes; extend its closing time.';
        }
        if($errors)throw ValidationException::withMessages($errors);
        return ['schedule_mode'=>'manual','schedule_timezone'=>config('app.timezone'),...array_map(fn($date)=>$date->toIso8601String(),$dates)];
    }
}
