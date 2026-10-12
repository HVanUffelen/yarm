const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');

const source = process.argv[2] || path.resolve(__dirname, '../../src/resources/js/shared/listViewWithAjax.js');
function clickPagination(controls) {
    let handler, prevented = false, loaders = 0;
    const requests = [];
    const document = {};
    const link = {};
    function $(selector) {
        return {
            length: selector === '#hidden_page' || selector === '#view' ? (controls ? 1 : 0) : 1,
            ready(fn) { fn(); },
            on(event, target, fn) { if (event === 'click' && target === '.pagination a') handler = fn; },
            attr() { return 'http://localhost/lod/editor/publisher-context-reviews?page=8'; },
            val(value) { if (value !== undefined) return; return selector === '#view' ? 'citationView' : ''; },
            html() { loaders++; }, removeClass() {}, addClass() {}, parent() { return this; },
        };
    }
    $.ajaxSetup = () => {};
    $.ajax = request => requests.push(request);
    vm.runInNewContext(fs.readFileSync(source, 'utf8'), { jQuery: $, document, window: { location: { href: 'http://localhost/' } }, URL, URLSearchParams });
    handler.call(link, { preventDefault() { prevented = true; } });
    return { prevented, loaders, requests };
}
const ordinary = clickPagination(false);
assert.equal(ordinary.prevented, false, 'LOD page navigation must not be intercepted');
assert.equal(ordinary.loaders, 0, 'LOD pagination must not be replaced with a spinner');
assert.equal(ordinary.requests.length, 0, 'LOD must not call reference AJAX endpoints');
const reference = clickPagination(true);
assert.equal(reference.prevented, true);
assert.equal(reference.requests.length, 1);
assert.match(reference.requests[0].url, /^citationFetch_data\?page=8/);
console.log('Pagination navigation checks passed.');
