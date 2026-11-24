const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const source = fs.readFileSync(path.join(__dirname, '../../src/resources/js/viaf_wikidata/get_data20.js'), 'utf8');
const match = source.match(/function safeAuthorityUrl\(value\) \{[\s\S]*?\n    \}/);
assert.ok(match, 'The shared name preview URL guard must exist');
const safeUrl = vm.runInNewContext('(' + match[0] + ')', { URL });
for (const value of ['javascript:alert(1)', 'data:image/svg+xml,<svg>', '//example.org/',
    'https://user:password@example.org/', 'https://example.org/\npath', 'https://example.org\\path', null]) {
    assert.equal(safeUrl(value), null, String(value));
}
assert.equal(safeUrl('https://example.org/name?a=1&b=2'), 'https://example.org/name?a=1&b=2');
assert.equal(safeUrl('http://example.org/name'), 'http://example.org/name');
console.log('PASS: shared name-preview URLs reject active schemes and malformed URLs.');
