function localExperimentAutomation(experiments, initial=null, draft=null, uploaded=null, topicCatalog=[]) {
    let restored=null;
    try {const value=JSON.parse(draft?.payload||'null');if(Array.isArray(value?.questions)&&value.questions.length&&value.questions.every(q=>q&&typeof q.text==='string'&&Array.isArray(q.options)&&Array.isArray(q.answers)))restored=value;}catch (_) {}
    const questions=restored?restored.questions.map(q=>({...q,topic:q.topic||''})):initial?initial.exam.questions.map(q=>({...q,options:Object.values(q.options),topic:initial.exam.topics[q.number]||'',topic_id:initial.exam.topic_ids?.[q.number]||''})):[{text:'',type:'multiple',points:1,options:['','','',''],answers:['A'],topic:''}];
    const source=uploaded||initial?.upload_source;
    const upload=source?{filename:source.filename,question_count:questions.length,choice_count:questions.reduce((n,q)=>n+q.options.length,0),correct_count:questions.reduce((n,q)=>n+q.answers.length,0),total_points:questions.reduce((n,q)=>n+Number(q.points),0)}:null;
    return {experiments,topicCatalog,rangeTopicId:'',experimentId:draft?.experiment_id??initial?.reference.experiment_id??'',groupA:draft?.group_ids?.[0]??initial?.reference.group_ids?.[0]??'',groupB:draft?.group_ids?.[1]??initial?.reference.group_ids?.[1]??'',method:draft?.input_method??(initial?.upload_source?'txt':'manual'),mode:draft?.topic_mode??initial?.configuration.topic_mode??'question-level',scheduleMode:draft?.schedule_mode??initial?.configuration.schedule_mode??'automatic',questions,ranges:Array.isArray(restored?.ranges)?restored.ranges:[],rangeStart:1,rangeEnd:10,rangeTopic:'',error:'',upload,busy:false,
        get selected(){return this.experiments.find(e=>String(e.id)===String(this.experimentId))},
        get groups(){return this.selected?.groups||[]},
        get compatibleTopics(){const selected=this.groups.filter(g=>[String(this.groupA),String(this.groupB)].includes(String(g.id)));return this.topicCatalog.filter(t=>selected.length===2&&selected.every(g=>(!t.subject_key&&t.owner_role==='admin')||(t.subject_key===g.subject_key&&(t.owner_role==='admin'||String(t.created_by)===String(g.faculty_id)))));},
        chooseTopic(q){const t=this.compatibleTopics.find(t=>String(t.id)===String(q.topic_id));if(t)q.topic=t.name;this.ranges=[];},
        chooseRangeTopic(){const t=this.compatibleTopics.find(t=>String(t.id)===String(this.rangeTopicId));if(t)this.rangeTopic=t.name;},
        get mappingComplete(){return this.mode!=='question-level'||this.questions.every(q=>q.topic.trim()!=='')},
        get points(){return this.questions.reduce((s,q)=>s+Number(q.points),0)},
        add(){this.questions.push({text:'',type:'multiple',points:1,options:['','','',''],answers:['A'],topic:''});this.ranges=[]},
        applyRange(){this.error='';const first=Number(this.rangeStart),last=Number(this.rangeEnd);if(!Number.isInteger(first)||!Number.isInteger(last)||first<1||last<first||last>this.questions.length||!this.rangeTopic.trim()){this.error='Select a valid question range and topic.';return}
            if(this.ranges.some(r=>first<=r.end&&last>=r.start)){this.error='Overlapping ranges are not allowed.';return}
            this.ranges.push({start:first,end:last,topic:this.rangeTopic.trim(),...(this.rangeTopicId?{topic_id:Number(this.rangeTopicId)}:{})});for(let i=first-1;i<last;i++){this.questions[i].topic=this.rangeTopic.trim();this.questions[i].topic_id=this.rangeTopicId||'';}},
        async importFile(input,url,token,points){this.error='';if(!input.files?.[0]){this.error='Choose a TXT examination.';return}this.busy=true;
            try{const body=new FormData();body.append('examination',input.files[0]);body.append('points',points);body.append('_token',token);
                const response=await fetch(url,{method:'POST',body,headers:{'Accept':'application/json'},credentials:'same-origin'});const data=await response.json();if(!response.ok)throw Error(Object.values(data.errors||{}).flat().join(' ')||'Import validation failed.');this.questions=data.questions;this.upload=data;this.ranges=[];
            }catch(e){this.error=e.message||'TXT preview unavailable.'}finally{this.busy=false}},
        prepare(event){if(!this.mappingComplete){event.preventDefault();this.error='Complete every question topic before preview.';return}event.target.querySelector('[name=payload]').value=JSON.stringify({questions:this.questions,ranges:this.ranges});}
    };
}
globalThis.localExperimentAutomation=localExperimentAutomation;
