const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const source = fs.readFileSync(path.join(__dirname, '../../src/resources/js/shared/listViewWithAjax.js'), 'utf8');

function clickPagination(view, hasPageField) {
    const document = {};
    const handlers = new Map();
    const requests = [];
    let prevented = false;
    const values = {'#view': view, '#type': view, '#search': 'Smith & Jones'};
    const anchor = {href: '/yarm/adminFetch_data?page=2'};
    function $(selector) {
        const result = {
            length: selector === '#hidden_page' ? Number(hasPageField) : selector === '#view' ? Number(Boolean(view)) : 1,
            ready(callback) { callback(); return this; },
            on(event, target, callback) { handlers.set(event + ' ' + target, callback); return this; },
            val(value) { if (arguments.length) { values[selector] = value; return this; } return values[selector]; },
            attr(name) { return selector === anchor ? anchor[name] : undefined; },
            html() { return this; }, empty() { return this; },
            removeClass() { return this; }, addClass() { return this; }, parent() { return this; },
        };
        return result;
    }
    $.ajaxSetup = () => {};
    $.ajax = options => requests.push(options);
    vm.runInNewContext(source, {jQuery: $, document, URL, window: {location: {href: 'https://example.test/yarm/allRefNames'}}});
    handlers.get('click .pagination a').call(anchor, {preventDefault() { prevented = true; }});
    return {requests, prevented};
}

for (const view of ['allRefNames', 'allUncheckedRefNames']) {
    const result = clickPagination(view, false);
    assert.equal(result.prevented, true, view + ' must use AJAX without a hidden page input');
    assert.equal(result.requests.length, 1);
    const request = result.requests[0];
    assert.equal(request.url, 'adminFetch_data');
    assert.equal(String(request.data.page), '2');
    assert.equal(request.data.query, 'Smith & Jones');
    assert.equal(request.data.type, view);
}
assert.equal(clickPagination('review', true).prevented, false, 'Review screens keep normal navigation');
assert.equal(clickPagination(undefined, false).prevented, false, 'Unrelated pages keep normal navigation');
assert.equal(clickPagination('admin', true).requests.length, 1, 'Existing admin tables retain AJAX pagination');
console.log('PASS: filtered name pagination retains page and search text without affecting ordinary navigation.');
