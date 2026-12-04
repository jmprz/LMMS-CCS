"""Authenticated loopback HTTP checks, not visual browser or concurrency testing."""
import http.cookiejar
import io
import json
import re
import statistics
import time
import urllib.error
import urllib.parse
import urllib.request
import zipfile
from pathlib import Path

ROOT=Path(__file__).resolve().parents[2]
BASE='http://127.0.0.1:8878'
password=json.loads((ROOT/'storage/app/simulation/phase2-browser-credentials.json').read_text(encoding='utf-8-sig'))['password']
class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*args,**kwargs): return None

results=[]
for role,case in [('admin','admin'),('professor','professor'),('student','experimental-0'),('student','experimental-1'),('student','experimental-6'),('student','control-0')]:
    op=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()),NoRedirect())
    page=op.open(BASE+'/login').read().decode('utf-8')
    assert 'SIMULATION' in page
    token=re.search(r'name="_token" value="([^"]+)"',page).group(1)
    try:op.open(BASE+'/login',urllib.parse.urlencode({'_token':token,'school_id':'SIM-docker-fullclass-v1-'+case,'password':password}).encode())
    except urllib.error.HTTPError as e: assert e.code==302
    path='/experiment-statistics/1' if role!='student' else '/student/learning-roadmap'
    started=time.perf_counter(); response=op.open(BASE+path); page=response.read().decode('utf-8'); elapsed=time.perf_counter()-started
    assert response.status==200 and 'SIMULATION' in page
    row={'role':role,'case':case,'status':200,'simulation_banner':True,'response_seconds':elapsed,'response_bytes':len(page.encode('utf-8'))}
    if role!='student':
        assert 'Assessment & Intervention Analytics' in page
        row['chart_canvases']=page.count('data-experiment-chart=');assert row['chart_canvases']==7
        data=json.loads(re.search(r'id="experiment-statistics-data">(.*?)</script>',page,re.S).group(1))
        assert len(data['participant_scores'])==109
        row['participants_in_chart_data']=109
        archive=op.open(BASE+'/experiment-statistics/1/export').read()
        with zipfile.ZipFile(io.BytesIO(archive)) as z: assert len(z.namelist())==9 and z.testzip() is None
        row['zip_files']=9
        if role=='admin':
            samples=[]
            for _ in range(5):
                start=time.perf_counter();op.open(BASE+path).read();samples.append(time.perf_counter()-start)
            row['five_warm_get_seconds']={'min':min(samples),'median':statistics.median(samples),'max':max(samples)}
            (ROOT/'storage/app/simulation/fullclass-chart-data.json').write_text(json.dumps(data),encoding='utf-8')
            page=op.open(BASE+'/admin/research-experiments?experiment=1').read().decode('utf-8')
            assert 'Assessment & Intervention Analytics' in page
            row['existing_admin_page_status']=200
    else:
        assert 'Learning Roadmap' in page
        row['topic_feedback']='Topic review needs' in page
        if case.startswith('control'): assert not row['topic_feedback']
        try:op.open(BASE+'/experiment-statistics/1/export');raise AssertionError('Student export allowed')
        except urllib.error.HTTPError as e:assert e.code==403
        row['export_denied']=True
    results.append(row)
out=ROOT/'storage/app/simulation/fullclass-http-verification.json'
assert not out.exists()
out.write_text(json.dumps(results,indent=2),encoding='utf-8')
print(json.dumps(results,indent=2))
