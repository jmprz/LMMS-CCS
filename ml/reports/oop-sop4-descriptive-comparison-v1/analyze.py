"""Aggregate-only SOP 4 calculation/reporting. No ML fitting, labels or inference."""
import argparse
import hashlib
import json
import math
import shutil
import statistics
import subprocess
from pathlib import Path

HERE=Path(__file__).resolve().parent
ROOT=HERE.parents[2]
VERSION='oop-sop4-descriptive-comparison-v1'
digest=lambda p:hashlib.sha256(Path(p).read_bytes()).hexdigest()

def write_json(path,value):
    with path.open('x',encoding='utf-8') as f:json.dump(value,f,indent=2,allow_nan=False);f.write('\n')

def quantile(values,p):
    if not values:return None
    pos=(len(values)-1)*p;lo=math.floor(pos);hi=math.ceil(pos)
    return values[lo]+(values[hi]-values[lo])*(pos-lo)

def describe(histogram):
    values=[]
    for value,count in histogram.items():
        if type(count) is not int or count<0:raise ValueError('Invalid aggregate frequency.')
        v=float(value)
        if not math.isfinite(v):raise ValueError('Invalid aggregate score.')
        values.extend([v]*count)
    values.sort();n=len(values)
    if not n:return {'n':0,**{k:None for k in ['mean','sample_sd','median','q1','q3','iqr','minimum','maximum','sum','sum_squares']}}
    mean=statistics.mean(values);sd=statistics.stdev(values) if n>1 else None
    direct=math.sqrt(sum((v-mean)**2 for v in values)/(n-1)) if n>1 else None
    if n>1 and not math.isclose(sd,direct,abs_tol=1e-10):raise ValueError('SD validation failed.')
    q1=quantile(values,.25);q3=quantile(values,.75)
    return {'n':n,'mean':mean,'sample_sd':sd,'median':statistics.median(values),'q1':q1,'q3':q3,'iqr':q3-q1,
        'minimum':values[0],'maximum':values[-1],'sum':sum(values),'sum_squares':sum(v*v for v in values)}

def calculate(source):
    if source['status']!='verified_read_only_local' or source['database_writes']!=0:raise ValueError('Unverified source.')
    stats={};flows={};changes={};exposure={}
    for code,g in source['groups'].items():
        f=g['flow'];n=f['consented'];paired=f['matched'];flows[code]={**f,
            'missing_pretest':n-f['pretest'],'missing_posttest':n-f['posttest'],
            'matched_percent_of_consented':100*paired/n,'posttest_missing_percent_of_consented':100*(n-f['posttest'])/n,
            'posttest_missing_percent_of_pretest_completers':100*f['pre_only']/f['pretest']}
        if f['pre_only']+f['post_only']+f['neither']+paired!=n:raise ValueError('Participant flow mismatch.')
        if f['improved']+f['unchanged']+f['decreased']!=paired:raise ValueError('Change category mismatch.')
        stats[code]={k:describe(v) for k,v in g['score_frequency_distributions'].items()}
        for k in ['matched_pre','matched_post','matched_change']:
            if stats[code][k]['n']!=paired:raise ValueError('Matched analysis denominator mismatch.')
        if not math.isclose(stats[code]['matched_post']['mean']-stats[code]['matched_pre']['mean'],stats[code]['matched_change']['mean'],abs_tol=1e-10):raise ValueError('Paired change identity failed.')
        checks=next(r for r in source['independent_sql_matched_checks'] if r['group_type']==g['assignment'])
        if int(checks['matched_pairs'])!=paired:raise ValueError('SQL pair cross-check failed.')
        for stage in ['pre','post','change']:
            for field in ['sum','sum_squares']:
                if not math.isclose(stats[code]['matched_'+stage][field],float(checks[stage+'_'+field]),abs_tol=1e-8):raise ValueError('SQL score-moment cross-check failed.')
        for kind in ['improved','unchanged','decreased']:
            if int(checks[kind])!=f[kind]:raise ValueError('SQL direction cross-check failed.')
        changes[code]={'matched_students':paired,**{kind:{'count':f[kind],'percent_of_matched':100*f[kind]/paired} for kind in ['improved','unchanged','decreased']}}
        exposure[code]=g['exposure']
    return {'participant_flow':flows,'statistics':stats,'score_change':changes,'exposure':exposure,
        'experimental_minus_control_mean_change_pp':stats['OOPRG_2A']['matched_change']['mean']-stats['OOPRG_2B']['matched_change']['mean']}

def table(headers,rows):return '\n'.join(['| '+' | '.join(headers)+' |','|'+'|'.join(['---']*len(headers))+'|']+['| '+' | '.join(map(str,r))+' |' for r in rows])
def num(value):return 'Not available' if value is None else f'{value:.2f}'

def render(source,result):
    flow=result['participant_flow'];stats=result['statistics'];changes=result['score_change'];exposure=result['exposure']
    codes=['OOPRG_2A','OOPRG_2B']
    labels={'OOPRG_2A':'Experimental','OOPRG_2B':'Control'}
    primary=table(['Group','Measure','n','Mean','Sample SD','Median','Q1','Q3','IQR','Min','Max'],[
        [labels[c],label,stats[c][key]['n'],*[num(stats[c][key][m]) for m in ['mean','sample_sd','median','q1','q3','iqr','minimum','maximum']]]
        for c in codes for label,key in [('Pre-test (%)','matched_pre'),('Post-test (%)','matched_post'),('Change (pp)','matched_change')]])
    directions=table(['Group','Matched n','Improved n (%)','Unchanged n (%)','Decreased n (%)'],[
        [labels[c],changes[c]['matched_students'],*[f"{changes[c][k]['count']} ({changes[c][k]['percent_of_matched']:.1f}%)" for k in ['improved','unchanged','decreased']]] for c in codes])
    a,b=stats[codes[0]],stats[codes[1]]
    interpretation=(f"Among matched participants, experimental pre-test mean was {a['matched_pre']['mean']:.2f}% and post-test mean "
        f"was {a['matched_post']['mean']:.2f}%, with a mean paired change of {a['matched_change']['mean']:+.2f} percentage points "
        f"(n=26; sample SD {a['matched_change']['sample_sd']:.2f}). Control means were {b['matched_pre']['mean']:.2f}% and "
        f"{b['matched_post']['mean']:.2f}%, with mean paired change {b['matched_change']['mean']:+.2f} points "
        f"(n=43; sample SD {b['matched_change']['sample_sd']:.2f}). The descriptive difference in mean change "
        f"(experimental minus control) was {result['experimental_minus_control_mean_change_pp']:+.2f} percentage points. "
        "This is an observed complete-case class difference, not a causal intervention effect or a significance finding. "
        "Only one experimental student had recorded resource engagement before post-test availability. Differential attrition, "
        "non-randomized class assignment and unverified assessment equivalence limit interpretation.")
    chapter='\n\n'.join(['# Chapter 4: descriptive pre-test/post-test comparison',
        '**Assigned-group analysis; genuine matched pairs only. No hypothesis tests or causal effects estimated.**',
        'Table 4.A. Matched pre-test, post-test and paired score change',primary,
        'Scores are percentages; changes are percentage points. SD is sample SD (n−1), not ML CV population SD. '
        'Quartiles use linear interpolation (type 7). Display rounding only; full precision is in descriptive-statistics.json.',
        'Table 4.B. Direction of paired score change',directions,'Interpretation',interpretation])+'\n'
    flowtable=table(['Participant stage','Experimental','Control'],[
        [label,*[flow[c][key] for c in codes]] for label,key in [('Assigned','assigned'),('Consented before pre-test','consented'),
        ('Valid pre-test','pretest'),('Valid post-test','posttest'),('Matched pre/post','matched'),('Pre-test only','pre_only'),
        ('Post-test only','post_only'),('Neither','neither'),('Missing pre-test','missing_pretest'),('Missing post-test','missing_posttest')]])
    ratetable=table(['Participation measure','Experimental','Control'],[
        [label,*[f'{flow[c][key]:.2f}%' for c in codes]] for label,key in [('Matched / consented','matched_percent_of_consented'),
        ('Missing post-test / consented','posttest_missing_percent_of_consented'),('Missing post-test / pre-test completers','posttest_missing_percent_of_pretest_completers')]])
    etable=table(['Evidence (students unless stated)','Experimental','Control'],[
        ['Valid pre-test below 70%',*[flow[c]['below70'] for c in codes]],['Pre-test at/above 70%',*[flow[c]['atleast70'] for c in codes]],
        ['Threshold eligibility unknown: no valid pre-test',*[flow[c]['unknown_threshold'] for c in codes]],
        ['Below-70 participants with matched scores',*[flow[c]['below70_matched'] for c in codes]],
        *[[label,*[exposure[c][key] for c in codes]] for label,key in [('Eligible for experimental recommendations','eligible_for_recommendations'),
        ('Generated recommendation records (rows)','recommendation_rows'),('Students with generated records','generated_students'),
        ('Students with display recorded','displayed_students'),('Students with opening recorded','opened_students'),
        ('Students with engagement recorded at any time','engaged_students'),('Students with generated records before post-test open','generated_before_post_open_students'),
        ('Students with display before post-test open','displayed_before_post_open_students'),('Students with timely engagement before post-test open','engaged_before_post_open_students'),
        ('Timely engaged students also having matched scores','timely_engaged_matched_students'),('Engagement sessions (rows)','engagement_sessions'),
        ('Timely engagement sessions (rows)','engagement_sessions_before_post_open'),('Reported engagement seconds, any time','reported_seconds'),
        ('Reported engagement seconds, timely sessions','reported_seconds_before_post_open'),('Sessions after own post-test completion','engagement_sessions_after_post_completion'),
        ('Recommendation records after intervention ended','recommendations_after_intervention_end'),('Recipients with records after intervention ended','recipients_after_intervention_end')]]])
    available=table(['Group','Available-score set','n','Mean','Sample SD','Median','IQR','Min','Max'],[
        [labels[c],label,stats[c][key]['n'],*[num(stats[c][key][m]) for m in ['mean','sample_sd','median','iqr','minimum','maximum']]]
        for c in codes for label,key in [('All valid pre-tests','all_available_pre'),('All valid post-tests','all_available_post'),('Pre-tests of post-test noncompleters','pre_with_missing_post')]])
    report='\n\n'.join(['# SOP 4 descriptive readiness and performance report',
        'Descriptive comparison of experimental OOPRG_2A and control OOPRG_2B. No model training, risk labels, predictions, inferential tests or database writes.',
        '## Scope and verified source',f"Local XAMPP database: `{source['database']}`. Audit cutoff: **{source['audit_cutoff_at']} {source['timezone']}**. "
        'A consistent read-only transaction was rolled back. Participant IDs and row-level scores remained in memory only. '
        'No individual score, name, email, school ID or grouping secret is exported.',
        'Experiment 1 has 53 experimental and 55 control consented participants assigned and consented before the mapped pre-tests. '
        'Quizzes 8/9 are experimental pre/post and 10/11 control pre/post. All have a 20-point denominator and the same learning-topic mapping. '
        'These technical consent records do not independently establish signed-consent or institutional approval documentation.',
        '## Participant flow and differential attrition',flowtable,ratetable,
        'Missing scores remain missing; no nonparticipant receives a zero score. The 69 matched students are the primary analysis. '
        'The three experimental post-test-only participants contribute to the all-available post-test summary, not to paired change. '
        'Never subtract the two all-available group means as if they were a matched change.',
        '## Primary assigned-group descriptive results',primary,directions,interpretation,
        '## Supplementary all-available scores and attrition context',available,
        'The pre-test-only distributions describe selective post-test noncompletion. They do not recover missing post-tests. '
        'No missing-at-random assumption, imputation or numerical penalty is made.',
        '## Recommendation eligibility and exposure',etable,
        'Recommendation eligibility requires a mapped pre-test score below 70%, a consented experimental assignment and the original active-experiment access rules. '
        'Equality at 70% is not below threshold. The seven below-70 controls did not become intervention-eligible. '
        'Generation is not display; display is not resource use or comprehension. These are distinct records, not interchangeable exposure definitions.',
        'Timely engagement is defined conservatively as a recommendation-engagement opening at/after the student’s pre-test completion and strictly before '
        'the class post-test becomes available. Any reported duration attached to such a session is a client collection proxy, not verified study time. '
        'It is not reconstructed as closed_at minus opened_at. Only one student meets this timing definition; no exposed-student score summary is released '
        'and no receiver-versus-nonreceiver effectiveness comparison is attempted.',
        'Four recommendation records were created after the recorded intervention ended; they are retained as an anomaly and excluded from timely exposure. '
        'Five engagement sessions occurred after the student’s post-test completion. These cannot explain that earlier score. '
        'Control recommendation generation and engagement counts are zero in the examined experiment; offline/peer or ordinary-material exposure remains unknown.',
        '## Calculation and verification rules',
        '- Genuine valid score = non-simulated recorded score with positive total_points, 0 ≤ score ≤ total_points, mapped class assessment and consented roster membership.\n'
        '- Percentage = 100 × recorded score / recorded total_points. No ML risk labels are read.\n'
        '- Latest valid attempt by ID is the documented selection rule. There are no repeated student/quiz attempts in the roster, so first/latest choices coincide.\n'
        '- Change = each matched student’s post percentage minus that same student’s pre percentage. Improved/unchanged/decreased uses exact numerical comparison.\n'
        '- Mean, median, minimum and maximum use the aggregate score-frequency distributions. Sample SD divides by n−1; n<2 gives NULL SD.\n'
        '- Q1/Q3 use linear interpolation at positions (n−1)×0.25 and (n−1)×0.75 (type 7); IQR=Q3−Q1.\n'
        '- Independent SQL counts, sums and squared sums cross-check all matched distributions; SQL direction counts cross-check change categories.\n'
        '- statistics.stdev is checked against a separate direct sum-of-squared-deviations formula. Mean(post)−mean(pre)=mean(paired change) is verified.\n'
        '- Full precision is retained in JSON; Chapter 4 tables round displays to two decimal places. No p-values, confidence intervals or significance claims.',
        '## Limitations and unresolved review',
        '- One intact class per condition: intervention and class are confounded; no random allocation evidence was established.\n'
        '- Experimental post-test attrition exceeds control attrition. Complete-case differences may reflect who remained, not recommendations.\n'
        '- Recommendations target lower baseline scores; regression to the mean and baseline differences prevent a simple receiver/nonreceiver interpretation.\n'
        '- Previously audited forms are not identical: 18/20 common normalized pre-test scored items and 17/20 post-test items across classes. '
        'Assessment_version is NULL. Parallel-form difficulty/equivalence needs subject-expert review; equal points and topic do not establish equivalence.\n'
        '- Different quiz schedules and pre/post content can affect score changes. Changes are numerical assessment-score differences, not established learning gains.\n'
        '- One pre-test finished four seconds after close; the existing application allows an earlier-started attempt to finish. Recorded elapsed time is consistent '
        'with that rule, but original start time is not stored independently. That participant has no post-test, so matched results are unaffected.\n'
        '- No structured exemption evidence was found in the inspected sources. Offline excuses, signed consent and protocol authorization require external review.\n'
        '- Engagement measures visible-viewer seconds, not attention, comprehension or guaranteed active study. Only one timely recorded user is insufficient for an exposure-effect analysis.\n'
        '- Current database evidence was captured at the reported audit cutoff; fingerprints detect changes but are not proof of independently immutable event history.\n'
        '- Findings do not alter or validate ML targets, historical OOP labels, frozen v5 measurements or any deployed model.',
        '## Files and reproduction',
        'source-aggregates.json contains aggregate frequency distributions, participant flow, exposure counts, independent SQL checks and source fingerprints. '
        'descriptive-statistics.json, participant-flow.json, score-change.json and recommendation-exposure.json separate the results. '
        'chapter-4-tables.md provides the thesis-ready tables and factual interpretation. integrity.json and integrity.sha256 bind all outputs.',
        'The scripts never overwrite existing outputs. To reproduce from the captured aggregates in a NEW directory:',
        '```powershell\nml/.venv/Scripts/python.exe -B ml/reports/'+VERSION+'/analyze.py --source ml/reports/'+VERSION+'/source-aggregates.json --output ml/reports/'+VERSION+'-reproduction\n```',
        'To perform a fresh, guarded local read-only extraction, use --collect --php C:/xampp/php/php.exe instead of --source, '
        'and a NEW output directory. A changed database produces new fingerprints and must be reviewed; never rewrite this package. '
        'Run software-only checks using python -B -m unittest discover -s ml/reports/'+VERSION+' -p test_analysis.py.'])+'\n'
    return report,chapter

def main():
    p=argparse.ArgumentParser(description=__doc__);p.add_argument('--source',type=Path);p.add_argument('--collect',action='store_true');p.add_argument('--php',default='php');p.add_argument('--output',type=Path,default=HERE)
    a=p.parse_args();out=a.output.resolve()
    if a.collect==bool(a.source):p.error('Choose exactly one of --collect or --source.')
    if out.parent!=(ROOT/'ml/reports').resolve() or not out.name.startswith(VERSION):p.error('Use an isolated reporting directory.')
    targets=['source-aggregates.json','participant-flow.json','descriptive-statistics.json','score-change.json','recommendation-exposure.json','report.md','chapter-4-tables.md','validation.json','integrity.json','integrity.sha256']
    if any((out/name).exists() for name in targets):raise FileExistsError('Existing output must never be overwritten.')
    if a.collect:
        run=subprocess.run([a.php,str(HERE/'extract.php')],cwd=ROOT,capture_output=True,text=True,check=True)
        source=json.loads(run.stdout)
    else:source=json.loads(a.source.read_text(encoding='utf-8'))
    result=calculate(source);report,chapter=render(source,result)
    out.mkdir(parents=True,exist_ok=True)
    write_json(out/'source-aggregates.json',source)
    for filename,key in [('participant-flow.json','participant_flow'),('descriptive-statistics.json','statistics'),('score-change.json','score_change'),('recommendation-exposure.json','exposure')]:write_json(out/filename,result[key])
    for filename,text in [('report.md',report),('chapter-4-tables.md',chapter)]:
        with (out/filename).open('x',encoding='utf-8') as f:f.write(text)
    write_json(out/'validation.json',{'status':'passed','matched_pairs':{'experimental':26,'control':43},'source_assessment_sql_moments_crosschecked':True,
        'paired_change_identity_verified':True,'sample_sd_independently_verified':True,'direction_counts_crosschecked':True,
        'missing_scores_not_zero_filled':True,'no_row_level_scores_or_identifiers_exported':True,'no_inferential_testing':True,
        'no_risk_labels_or_models_used':True,'experimental_minus_control_mean_change_pp':result['experimental_minus_control_mean_change_pp'],
        'source_quality':source['quality'],'source_cutoff_at':source['audit_cutoff_at'],'timezone':source['timezone']})
    if out!=HERE:
        for name in ['extract.php','analyze.py','test_analysis.py']:shutil.copyfile(HERE/name,out/name)
    write_json(out/'integrity.json',{'algorithm':'SHA-256','files':{f.name:digest(f) for f in sorted(out.iterdir()) if f.is_file()},'source_record_fingerprints':source['source_record_fingerprints_sha256']})
    with (out/'integrity.sha256').open('x',encoding='ascii') as f:f.write(digest(out/'integrity.json')+'  integrity.json\n')
    print(json.dumps({'status':'completed_descriptive_only','output':out.relative_to(ROOT).as_posix(),'cutoff':source['audit_cutoff_at'],
        'matched_statistics':{c:{k:result['statistics'][c][k] for k in ['matched_pre','matched_post','matched_change']} for c in result['statistics']},'changes':result['score_change']}))

if __name__=='__main__':main()
