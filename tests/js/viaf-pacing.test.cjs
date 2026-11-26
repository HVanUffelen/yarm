const fs = require('fs');
const vm = require('vm');
const assert = require('assert/strict');
const source = fs.readFileSync(require('path').join(__dirname, '../../src/resources/js/viaf_wikidata/get_data20.js'), 'utf8');
const pacing = source.slice(source.indexOf('let nextViafRequestAt'), source.indexOf('async function getData20'));
async function run(responses) {
    let now = 0;
    const starts = [];
    const context = {Date: {now: () => now, parse: Date.parse}, Number, Promise,
        setTimeout: (fn, ms) => { now += ms; fn(); },
        $: {ajax: async () => { starts.push(now); const result = responses.shift(); if (result) throw result; return 'ok'; }}};
    vm.createContext(context);
    vm.runInContext(pacing + ';globalThis.request = pacedViafRequest;', context);
    return {context, starts};
}
(async () => {
    const normal = await run([]);
    for (let i = 0; i < 25; i++) await normal.context.request({});
    assert(normal.starts.every((time, i) => i === 0 || time - normal.starts[i - 1] >= 3100));
    const retry = await run([{status: 429, getResponseHeader: () => '120'}]);
    assert.equal(await retry.context.request({}), 'ok');
    assert.equal(retry.starts[1] - retry.starts[0], 120000);
    const limited = await run(Array.from({length: 4}, () => ({status: 429})));
    await assert.rejects(() => limited.context.request({}), error => error.status === 429);
    assert.equal(limited.starts.length, 4);
    assert(!source.includes('Promise.allSettled(names.map'));
    console.log('PASS: VIAF pacing, Retry-After, bounded retries and sequential batch');
})().catch(error => { console.error(error); process.exitCode = 1; });
