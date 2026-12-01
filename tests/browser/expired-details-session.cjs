const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const source = fs.readFileSync(path.join(__dirname, '../../src/resources/js/shared/showDetails.js'), 'utf8');

function scenario(session) {
    const document = {};
    const handlers = new Map();
    const requests = [];
    const redirects = [];
    let reloads = 0;
    const panel = {
        markup: '', children: [],
        html(value) { this.markup = value; return this; },
        empty() { this.markup = ''; this.children = []; return this; },
        append(node) { this.children.push(node); return this; },
    };
    const link = {data(name) { return name === 'id' ? 42 : ''; }};
    const content = {find() { return panel; }};
    const parent = {find(selector) { return selector.includes('content-for-details') ? content : {collapse() {}}; }};
    function $(value) {
        if (value === document) return {
            ready(fn) { fn(); },
            on(event, selector, fn) { handlers.set(event + ' ' + selector, fn); },
        };
        if (value === link) return link;
        if (value === '.parent42') return parent;
        return {value: '', text(text) { this.value = text; return this; }, on(event, fn) { this.click = fn; return this; }};
    }
    $.ajax = options => requests.push(options);
    vm.runInNewContext(source, {
        jQuery: $, document, URL,
        YARM: {sys_name: 'yarm', base_url: 'https://catalog.test', session},
        window: {location: {href: 'https://catalog.test/yarm/results', origin: 'https://catalog.test',
            assign(url) { redirects.push(url); }, reload() { reloads++; }}},
    });
    handlers.get('click .additional-data .for-details').call(link, {});
    return {request: requests[0], panel, redirects, reloads: () => reloads};
}

let state = scenario({website: false, login_url: 'https://catalog.test/login'});
state.request.error({status: 401});
assert.deepEqual(state.redirects, ['https://catalog.test/login']);
assert.equal(state.panel.markup, '');

state = scenario({website: true, public_client: 'public-catalogue'});
assert.equal(state.request.headers['X-Yarm-Public-Client'], 'public-catalogue');
state.request.success('<ul><li>Public identifier</li></ul>');
assert.match(state.panel.markup, /Public identifier/);
assert.deepEqual(state.redirects, []);

state = scenario({website: true});
state.request.success('<!DOCTYPE html><html><body><form>Login</form></body></html>');
assert.equal(state.panel.markup, '');
assert.deepEqual(state.redirects, []);
assert.equal(state.panel.children[1].value, 'Reload to continue');
state.panel.children[1].click();
assert.equal(state.reloads(), 1);

state = scenario({website: false, login_url: 'https://outside.test/login'});
state.request.error({status: 401});
assert.deepEqual(state.redirects, [], 'Do not redirect to an external login URL');

state = scenario({website: false});
state.request.error({status: 403});
assert.deepEqual(state.redirects, [], 'Access denial is not an expired session');
assert.match(state.panel.children[0].value, /Unable to load/);
console.log('PASS: expired detail panels never embed login HTML; admin redirects and public recovery stay separate.');
