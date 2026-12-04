<?php
/** Read-only local SOP 4 extraction. STDOUT contains aggregates only, never identities. */
$root = dirname(__DIR__, 3);
try {
    require $root.'/vendor/autoload.php';
    $app = require $root.'/bootstrap/app.php';
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    Illuminate\Support\Facades\Log::swap(new Psr\Log\NullLogger());
    $connection = Illuminate\Support\Facades\DB::connection();
    if ($connection->getConfig('host') !== '127.0.0.1' || (string)$connection->getConfig('port') !== '3306'
        || $connection->getConfig('database') !== 'lmms_ccs_db_prod_1018') {
        throw new RuntimeException('Local target guard failed.');
    }
    $pdo=$connection->getPdo();
    $dir=$pdo->query('SELECT @@datadir')->fetchColumn();
    if (strtolower(str_replace('\\','/',$dir)) !== 'c:/xampp/mysql/data/') throw new RuntimeException('Local XAMPP guard failed.');
    $cutoff=now()->format('Y-m-d H:i:s');
    $pdo->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT, READ ONLY');
    $query=function($sql,$args=[])use($pdo){$s=$pdo->prepare($sql);$s->execute($args);return $s->fetchAll(PDO::FETCH_ASSOC);};
    $experiment=$query('SELECT id,status,weak_topic_threshold,intervention_starts_at,intervention_ends_at,created_at,updated_at FROM research_experiments WHERE id=1');
    if(count($experiment)!==1 || (float)$experiment[0]['weak_topic_threshold']!==70.0) throw new RuntimeException('Experiment requires review.');
    $roster=$query("SELECT rp.user_id,rp.consent_status,rp.consented_at,rp.created_at AS assigned_at,rp.updated_at,
        rg.id AS group_id,rg.group_type,rg.recommendations_enabled,rg.lab_session_id,l.class_code
        FROM research_participants rp JOIN research_groups rg ON rg.id=rp.research_group_id
        JOIN lab_sessions l ON l.id=rg.lab_session_id WHERE rg.research_experiment_id=1 ORDER BY rg.id,rp.user_id");
    $maps=$query("SELECT ra.assessment_type,ra.assessment_version,ra.created_at AS mapped_at,q.id AS quiz_id,q.subject_id,
        q.learning_topic_id,q.published_at,q.expires_at FROM research_assessments ra JOIN quizzes q ON q.id=ra.quiz_id
        WHERE ra.research_experiment_id=1 ORDER BY q.id");
    $specs=['OOPRG_2A'=>['pre'=>8,'post'=>9,'group'=>'experimental','n'=>53,'pairs'=>26],
        'OOPRG_2B'=>['pre'=>10,'post'=>11,'group'=>'control','n'=>55,'pairs'=>43]];
    $byQuiz=[];foreach($maps as $m){if(isset($byQuiz[$m['quiz_id']]))throw new RuntimeException('Ambiguous mapping.');$byQuiz[$m['quiz_id']]=$m;}
    if(count($maps)!==4)throw new RuntimeException('Mapping scope changed.');
    $attemptRows=$query('SELECT id,user_id,quiz_id,score,total_points,time_spent,is_simulated,created_at,updated_at
        FROM quiz_attempts WHERE quiz_id IN (8,9,10,11) AND created_at<=? ORDER BY id',[$cutoff]);
    $attempts=[];foreach($attemptRows as $a)$attempts[$a['user_id']][$a['quiz_id']][]=$a;
    $recRows=$query('SELECT id,user_id,lab_session_id,quiz_attempt_id,research_experiment_id,trigger_quiz_percentage,status,
        recommended_at,displayed_at,opened_at,created_at,updated_at FROM learning_recommendations WHERE created_at<=? ORDER BY id',[$cutoff]);
    $recs=[];foreach($recRows as $r)$recs[$r['user_id']][]=$r;
    $engRows=$query('SELECT id,learning_recommendation_id,user_id,opened_at,closed_at,last_heartbeat_at,duration_seconds,created_at,updated_at
        FROM recommendation_engagements WHERE created_at<=? ORDER BY id',[$cutoff]);
    $eng=[];foreach($engRows as $e)$eng[$e['learning_recommendation_id']][]=$e;
    $histAdd=function(&$hist,$value){$key=(string)$value;$hist[$key]=($hist[$key]??0)+1;};
    $groups=[];$quality=['invalid_numerical_attempts'=>0,'simulated_attempts_excluded'=>0,'repeat_student_quiz_pairs'=>0,
        'pretest_after_deadline'=>0,'late_pretest_with_posttest'=>0,'pretest_before_publish'=>0,'posttest_outside_window'=>0,
        'posttest_not_later_than_pretest'=>0,'missing_consent_before_pretest'=>0,'conflicting_assignments'=>0,
        'nonroster_attempts_excluded'=>0,'ownership_conflicts'=>0,'null_duration_sessions'=>0,'unclosed_sessions'=>0];
    $seen=[];$known=[];
    foreach($specs as $class=>$spec){
        foreach(['pre'=>'pretest','post'=>'posttest'] as $key=>$type){
            $m=$byQuiz[$spec[$key]]??null;if(!$m||$m['assessment_type']!==$type||!$m['learning_topic_id'])throw new RuntimeException('Invalid assessment mapping.');
        }
        $flow=array_fill_keys(['assigned','consented','pretest','posttest','matched','pre_only','post_only','neither','improved','unchanged','decreased','below70','atleast70','unknown_threshold','below70_matched','atleast70_matched'],0);
        $exposure=array_fill_keys(['eligible_for_recommendations','recommendation_rows','generated_students','displayed_students','opened_students','engaged_students',
            'recommendations_before_post_open','generated_before_post_open_students','displayed_before_post_open_students','engaged_before_post_open_students',
            'timely_engaged_matched_students','engagement_sessions','reported_seconds','engagement_sessions_before_post_open','reported_seconds_before_post_open',
            'engagement_sessions_after_post_completion','students_with_after_post_engagement','recommendations_after_intervention_end','recipients_after_intervention_end',
            'zero_duration_sessions','other_recommendation_students'],0);
        $hists=['matched_pre'=>[],'matched_post'=>[],'matched_change'=>[],'all_available_pre'=>[],'all_available_post'=>[],
            'pre_with_missing_post'=>[]];
        foreach($roster as $person){
            if($person['class_code']!==$class)continue;$flow['assigned']++;
            if($person['group_type']!==$spec['group'] || (bool)$person['recommendations_enabled']!==($spec['group']==='experimental'))throw new RuntimeException('Group treatment changed.');
            if($person['consent_status']!=='consented')continue;$flow['consented']++;
            if(isset($seen[$person['user_id']]))$quality['conflicting_assignments']++;$seen[$person['user_id']]=true;
            if(!$person['consented_at']||$person['consented_at']>$byQuiz[$spec['pre']]['published_at'])$quality['missing_consent_before_pretest']++;
            if($person['assigned_at']>$byQuiz[$spec['pre']]['published_at'])throw new RuntimeException('Late participant assignment.');
            $chosen=[];
            foreach(['pre','post'] as $stage){$qid=$spec[$stage];$known[$person['user_id'].':'.$qid]=true;
                $rows=$attempts[$person['user_id']][$qid]??[];$quality['repeat_student_quiz_pairs']+=(int)(count($rows)>1);
                foreach($rows as $a){
                    if($a['is_simulated']){$quality['simulated_attempts_excluded']++;continue;}
                    if($a['score']===null||$a['total_points']<=0||$a['score']<0||$a['score']>$a['total_points']){$quality['invalid_numerical_attempts']++;continue;}
                    if($a['total_points']!=20||$a['updated_at']!==$a['created_at'])throw new RuntimeException('Score provenance changed.');
                    if($a['created_at']<$byQuiz[$qid]['published_at']){$quality[$stage==='pre'?'pretest_before_publish':'posttest_outside_window']++;continue;}
                    if($a['created_at']>$byQuiz[$qid]['expires_at']){
                        if($stage==='post'){$quality['posttest_outside_window']++;continue;}
                        $quality['pretest_after_deadline']++;
                        // Existing workflow permits completion after close when start preceded it.
                        if(date('Y-m-d H:i:s',strtotime($a['created_at'])-$a['time_spent'])>$byQuiz[$qid]['expires_at'])continue;
                    }
                    $chosen[$stage]=$a; // latest valid by id; no retries exist in audited scope
                }
            }
            $pre=$chosen['pre']??null;$post=$chosen['post']??null;
            $a=$pre?100*$pre['score']/$pre['total_points']:null;$b=$post?100*$post['score']/$post['total_points']:null;
            $flow['pretest']+=(int)($a!==null);$flow['posttest']+=(int)($b!==null);
            if($a!==null)$histAdd($hists['all_available_pre'],$a);if($b!==null)$histAdd($hists['all_available_post'],$b);
            if($a!==null&&$b!==null){
                if($post['created_at']<=$pre['created_at'])$quality['posttest_not_later_than_pretest']++;
                $quality['late_pretest_with_posttest']+=(int)($pre['created_at']>$byQuiz[$spec['pre']]['expires_at']);
                $flow['matched']++;$histAdd($hists['matched_pre'],$a);$histAdd($hists['matched_post'],$b);$histAdd($hists['matched_change'],$b-$a);
                $flow[$b>$a?'improved':($b<$a?'decreased':'unchanged')]++;
            }elseif($a!==null){$flow['pre_only']++;$histAdd($hists['pre_with_missing_post'],$a);}elseif($b!==null)$flow['post_only']++;else $flow['neither']++;
            $low=$a!==null&&$a<70;$flow[$a===null?'unknown_threshold':($low?'below70':'atleast70')]++;
            $flow['below70_matched']+=(int)($low&&$b!==null);$flow['atleast70_matched']+=(int)($a!==null&&!$low&&$b!==null);
            $exposure['eligible_for_recommendations']+=(int)($low&&$spec['group']==='experimental');
            $flags=array_fill_keys(['generated','displayed','opened','engaged','generated_before_post_open','displayed_before_post_open','engaged_before_post_open','after_end','after_post','other'],false);
            foreach($recs[$person['user_id']]??[] as $r){
                if($r['research_experiment_id']!=1||$r['lab_session_id']!=$person['lab_session_id']){$flags['other']=true;continue;}
                if(!$low||!$pre||$r['quiz_attempt_id']!=$pre['id']||$spec['group']!=='experimental')throw new RuntimeException('Recommendation eligibility conflict.');
                $exposure['recommendation_rows']++;$flags['generated']=true;
                foreach(['displayed','opened'] as $f)$flags[$f]=$flags[$f]||($r[$f.'_at']!==null&&$r[$f.'_at']<=$cutoff);
                if($r['recommended_at']<$byQuiz[$spec['post']]['published_at']){$exposure['recommendations_before_post_open']++;$flags['generated_before_post_open']=true;}
                $flags['displayed_before_post_open']=$flags['displayed_before_post_open']||($r['displayed_at']!==null&&$r['displayed_at']>=$pre['created_at']&&$r['displayed_at']<$byQuiz[$spec['post']]['published_at']);
                if($r['recommended_at']>$experiment[0]['intervention_ends_at']){$exposure['recommendations_after_intervention_end']++;$flags['after_end']=true;}
                foreach($eng[$r['id']]??[] as $e){
                    if($e['user_id']!=$person['user_id']){$quality['ownership_conflicts']++;continue;}
                    $flags['engaged']=true;$exposure['engagement_sessions']++;$exposure['reported_seconds']+=(int)$e['duration_seconds'];
                    $quality['null_duration_sessions']+=(int)($e['duration_seconds']===null);$quality['unclosed_sessions']+=(int)($e['closed_at']===null);
                    $exposure['zero_duration_sessions']+=(int)($e['duration_seconds']!==null&&$e['duration_seconds']==0);
                    if($e['opened_at']>=$pre['created_at']&&$e['opened_at']<$byQuiz[$spec['post']]['published_at']){
                        $flags['engaged_before_post_open']=true;$exposure['engagement_sessions_before_post_open']++;$exposure['reported_seconds_before_post_open']+=(int)$e['duration_seconds'];
                    }
                    if($post&&$e['opened_at']>$post['created_at']){$exposure['engagement_sessions_after_post_completion']++;$flags['after_post']=true;}
                }
            }
            foreach(['generated','displayed','opened','engaged','generated_before_post_open','displayed_before_post_open','engaged_before_post_open'] as $f)$exposure[$f.'_students']+=(int)$flags[$f];
            $exposure['timely_engaged_matched_students']+=(int)($flags['engaged_before_post_open']&&$b!==null);
            $exposure['recipients_after_intervention_end']+=(int)$flags['after_end'];$exposure['students_with_after_post_engagement']+=(int)$flags['after_post'];$exposure['other_recommendation_students']+=(int)$flags['other'];
        }
        if($flow['consented']!==$spec['n']||$flow['matched']!==$spec['pairs'])throw new RuntimeException('Reviewed cohort changed; stop.');
        $groups[$class]=['assignment'=>$spec['group'],'flow'=>$flow,'score_frequency_distributions'=>$hists,'exposure'=>$exposure];
    }
    foreach($attemptRows as $a)if(!isset($known[$a['user_id'].':'.$a['quiz_id']]))$quality['nonroster_attempts_excluded']++;
    $sqlChecks=$query("SELECT rg.group_type,COUNT(*) matched_pairs,SUM(100.0*pre.score/pre.total_points) pre_sum,
        SUM(POW(100.0*pre.score/pre.total_points,2)) pre_sum_squares,SUM(100.0*post.score/post.total_points) post_sum,
        SUM(POW(100.0*post.score/post.total_points,2)) post_sum_squares,
        SUM(100.0*post.score/post.total_points-100.0*pre.score/pre.total_points) change_sum,
        SUM(POW(100.0*post.score/post.total_points-100.0*pre.score/pre.total_points,2)) change_sum_squares,
        SUM(post.score>pre.score) improved,SUM(post.score=pre.score) unchanged,SUM(post.score<pre.score) decreased
        FROM research_participants rp JOIN research_groups rg ON rg.id=rp.research_group_id
        JOIN quiz_attempts pre ON pre.user_id=rp.user_id AND pre.quiz_id=IF(rg.group_type='experimental',8,10)
        JOIN quiz_attempts post ON post.user_id=rp.user_id AND post.quiz_id=IF(rg.group_type='experimental',9,11)
        WHERE rg.research_experiment_id=1 AND rp.consent_status='consented' AND pre.is_simulated=0 AND post.is_simulated=0
        AND pre.total_points=20 AND post.total_points=20 AND pre.score BETWEEN 0 AND 20 AND post.score BETWEEN 0 AND 20
        GROUP BY rg.group_type");
    $exceptionCounts=$query("SELECT 'activity_metadata' source,COUNT(*) records FROM activity_logs WHERE lab_session_id IN (4,8)
        AND (log_type REGEXP 'exempt|excus|cancel|withdraw' OR LOWER(content) REGEXP 'exempt|excus|cancel|withdraw')
        UNION ALL SELECT 'attendance_exceptions',COUNT(*) FROM attendance_session_students r JOIN attendance_sessions s ON s.id=r.attendance_session_id
        WHERE s.lab_session_id IN (4,8) AND (r.status='excused' OR s.status='cancelled')");
    if(array_sum(array_column($exceptionCounts,'records'))>0)throw new RuntimeException('Exception evidence requires review.');
    if($quality['conflicting_assignments']||$quality['missing_consent_before_pretest']||$quality['repeat_student_quiz_pairs']||$quality['invalid_numerical_attempts']||$quality['posttest_outside_window']||$quality['posttest_not_later_than_pretest']||$quality['ownership_conflicts'])throw new RuntimeException('Data integrity requires review.');
    $fingerprints=[];foreach(['roster'=>$roster,'assessment_mappings'=>$maps,'assessment_attempts'=>$attemptRows,'recommendations'=>$recRows,'engagements'=>$engRows] as $key=>$rows)$fingerprints[$key]=hash('sha256',json_encode($rows,JSON_PRESERVE_ZERO_FRACTION));
    $pdo->rollBack();
    echo json_encode(['status'=>'verified_read_only_local','audit_cutoff_at'=>$cutoff,'timezone'=>config('app.timezone'),'database'=>'lmms_ccs_db_prod_1018',
        'experiment'=>$experiment[0],'assessment_mappings'=>$maps,'groups'=>$groups,'quality'=>$quality,'exception_scan'=>$exceptionCounts,
        'independent_sql_matched_checks'=>$sqlChecks,'source_record_fingerprints_sha256'=>$fingerprints,
        'source_record_fingerprint_note'=>'Digest of ordered private records retained only in memory; no row-level records or identities exported.',
        'readonly_transaction_rolled_back'=>true,'database_writes'=>0],JSON_THROW_ON_ERROR|JSON_PRETTY_PRINT).PHP_EOL;
} catch(Throwable $e) {
    if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();
    fwrite(STDERR,'Read-only extraction stopped: '.get_class($e).PHP_EOL);exit(1);
}
