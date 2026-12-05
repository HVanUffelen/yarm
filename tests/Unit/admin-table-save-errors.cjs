const fs = require('node:fs');
const assert = require('node:assert/strict');
const path = require('node:path');
const source = fs.readFileSync(path.join(__dirname, '../../src/resources/js/admintables/adminTables.js'), 'utf8');
const normalized = source.replace(/\r\n/g, '\n');
const errorStart = normalized.lastIndexOf('error: function (data) {');
const errorEnd = normalized.indexOf('},\n                    complete:', errorStart);
const handler = new Function('data', '$', normalized.slice(errorStart + 'error: function (data) {'.length, errorEnd));
let message;
const $ = () => ({text(value) { message = value; }, addClass() {}});
for (const errors of ['Invalid ID', ['Invalid ID'], {VIAF_id: ['Invalid ID']}]) {
    handler({status:422, responseJSON:{errors}}, $);
    assert.equal(message, 'Invalid ID');
}
handler({status:419}, $); assert.match(message, /session has expired/);
handler({status:500,responseJSON:{message:'private server details'}}, $);
assert.match(message, /Unable to save/); assert.doesNotMatch(message, /private server details/);
assert.match(normalized, /complete: function \(\)\s*\{\s*\$\('#btn-save'\)\.html\('Save'\)\.prop\('disabled', false\)/);
const successStart = normalized.lastIndexOf('success: function (data) {');
const rowStart = normalized.indexOf('var row =', successStart);
const confirmSave = new Function('data', 'form', '$', normalized.slice(successStart + 'success: function (data) {'.length, rowStart));
let closed = false;
const form = {find() {return {first() {return {modal(action) {closed = action === 'hide';}};}};}};
confirmSave({id:42}, form, $);assert.equal(closed, true);
closed=false;confirmSave(['alert-danger', 'Database error'], form, $);assert.equal(closed, false);
assert.match(message,/did not confirm/);
console.log('Save error handling passed (string, array, object, session, server error, button reset).');
