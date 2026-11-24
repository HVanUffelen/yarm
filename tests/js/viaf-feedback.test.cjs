const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const source = process.argv[2] || path.resolve(__dirname, '../../src/resources/js/viaf_wikidata/viaf.js');

function failedLookup(selector, response) {
    const handlers = {}, fields = {};
    let ajax;
    const form = {
        find(key) {
            fields[key] ||= { hidden: null, text: '', value: 'existing value' };
            const state = fields[key];
            return {
                0: {},
                prop(name, value) { state[name] = value; return this; },
                text(value) { state.text = value; return this; },
                val(value) { if (value !== undefined) state.value = value; return state.value; },
            };
        },
        serializeArray() { return [
            { name: 'name', value: 'Example' }, { name: 'first_name', value: 'Test' },
            { name: 'VIAF_id', value: '777' }, { name: 'ORCID_id', value: '' },
        ]; },
    };
    function $() { return {
        ready(fn) { fn(); }, on(event, key, fn) { handlers[key] = fn; },
        parents() { return form; },
    }; }
    $.fn = {};
    $.ajax = request => { ajax = request; };
    vm.runInNewContext(fs.readFileSync(source, 'utf8'), { jQuery: $, document: {}, window: { location: { origin: 'https://example.test' } } });
    handlers[selector].call({}, { preventDefault() {} });
    ajax.error(response);
    const data = selector.includes('VIAF-data');
    assert.equal(fields[data ? '#searchDataLoader' : '#searchLoader'].hidden, true);
    assert.equal(fields[data ? '#viafSearchDataError' : '#viafSearchError'].hidden, false);
    for (const field of ['#ISNI_id', '#birth_year', '#death_year']) {
        if (fields[field]) assert.equal(fields[field].value, 'existing value', 'Failed lookups must preserve form fields');
    }
    return fields[data ? '#viafSearchDataErrorMessage' : '#viafSearchErrorMessage'].text;
}

for (const selector of ['.search-VIAF, #search-VIAF', '.search-VIAF-data, #search-VIAF-data']) {
    const message = failedLookup(selector, { responseJSON: {
        code: 'viaf_deferred', error: 'Shared daily VIAF limit reached.', retry_at: '2030-11-06T00:00:00Z',
    } });
    assert.match(message, /Shared daily VIAF limit/);
    assert.match(message, /2030/);
    assert.match(message, /not queued/);
    assert.match(message, /click the VIAF button again/);
    assert.equal(failedLookup(selector, { responseJSON: { code: 'viaf_disabled', message: 'VIAF is disabled.' } }), 'VIAF is disabled.');
    assert.equal(failedLookup(selector, { responseJSON: { code: 'viaf_deferred', retry_at: 'bad', message: 'Try later.' } }), 'Try later.');
    assert.equal(failedLookup(selector, { responseJSON: { error: '<img onerror=bad>' } }), '<img onerror=bad>');
    assert.match(failedLookup(selector, {}), /lookup failed/);
}
console.log('VIAF modal feedback checks passed for both lookup actions.');
