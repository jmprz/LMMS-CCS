"""Read-only reconciliation of the dedicated full-class simulation and nine CSV/JSON files."""
import csv
import hashlib
import hmac
import json
import re
import sqlite3
import statistics
import zipfile
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
DB = ROOT / 'storage/app/simulation/lmms_ccs_simulation_docker_fullclass_v1.sqlite'
REPORT = ROOT / 'storage/app/simulation-reports/docker-fullclass-v1-statistics-v1'
assert DB.is_file() and not DB.is_symlink() and DB.resolve().parent == (ROOT / 'storage/app/simulation').resolve()
con = sqlite3.connect(DB.as_uri() + '?mode=ro', uri=True)
con.row_factory = sqlite3.Row
con.execute('PRAGMA query_only=ON')
run = con.execute("SELECT payload,state FROM research_simulation_runs WHERE run_id='docker-fullclass-v1'").fetchone()
assert run['state'] == 'simulated'
payload = json.loads(run['payload'])
assert payload['origin'] == 'simulation'
assert payload['configuration']['students_per_group'] == {'experimental': 58, 'control': 51}
metadata = json.loads((REPORT / 'metadata.json').read_text(encoding='utf-8'))
assert metadata['data_origin'] == 'simulation'
assert len(list(REPORT.iterdir())) == 9
for name, digest in metadata['files_sha256'].items():
    assert hashlib.sha256((REPORT / name).read_bytes()).hexdigest() == digest, name
for name, digest in metadata['source_code_sha256'].items():
    assert hashlib.sha256((ROOT / name).read_bytes()).hexdigest() == digest, name

def rows(name):
    with (REPORT / (name + '.csv')).open(encoding='utf-8', newline='') as f:
        return list(csv.DictReader(f))

participants = rows('participant_scores')
assessments = rows('assessment_scores_long')
items = rows('item_responses')
topics = rows('topic_scores')
exposures = rows('recommendation_engagement')
summary = rows('group_summary')
assert len(participants) == 109 and len({r['participant_id'] for r in participants}) == 109
assert len(rows('participation_status')) == 109
assert len(assessments) == 197 and len(items) == 9850 and len(topics) == 985

# The application uses the configured APP_KEY string for HMAC; never print it or linkage values.
env = (ROOT / '.env').read_text(encoding='utf-8-sig')
match = re.search(r'^APP_KEY=(.*)$', env, re.M)
assert match, 'Application key required for internal-only reconciliation'
key = match.group(1).strip().strip('"\'').encode()
def pseudonym(user_id):
    return 'p-' + hmac.new(key, ('p:' + str(user_id)).encode(), hashlib.sha256).hexdigest()[:24]

raw_attempts = con.execute('SELECT qa.*,ra.assessment_type FROM quiz_attempts qa JOIN research_assessments ra ON ra.quiz_id=qa.quiz_id').fetchall()
assert len(raw_attempts) == 197 and all(r['is_simulated'] == 1 for r in raw_attempts)
assert len({(r['user_id'], r['quiz_id']) for r in raw_attempts}) == 197
export_assessment = {(r['participant_id'], r['phase']): r for r in assessments}
export_participant = {r['participant_id']: r for r in participants}
for a in raw_attempts:
    pid, phase = pseudonym(a['user_id']), a['assessment_type']
    exported = export_assessment[(pid, phase)]
    assert float(exported['score']) == a['score']
    assert float(exported['maximum']) == a['total_points']
    assert abs(float(exported['percentage']) - 100 * a['score'] / a['total_points']) < 1e-10
    raw_items = con.execute('SELECT d.*,q.points FROM quiz_attempt_details d JOIN questions q ON q.id=d.question_id WHERE quiz_attempt_id=?', (a['id'],)).fetchall()
    assert len(raw_items) == 50
    assert sum(d['points_earned'] for d in raw_items) == a['score']
    assert sum(d['points_possible'] for d in raw_items) == a['total_points'] == 50
    assert all(d['points_earned'] == d['is_correct'] * d['points'] for d in raw_items)
    for t in con.execute('SELECT tr.*,lt.name FROM quiz_topic_results tr JOIN learning_topics lt ON lt.id=tr.learning_topic_id WHERE quiz_attempt_id=?',(a['id'],)):
        detail = [d for d in raw_items if d['learning_topic_id_snapshot'] == t['learning_topic_id']]
        assert len(detail) == 10 and sum(d['points_earned'] for d in detail) == t['score']
        exported_topic = next(r for r in topics if r['participant_id'] == pid and r['phase'] == phase and r['topic'] == t['name'])
        assert float(exported_topic['percentage']) == t['percentage']
for p in participants:
    if p['matched_pair'] == '1':
        assert float(p['raw_score_gain']) == float(p['posttest_score']) - float(p['pretest_score'])
        assert abs(float(p['percentage_point_gain']) - float(p['posttest_percentage']) + float(p['pretest_percentage'])) < 1e-10
    else:
        assert p['raw_score_gain'] == p['percentage_point_gain'] == ''
for s in summary:
    group = [p for p in participants if p['assigned_group'] == s['assigned_group']]
    pairs = [p for p in group if p['matched_pair'] == '1']
    assert len(group) == int(s['assigned']) and len(pairs) == int(s['matched'])
    for phase in ['pretest', 'posttest']:
        for scope, population in [('matched', pairs), ('all_available', group)]:
            values = [float(p[phase + '_percentage']) for p in population if p[phase + '_percentage'] != '']
            assert abs(statistics.mean(values) - float(s[scope + '_' + phase + '_mean'])) < 1e-10
            assert abs(statistics.stdev(values) - float(s[scope + '_' + phase + '_sd'])) < 1e-10
    gains = [float(p['percentage_point_gain']) for p in pairs]
    assert abs(statistics.mean(gains) - float(s['matched_gain_mean'])) < 1e-10
    assert abs(statistics.stdev(gains) - float(s['matched_gain_sd'])) < 1e-10
    assert sum(v > 0 for v in gains) == int(s['improved'])
    assert sum(v == 0 for v in gains) == int(s['unchanged'])
    assert sum(v < 0 for v in gains) == int(s['decreased'])

# Verify intact copies including private answers internally; output no question text or keys.
copies = []
for quiz in con.execute('SELECT id FROM quizzes ORDER BY id'):
    copy = []
    for q in con.execute('SELECT * FROM questions WHERE quiz_id=? ORDER BY original_number', (quiz['id'],)):
        opts = [(o['option_text'], o['is_correct']) for o in con.execute('SELECT * FROM options WHERE question_id=? ORDER BY id', (q['id'],))]
        assert len(opts) == 4 and sum(o[1] for o in opts) == 1
        copy.append([q['question_text'], q['points'], q['learning_topic_id'], q['original_number'], q['research_item_key'], opts])
    assert len(copy) == 50
    copies.append(copy)
assert len(copies) == 4 and all(c == copies[0] for c in copies)
assert sum(int(p['recommendations_generated']) for p in participants if p['assigned_group'] == 'control') == 0
for table in ['student_feature_snapshots', 'student_risk_predictions', 'risk_predictions', 'subject_grades']:
    assert con.execute('SELECT COUNT(*) FROM ' + table).fetchone()[0] == 0
assert not metadata['warnings']

result = {'data_origin':'simulation', 'run_id':'docker-fullclass-v1', 'students':109, 'pretests':sum(a['phase']=='pretest' for a in assessments),
          'posttests':sum(a['phase']=='posttest' for a in assessments), 'matched_pairs':sum(int(p['matched_pair']) for p in participants),
          'item_responses':len(items), 'topic_results':len(topics), 'unanswered_items':sum(r['answered']=='unanswered' for r in items),
          'zero_pretests':sum(p['pretest_score']!='' and float(p['pretest_score'])==0 for p in participants),
          'recommendations':sum(int(p['recommendations_generated']) for p in participants),
          'engagement_sessions':con.execute('SELECT COUNT(*) FROM recommendation_engagements').fetchone()[0],
          'participants_engaged':sum(int(p['resources_accessed'])>0 for p in participants),
          'generated_but_not_accessed':sum(int(p['recommendations_generated'])>0 and int(p['resources_accessed'])==0 for p in participants),
          'partially_accessed':sum(0<int(p['resources_accessed'])<int(p['recommendations_generated']) for p in participants),
          'recorded_review_seconds':sum(int(p['recorded_review_seconds']) for p in participants),
          'before_open_seconds':sum(int(p['before_posttest_open_seconds']) for p in participants),
          'before_completion_seconds':sum(int(p['before_individual_posttest_completion_seconds']) for p in participants),
          'after_completion_seconds':sum(int(p['after_individual_posttest_completion_seconds']) for p in participants),
          'nine_export_files_verified':True,'stored_score_reconciliation':True,'topic_reconciliation':True,'means_and_sample_sd_verified':True,
          'identical_four_examinations':True,'control_recommendations':0,'database_query_only':True,'group_summary':summary}
destination = ROOT / 'storage/app/simulation/fullclass-verification.json'
assert not destination.exists(), 'Verification report already exists; do not overwrite silently'
destination.write_text(json.dumps(result,indent=2),encoding='utf-8')
archive=REPORT.parent/'SIMULATION-docker-fullclass-v1-statistics.zip'
with zipfile.ZipFile(archive,'x',compression=zipfile.ZIP_DEFLATED) as z:
    for path in sorted(REPORT.iterdir()): z.write(path,path.name)
with zipfile.ZipFile(archive) as z:
    assert len(z.namelist())==9 and z.testzip() is None
    assert all(z.read(path.name)==path.read_bytes() for path in REPORT.iterdir())
result['archive_sha256']=hashlib.sha256(archive.read_bytes()).hexdigest()
print(json.dumps(result,indent=2))
