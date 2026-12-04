const test = require('node:test');
const assert = require('node:assert/strict');
const vm = require('node:vm');
const fs = require('node:fs');
const source = fs.readFileSync('public/js/experiment-statistics.js', 'utf8');
function load(data, chart = true) {
    let ready; const charts = [];
    const context = {document: {getElementById: () => ({textContent: JSON.stringify(data)}),
        addEventListener: (_, fn) => { ready = fn; }, querySelector: selector => ({selector})},
        window: {}, Chart: class {constructor(el, config) {charts.push(config);}}};
    if (chart) context.window.Chart = context.Chart;
    vm.createContext(context); vm.runInContext(source, context); ready();
    return {context, charts};
}
const data = {group_summary: [{assigned_group:'experimental',matched_pretest_mean:0,matched_posttest_mean:70,matched_gain_mean:70}, {assigned_group:'control',matched_pretest_mean:null,matched_posttest_mean:null,matched_gain_mean:null}],
    participant_scores:[{participant_id:'p-1',assigned_group:'experimental',matched_pair:1,pretest_percentage:0,posttest_percentage:70},{participant_id:'p-2',assigned_group:'control',matched_pair:0,pretest_percentage:null,posttest_percentage:null}],
    topic_scores:[{participant_id:'p-1',assigned_group:'experimental',phase:'pretest',topic:'A',percentage:0},{participant_id:'p-1',assigned_group:'experimental',phase:'posttest',topic:'A',percentage:70}],
    assessment_scores_long:[{phase:'pretest',percentage:0},{phase:'posttest',percentage:70}]};
test('seven descriptive charts preserve zero/null and distinguish topic phases', () => {
    const {charts} = load(data); assert.equal(charts.length,7);
    assert.equal(charts[0].data.datasets[0].data[0],0); assert.equal(charts[0].data.datasets[0].data[1],null);
    assert.equal(charts[4].data.datasets.length,4); assert.equal(charts[4].data.datasets[0].data[0],0); assert.equal(charts[4].data.datasets[1].data[0],70);
});
test('participant filtering pagination and null/zero formatting remain distinct', () => {
    const {context} = load(data); const state = context.experimentResults(data.participant_scores);
    assert.equal(state.number(null),'Not Available'); assert.equal(state.number(0),0);
    state.group='control'; assert.equal(state.filtered.length,1); assert.equal(state.visible[0].participant_id,'p-2');
    state.group=''; state.completion='matched'; assert.equal(state.filtered.length,1);
});
test('chart library failure keeps descriptive HTML usable without fetches', () => {assert.equal(load(data,false).charts.length,0); assert.doesNotMatch(source,/\b(fetch|XMLHttpRequest)\s*\(/);});

test('authorized roster display names can be searched without replacing participant keys', () => {
    const rows=[{...data.participant_scores[0],display_name:'Example Roster Student'},data.participant_scores[1]];
    const {context}=load({...data,participant_scores:rows});const state=context.experimentResults(rows);
    state.search='ROSTER';assert.equal(state.filtered.length,1);assert.equal(state.filtered[0].participant_id,'p-1');
    state.search='p-2';assert.equal(state.filtered[0].participant_id,'p-2');
});
