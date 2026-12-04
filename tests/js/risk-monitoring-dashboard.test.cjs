const test = require('node:test');
const assert = require('node:assert/strict');
require('../../public/js/risk-monitoring-dashboard.js');
const {configurations, mount} = globalThis.LMMSRiskMonitoringCharts;
const data = {labels: ['OOPRG_2A', 'EMPTY'], at_risk: [1, 0], not_at_risk: [2, 0],
    insufficient_data: [1, 0], not_evaluated: [4, 0], coverage: [50, 0]};

test('saved chart counts and coverage are passed unchanged with explicit neutral status', () => {
    const [status, coverage] = configurations(data);
    assert.deepEqual(status.data.datasets.map(x => x.data), [data.at_risk, data.not_at_risk, data.insufficient_data, data.not_evaluated]);
    assert.deepEqual(coverage.data.datasets[0].data, [50, 0]);
    assert.equal(status.options.scales.x.stacked, true);
    assert.equal(coverage.options.scales.x.max, 100);
    assert.equal(status.data.datasets[3].label, 'Not Yet Evaluated');
});

test('mount renders two charts with no requests, evaluation or payload mutation', () => {
    const before = JSON.stringify(data);
    const elements = {'risk-dashboard-data': {textContent: before}, 'risk-status-chart': {}, 'risk-coverage-chart': {}};
    const received = [];
    class Chart { constructor(canvas, config) { received.push({canvas, config}); } }
    assert.equal(mount({getElementById: id => elements[id]}, Chart).length, 2);
    assert.equal(received[0].canvas, elements['risk-status-chart']);
    assert.deepEqual(received[0].config.data.labels, data.labels);
    assert.equal(JSON.stringify(data), before);
});

test('unavailable library, invalid JSON and mismatched/null metrics safely retain fallback', () => {
    const doc = {getElementById: () => ({textContent: 'invalid'})};
    assert.deepEqual(mount(doc, undefined), []);
    assert.deepEqual(mount(doc, class Chart {}), []);
    assert.throws(() => configurations({...data, coverage: [null, 0]}));
    assert.throws(() => configurations({...data, at_risk: [1]}));
    assert.doesNotThrow(() => configurations(Object.fromEntries(Object.keys(data).map(key => [key, []]))));
});
