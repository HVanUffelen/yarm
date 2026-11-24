const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const source = process.argv[2] || path.resolve(__dirname, '../../src/resources/js/admintables/adminTables.js');

function request() {
    let handler, ajax;
    const state = { disabled: false, message: '', modal: '' };
    function $(selector) {
        return {
            length: 0,
            ready(fn) { fn(); },
            on(event, target, fn) { if (target === '#btn-delete') handler = fn; },
            click() {},
            attr() { return 'test-csrf'; },
            data(key) { return key === 'table' ? 'user' : 2; },
            prop(key, value) { state.disabled = value; return this; },
            empty() { state.message = ''; return this; },
            text(value) { state.message = value; return this; },
            html() { return this; },
            removeClass() { return this; }, addClass() { return this; },
            modal(value) { state.modal = value; },
        };
    }
    $.ajaxSetup = () => {};
    $.ajax = options => { ajax = options; };
    vm.runInNewContext(fs.readFileSync(source, 'utf8'), { jQuery: $, document: {} });
    handler.call({});
    assert.equal(state.disabled, true);
    assert.equal(ajax.type, 'DELETE');
    assert.equal(ajax.url, 'adminTables/user&id2');
    assert.equal(ajax.headers['X-CSRF-TOKEN'], 'test-csrf');
    return { ajax, state };
}

for (const [response, expected] of [
    [{ status: 400, responseJSON: { errors: ['You can not delete yourself.'] } }, /You can not delete yourself/],
    [{ status: 403, responseJSON: { message: 'This action is unauthorized.' } }, /unauthorized/],
    [{ status: 419 }, /session has expired/],
    [{ status: 500, responseText: '<html>Server Error</html>' }, /HTTP 500/],
    [{ status: 500, responseJSON: { message: 'SQL secret' } }, /HTTP 500/],
    [{ status: 0 }, /connection error/],
    [{ status: 422, responseJSON: { errors: 'Invalid request.' } }, /Invalid request/],
    [{ status: 400, responseJSON: { errors: ['<img onerror=bad>'] } }, /<img onerror=bad>/],
]) {
    const { ajax, state } = request();
    ajax.error(response);
    assert.match(state.message, expected);
    assert.equal(state.disabled, false, 'Failure must allow retry');
    assert.equal(state.modal, '', 'Failure must leave the dialog open');
}
const { ajax, state } = request();
ajax.success({ id: 2, enabled: 'false' });
assert.equal(state.modal, 'hide');
console.log('Admin user disable browser-handler checks passed.');
