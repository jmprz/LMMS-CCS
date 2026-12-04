const test = require('node:test');
const assert = require('node:assert/strict');
require('../../public/js/risk-indicator-modal.js');
const {createLoader, mount} = globalThis.LMMSRiskIndicatorModal;

function button(id) {
    return {href: '/fallback/' + id, dataset: {indicatorsUrl: '/indicators/' + id}, isConnected: true,
        attrs: {}, setAttribute(k, v) { this.attrs[k] = v; }, focus() { this.focused = true; }};
}
const response = html => ({ok: true, redirected: false, headers: {get: () => 'text/html; charset=UTF-8'}, text: async () => html});
function fixture(fetch) {
    const events = [];
    return {events, loader: createLoader({fetch, loading: url => events.push(['loading', url]), show: () => events.push(['show']),
        loaded: html => events.push(['loaded', html]), failed: () => events.push(['failed']), clear: () => events.push(['clear'])})};
}
test('selected row loads through private GET and close clears data and restores opener focus', async () => {
    const b = button(2);
    const {loader, events} = fixture(async (url, options) => {
        assert.equal(url, '/indicators/2'); assert.equal(options.method, 'GET');
        assert.equal(options.cache, 'no-store'); assert.equal(options.credentials, 'same-origin');
        assert.equal(options.body, undefined); return response('<p>Second student</p>');
    });
    await loader.open(b);
    assert.deepEqual(events, [['loading', '/fallback/2'], ['show'], ['loaded', '<p>Second student</p>']]);
    assert.equal(b.attrs['aria-expanded'], 'true');
    loader.close();
    assert.equal(b.focused, true); assert.equal(b.attrs['aria-expanded'], 'false');
    assert.deepEqual(events.at(-1), ['clear']);
});
test('older responses cannot show the wrong student after another row opens', async () => {
    const pending = [];
    const {loader, events} = fixture(() => new Promise(resolve => pending.push(resolve)));
    const first = loader.open(button(1)); const second = loader.open(button(2));
    pending[1](response('student two')); await second;
    pending[0](response('student one')); await first;
    assert.deepEqual(events.filter(e => e[0] === 'loaded'), [['loaded', 'student two']]);
});
test('closing invalidates even an unabortable in-flight response', async () => {
    let resolve;
    const {loader, events} = fixture(() => new Promise(r => {resolve = r;}));
    const request = loader.open(button(1)); loader.close(); resolve(response('private data')); await request;
    assert.equal(events.some(e => e[0] === 'loaded'), false);
});
test('denial and login redirects show a safe error instead of injecting response content', async () => {
    for (const r of [{...response('private'), ok: false}, {...response('login'), redirected: true}]) {
        const {loader, events} = fixture(async () => r); await loader.open(button(1));
        assert.deepEqual(events.at(-1), ['failed']); assert.equal(events.some(e => e[0] === 'loaded'), false);
    }
});
test('delegated click supports every row while preserving modified-click fallback navigation', async () => {
    const listeners = {}; const elements = {};
    for (const id of ['risk-indicator-content', 'risk-indicator-body', 'risk-indicator-message', 'risk-indicator-fallback']) {
        elements[id] = {replaceChildren() {}, setAttribute() {}};
    }
    const doc = {readyState: 'complete', getElementById: id => elements[id], addEventListener: (name, cb) => {listeners[name] = cb;}};
    const win = {Alpine: {}, fetch: async () => response('row'), dispatchEvent() {}, addEventListener() {}};
    const oldCustomEvent = globalThis.CustomEvent;
    globalThis.CustomEvent = class {constructor(type, detail) {this.type = type; this.detail = detail;}};
    try {
        mount(doc, win);
        let prevented = 0; const b = button(12);
        listeners.click({target: {closest: () => b}, preventDefault() {prevented++;}});
        await new Promise(resolve => setImmediate(resolve));
        assert.equal(prevented, 1); assert.equal(elements['risk-indicator-fallback'].href, '/fallback/12');
        listeners.click({ctrlKey: true, target: {closest: () => b}, preventDefault() {prevented++;}});
        assert.equal(prevented, 1);
    } finally {globalThis.CustomEvent = oldCustomEvent;}
});
