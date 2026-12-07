const {test} = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');

const source = fs.readFileSync(path.join(__dirname, '../../src/resources/js/viaf_wikidata/get_data20.js'), 'utf8');
const pacing = source.slice(source.indexOf('let nextViafRequestAt'), source.indexOf('async function getData20'));
const functions = pacing + source.slice(source.indexOf('function getViaf(name)'), source.indexOf('function getWiki(name)'));

test('batch uses encoded proxy parameters and waits for current cluster fields', async () => {
    const requests = [];
    const $ = {
        inArray: (value, list) => list.indexOf(value),
        ajax: options => {
            requests.push(options);
            if (requests.length === 1) return Promise.resolve({result: [{nametype: 'personal', viafid: '5212169442789425340006'}]});
            return new Promise(resolve => setTimeout(() => {
                const data = {x400s: {x400: {datafield: {subfield: [{content: 'Example'}]}}},
                    sources: {source: [{content: 'DNB|123'}]}};
                options.success(data);
                resolve(data);
            }, 20));
        },
    };
    const context = vm.createContext({$, window: {location: {origin: 'https://local.example'}}, console,
        setTimeout: fn => setTimeout(fn, 0)});
    vm.runInContext(functions, context);
    const name = {name: 'A & B', first_name: 'C'};
    await context.getViaf(name);
    assert.equal(name.alternative_names, 'Example');
    assert.equal(name.gender, '');
    assert.equal(name.VIAF_id, '5212169442789425340006');
    assert.equal(requests[0].url, 'https://local.example/viafAutoSuggest');
    assert.equal(requests[0].data.Name, 'A & B, C');
    assert.equal(requests[1].url, 'https://local.example/viafGetDataWithId');
    assert.equal(requests[1].data.Id, name.VIAF_id);
    assert.equal(requests[1].dataType, 'json');
});

test('failed batch cluster retrieval rejects instead of claiming no match', async () => {
    let requests = 0;
    const $ = {ajax: () => ++requests === 1
        ? Promise.resolve({result: [{nametype: 'personal', viafid: '123'}]})
        : Promise.reject(new Error('HTTP 502'))};
    const context = vm.createContext({$, window: {location: {origin: 'https://local.example'}}, console,
        setTimeout: fn => setTimeout(fn, 0)});
    vm.runInContext(functions, context);
    await assert.rejects(context.getViaf({name: 'Example', first_name: ''}), /HTTP 502/);
});
