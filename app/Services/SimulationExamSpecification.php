<?php
namespace App\Services;

use Illuminate\Validation\ValidationException;

/** Pure, bounded manual/TXT normalization. No database writes or silent corrections. */
class SimulationExamSpecification
{
    public function exam(array $rows, string $mode, array $ranges = []): array
    {
        $fail = fn ($message) => throw ValidationException::withMessages(['examination' => $message]);
        if (! in_array($mode, ['question-level','quiz-level-composite'],true) || count($rows)<1 || count($rows)>200) $fail('Choose 1–200 questions and a supported mapping mode.');
        $mapped=[];$mappedIds=[];
        foreach ($ranges as $range) {
            if(!is_array($range)||!is_string($range['topic']??null))$fail('Each bulk range needs a topic name.');
            $start=filter_var($range['start']??null,FILTER_VALIDATE_INT); $end=filter_var($range['end']??null,FILTER_VALIDATE_INT);
            if (!$start || !$end || $start>$end || $end>count($rows) || empty($range['topic'])) $fail('Invalid topic range.');
            for($n=$start;$n<=$end;$n++){if(isset($mapped[$n]))$fail('Overlapping topic ranges are not allowed.');$mapped[$n]=$range['topic'];$mappedIds[$n]=$range['topic_id']??null;}
        }
        $questions=[]; $topics=[];$topicIds=[];
        foreach(array_values($rows) as $i=>$row) {
            if(!is_array($row)||!is_array($row['options']??null)||isset($row['topic'])&&!is_string($row['topic']))$fail('Every question needs an options array and a valid topic name.');
            $type=$row['type']??'multiple'; $text=$row['text']??''; $points=filter_var($row['points']??1,FILTER_VALIDATE_INT);
            $options=array_values($row['options']??[]); $answers=$row['answers']??[$row['answer']??''];
            if(!is_string($text)||trim($text)===''||mb_strlen($text)>4000||!in_array($type,['multiple','true_false','select_all'],true)||!$points||$points>100||count($options)<2||count($options)>8)$fail('Invalid question text, type, points or choices.');
            $normalized=[];
            foreach($options as $option){if(!is_string($option)||trim($option)===''||mb_strlen($option)>255)$fail('Each choice must be 1–255 characters; no truncation is performed.');$normalized[]=mb_strtolower(trim($option));}
            if(count(array_unique($normalized))!==count($options))$fail('Equivalent duplicate choices cannot be scored reliably.');
            $letters=array_slice(range('A','H'),0,count($options));
            if(!is_array($answers)||!count($answers)||count(array_unique($answers))!==count($answers)||array_diff($answers,$letters)||($type!=='select_all'&&count($answers)!==1))$fail('Every item needs valid, unique correct-answer choices.');
            $topic=trim((string)($mapped[$i+1]??$row['topic']??''));
            if($mode==='question-level'&&($topic===''||mb_strlen($topic)>150))$fail('Every question needs a valid scoped topic.');
            if($mode==='question-level'){
                $topics[$i+1]=$topic;$id=array_key_exists($i+1,$mapped)?$mappedIds[$i+1]:($row['topic_id']??null);
                if($id!==null&&$id!==''&&(!filter_var($id,FILTER_VALIDATE_INT)||$id<1))$fail('Selected topic identifier must be a positive integer.');
                if($id!==null&&$id!=='')$topicIds[$i+1]=(int)$id;
            }
            $questions[]=['number'=>$i+1,'text'=>$text,'type'=>$type,'points'=>$points,'options'=>array_combine($letters,$options),'answers'=>$answers,'answer'=>$answers[0]];
        }
        $hash=hash('sha256',json_encode($questions,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
        return ['questions'=>$questions,'content_sha256'=>$hash,'source_sha256'=>$hash,'question_count'=>count($questions),
            'choice_count'=>array_sum(array_map(fn($q)=>count($q['options']),$questions)), 'correct_count'=>array_sum(array_map(fn($q)=>count($q['answers']),$questions)),
            'total_points'=>array_sum(array_column($questions,'points')),'topics'=>$topics,'topic_ids'=>$topicIds];
    }

    public function profiles(array $exam, array $cfg): array
    {
        $byTopic=[];
        foreach($exam['questions'] as $q)$byTopic[$exam['topics'][$q['number']]??'composite'][]=$q;
        $patterns=[.5,.68,.7,.72,.9,0,.6,.8,.4,.95]; $profiles=[];
        for($i=0;$i<20;$i++) {
            $pre=[];$post=[];
            foreach($byTopic as $topic=>$questions){$n=count($questions);$offset=hexdec(substr(hash('sha256',$cfg['seed'].':'.$i.':'.$topic),0,4))%3-1;
                $a=max(0,min($n,(int)round($n*$patterns[$i%10])+(in_array($i%10,[2,5])?0:$offset)));
                $pre[]=$a;$post[]=max(0,min($n,$a+([2,0,-2][$i%3])));
            }
            $profiles[]=['pre'=>$cfg['missing_scenarios']&&$i%10===7?null:$pre,'post'=>$cfg['missing_scenarios']&&$i%10===8?null:$post,
                'unanswered'=>$i%10===5?max(0,(int)floor($exam['question_count']/5)):0,
                'engagement'=>$cfg['engagement_scenarios']?['full','partial','none'][$i%3]:'full'];
        }
        return $profiles;
    }
}
