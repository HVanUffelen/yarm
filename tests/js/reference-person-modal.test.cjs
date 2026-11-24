const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const source = process.argv[2] || path.resolve(__dirname, '../../src/resources/js/ref/ref_new_name_modal.js');
const handlers = {}, values = {}, properties = {};
let request, shown = false;
function field(key) {
    return {
        0: {},
        val(value) { if (arguments.length) { values[key] = value; return this; } return values[key]; },
        prop(name, value) { properties[key + ':' + name] = value; return this; },
        find: field, remove() { return this; }, html() { return this; },
        insertAfter() { return this; }, appendTo() { return this; },
        modal(action) { shown = action === 'show'; return this; },
        parents() { return form; },
        siblings(selector) { return {val: () => selector === '.autocomplete-id' ? '321' : ''}; },
        ready(fn) { fn(); }, ajaxError() {},
        on(event, selector, fn) { handlers[selector] = fn; return this; },
        off() { return this; },
    };
}
const form = {find: field};
function $(key) { return field(key); }
$.ajax = options => { request = options; };
$.fn = {addOption(value) { (values.links ||= []).push(value); }};
vm.runInNewContext(fs.readFileSync(source, 'utf8'), {jQuery: $, document: {}, YARM: {sys_name: 'yarm'}, setTimeout});
handlers['.edit-btn'].call({}, {preventDefault() {}});
assert.equal(request.url, '/yarm/getName');
assert.equal(request.data.id, '321');
assert.equal(request.data.manual_information, 1);
const stored = {
    id: 321, name: 'Example', first_name: 'Person', VIAF_id: '123', GND_id: '118793527',
    birth_year: '1900', death_year: '1980', alternative_names: 'Another name', gender: 'b',
    WIKIDATA_image: 'https://example.org/portrait.jpg', xLink: 'https://en.wikipedia.org/wiki/Example',
    information: 'Manual note', person_information_html: '<p>GND information</p>', information_editable: true,
};
request.success(stored);
for (const key of ['id','name','first_name','VIAF_id','GND_id','birth_year','death_year','alternative_names','gender','WIKIDATA_image','information']) {
    assert.equal(values['#' + key], stored[key], key + ' must reach its modal input');
}
assert.deepEqual(values.links, [stored.xLink]);
assert.equal(shown, true);
console.log('Reference person editor loads stored authority and biographical fields into the modal.');
