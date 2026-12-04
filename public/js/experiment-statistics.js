globalThis.LMMSExperimentStatisticsData = JSON.parse(document.getElementById('experiment-statistics-data').textContent);

function experimentResults(rows) { return { rows, topics: globalThis.LMMSExperimentStatisticsData.topic_scores, search:'',group:'',completion:'',sort:'participant_id',page:1,
 number(v){return v===null||v===undefined?'Not Available':typeof v==='number'?Number(v.toFixed(2)):v},
 get filtered(){return this.rows.filter(r=>(!this.group||r.assigned_group===this.group)&&(r.participant_id+' '+(r.display_name||'')).toLowerCase().includes(this.search.toLowerCase())&&(!this.completion||(this.completion==='matched'?r.matched_pair:!r.matched_pair))).sort((a,b)=>a[this.sort]===null?1:b[this.sort]===null?-1:a[this.sort]<b[this.sort]?-1:a[this.sort]>b[this.sort]?1:0)}, get visible(){return this.filtered.slice((this.page-1)*10,this.page*10)} } }
document.addEventListener('DOMContentLoaded',()=>{
 if(!window.Chart)return;
 const data=globalThis.LMMSExperimentStatisticsData, groups=data.group_summary, labels=groups.map(g=>g.assigned_group), colors=['#2563eb','#d97706'];
 const make=(i,type,labels,sets,options={})=>{const el=document.querySelector('[data-experiment-chart="'+i+'"]'); if(el)new Chart(el,{type,data:{labels,datasets:sets},options:{responsive:true,maintainAspectRatio:false,...options}})};
 const set=(label,key,color)=>({label,data:groups.map(g=>g[key]),backgroundColor:color});
 make(0,'bar',labels,[set('Matched pretest %','matched_pretest_mean',colors[0]),set('Matched posttest %','matched_posttest_mean',colors[1])]);
 make(1,'bar',labels,[set('Matched mean gain (pp)','matched_gain_mean',colors[0])]);
 const bins=['0â€“19','20â€“39','40â€“59','60â€“79','80â€“100'];
 make(2,'bar',bins,['pretest','posttest'].map((phase,i)=>({label:phase,backgroundColor:colors[i],data:bins.map((_,j)=>data.assessment_scores_long.filter(r=>r.phase===phase&&Math.min(4,Math.floor(r.percentage/20))===j).length)})));
 make(3,'scatter',[],labels.map((g,i)=>({label:g,backgroundColor:colors[i],data:data.participant_scores.filter(r=>r.assigned_group===g&&r.matched_pair).map(r=>({x:r.pretest_percentage,y:r.posttest_percentage}))})),{scales:{x:{title:{display:true,text:'Pretest %'}},y:{title:{display:true,text:'Posttest %'}}}});
 const topics=[...new Set(data.topic_scores.map(t=>t.topic))];
 make(4,'bar',topics,labels.flatMap((g,i)=>['pretest','posttest'].map(phase=>({label:g+' '+phase+' (all available)',backgroundColor:phase==='pretest'?colors[i]:['#93c5fd','#fcd34d'][i],data:topics.map(t=>{const a=data.topic_scores.filter(r=>r.topic===t&&r.assigned_group===g&&r.phase===phase);return a.length?a.reduce((s,r)=>s+r.percentage,0)/a.length:null})}))));
 make(5,'bar',labels,[set('Consented','consented',colors[0]),set('Pre completed','pretest_completed','#059669'),set('Post completed','posttest_completed',colors[1]),set('Matched','matched','#7c3aed')]);
 make(6,'bar',labels,[set('Score eligible','score_eligible',colors[0]),set('Intervention eligible','intervention_eligible','#7c3aed'),set('Generated','recommended_participants',colors[1]),set('Engaged','engaged_participants','#059669')]);
});

globalThis.experimentResults = experimentResults;
