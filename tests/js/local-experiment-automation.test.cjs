const test=require('node:test'),assert=require('node:assert/strict');
require('../../public/js/local-experiment-automation.js');
const state=()=>globalThis.localExperimentAutomation([{id:1,groups:[{id:2},{id:3}]}]);

test('new form defaults to question-level topics and retains the examination until mapping is complete',()=>{
 const s=state();assert.equal(s.mode,'question-level');let prevented=false;
 s.prepare({preventDefault(){prevented=true}});assert.equal(prevented,true);assert.equal(s.questions.length,1);
});

test('explicit topic selectors include authorized shared catalog entries and preserve IDs in bulk mapping',()=>{
 const experiments=[{id:1,groups:[{id:2,faculty_id:10,subject_key:'SYSADM'},{id:3,faculty_id:20,subject_key:'SYSADM'}]}];
 const topics=[{id:5,name:'Docker',owner_role:'admin',subject_key:null,created_by:1},{id:6,name:'Docker',owner_role:'professor',subject_key:'SYSADM',created_by:10},{id:7,name:'Docker',owner_role:'admin',subject_key:'OOP',created_by:1}];
 const s=globalThis.localExperimentAutomation(experiments,null,null,null,topics);s.experimentId=1;s.groupA=2;s.groupB=3;
 assert.deepEqual(s.compatibleTopics.map(t=>t.id),[5]);s.rangeTopicId=5;s.chooseRangeTopic();s.rangeStart=1;s.rangeEnd=1;s.applyRange();
 assert.equal(s.questions[0].topic,'Docker');assert.equal(s.questions[0].topic_id,5);assert.equal(s.ranges[0].topic_id,5);
 const field={};s.prepare({target:{querySelector:()=>field}});assert.equal(JSON.parse(field.value).questions[0].topic_id,5);
});
test('bulk ranges are complete and reject overlap without replacing original text or answers',()=>{
 const s=state();s.questions=Array.from({length:6},(_,i)=>({text:'Original '+i,points:1,options:['A','B'],answers:['A'],topic:''}));s.mode='question-level';
 const before=JSON.stringify(s.questions.map(q=>[q.text,q.answers]));s.rangeStart=1;s.rangeEnd=3;s.rangeTopic='Topic A';s.applyRange();assert.equal(s.mappingComplete,false);
 s.rangeStart=3;s.rangeEnd=6;s.rangeTopic='Topic B';s.applyRange();assert.match(s.error,/Overlapping/);assert.equal(s.ranges.length,1);
 s.rangeStart=4;s.applyRange();assert.equal(s.mappingComplete,true);assert.equal(before,JSON.stringify(s.questions.map(q=>[q.text,q.answers])));
});
test('incomplete topic mapping blocks preview; manual entry and legacy mapping remain usable',()=>{
 const s=state();s.mode='question-level';let prevented=false;s.prepare({preventDefault(){prevented=true}});assert(prevented);
 s.mode='quiz-level-composite';const field={};s.prepare({target:{querySelector:()=>field}});assert.equal(JSON.parse(field.value).questions.length,1);
 s.add();assert.equal(s.questions.length,2);s.experimentId=1;assert.equal(s.groups.length,2);
});
test('automatic is default; failed submission takes precedence over an older preview',()=>{
 const initial={reference:{experiment_id:1,group_ids:[2,3]},configuration:{topic_mode:'quiz-level-composite',schedule_mode:'automatic'},exam:{questions:[{number:1,text:'Old question',points:1,options:{A:'Old A',B:'Old B'},answers:['A']}],topics:{}}};
 const fresh=[{text:'Uploaded question',type:'multiple',points:2,options:['One','Two'],answers:['B'],topic:'Fresh topic'}];
 const ranges=[{start:1,end:1,topic:'Fresh topic'}];
 const draft={experiment_id:9,group_ids:[10,11],input_method:'txt',topic_mode:'question-level',schedule_mode:'manual',payload:JSON.stringify({questions:fresh,ranges})};
 const recovered=globalThis.localExperimentAutomation([],initial,draft,{filename:'fresh.txt'});
 assert.deepEqual(recovered.questions,fresh);assert.deepEqual(recovered.ranges,ranges);
 assert.equal(recovered.experimentId,9);assert.equal(recovered.groupA,10);assert.equal(recovered.groupB,11);
 assert.equal(recovered.scheduleMode,'manual');assert.equal(recovered.mode,'question-level');assert.equal(recovered.method,'txt');assert.equal(recovered.upload.filename,'fresh.txt');assert.equal(recovered.upload.total_points,2);
 assert.equal(state().scheduleMode,'automatic');
});
