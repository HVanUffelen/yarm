const fs = require('fs');
const path = require('path');
const os = require('os');
const assert = require('assert/strict');
const {spawnSync} = require('child_process');
const {pathToFileURL} = require('url');
const root = path.resolve(__dirname, '../..');
const source = fs.readFileSync(path.join(root, 'src/resources/js/admintables/adminTables.js'), 'utf8');
const helper = source.slice(source.indexOf('function adminActionLink'), source.indexOf('$(document).ready'));
const jquery = fs.readFileSync(process.env.YARM_JQUERY_SOURCE, 'utf8');
const directory = fs.mkdtempSync(path.join(os.tmpdir(), 'yarm-action-labels-'));
const file = path.join(directory, 'fixture.html');
fs.writeFileSync(file, `<html><body><script>${jquery}</script><script>
const $ = jQuery;
const YARM = {admin_action_labels: {edit: 'Edit "record" <img src=x onerror=alert(1)>', delete: 'Delete record', disable: 'Disable account'}};
${helper}
try {
for (const [action, table, label, icon] of [['edit','types',YARM.admin_action_labels.edit,'fa-pencil'],['delete','types','Delete record','fa-trash'],['delete','user','Disable account','fa-ban']]) {
 const holder = document.createElement('div'); holder.innerHTML = adminActionLink(action, table, 7, 'true');
 document.body.append(holder); const link = holder.querySelector('a');
 if (link.getAttribute('aria-label') !== label || !link.classList.contains(icon) || link.dataset.id !== '7' || link.dataset.table !== table) throw Error('Incorrect action name/icon/binding');
 if (holder.querySelector('img') || holder.querySelector('[onerror]')) throw Error('Label injected markup');
 if (action === 'edit' && link.style.color !== 'green') throw Error('Edit color changed');
}
document.body.insertAdjacentHTML('beforeend','<pre id="result">PASS</pre>');
} catch(e) {const p=document.createElement('pre');p.id='result';p.textContent=e.message;document.body.append(p);}
</script></body></html>`);
const run = spawnSync('C:/Program Files/Google/Chrome/Application/chrome.exe', ['--headless=new','--disable-gpu','--disable-background-networking','--no-first-run','--user-data-dir='+path.join(directory,'profile'),'--virtual-time-budget=2000','--dump-dom',pathToFileURL(file).href], {encoding:'utf8',timeout:30000,maxBuffer:2000000});
assert.equal(run.stdout?.match(/<pre id="result">([^<]*)<\/pre>/)?.[1], 'PASS', run.error?.message || 'Chrome regression failed');
console.log('PASS: dynamic translated action names, inert labels, icons and event bindings');
