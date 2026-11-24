const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const source = process.argv[2] || path.resolve(__dirname, '../../src/resources/js/viaf_wikidata/viaf.js');

for (const results of [
    [{nametype: 'personal', viafid: '123', displayForm: 'Example'}],
    [{nametype: 'personal', viafid: '123'}, {nametype: 'personal', viafid: '456'}],
]) {
    const handlers = {}, fields = {};
    let request;
    const surname = 'Davis & Müller? #1';
    const form = {
        serializeArray: () => [{name: 'name', value: surname}, {name: 'first_name', value: 'Mike'}],
        find(key) {
            fields[key] ||= {};
            return {
                prop(k, v) { fields[key][k] = v; return this; },
                val(v) { fields[key].value = v; return this; },
                html() { return this; },
                children(child) { return form.find(key + ' ' + child); },
            };
        },
    };
    function $() { return {
        ready(fn) { fn(); }, on(event, selector, fn) { handlers[selector] = fn; },
        parents() { return form; },
    }; }
    $.fn = {};
    $.ajax = value => { request = value; };
    vm.runInNewContext(fs.readFileSync(source, 'utf8'), {jQuery: $, document: {}, window: {location: {origin: 'https://example.test'}}});
    handlers['.search-VIAF, #search-VIAF'].call({}, {preventDefault() {}});
    request.success({result: results});
    const prefix = results.length === 1 ? '#viafSearchResultMessage' : '#viafSearchMultipleResultsMessage';
    const url = new URL(fields[prefix + ' #viaf-search-link'].href);
    assert.equal(url.origin, 'https://www.viaf.org');
    assert.equal(url.searchParams.get('field'), 'cql.any all');
    assert.equal(url.searchParams.get('index'), 'VIAF');
    assert.equal(url.searchParams.get('searchTerms'), surname + ', Mike');
    assert.equal(url.hash, '');
    assert.equal(url.searchParams.size, 3);
}
console.log('VIAF single/multiple-result links preserve encoded names and use the current website field.');
