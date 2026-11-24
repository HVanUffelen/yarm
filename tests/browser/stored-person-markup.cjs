const assert = require('node:assert/strict');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const {spawnSync} = require('node:child_process');
const {pathToFileURL} = require('node:url');
const root = path.resolve(__dirname, '../..');
const sourceRoot = process.env.YARM_BROWSER_SOURCE || root;
const jquery = fs.readFileSync(path.join(root,'src/root/node_modules/jquery/dist/jquery.min.js'),'utf8');
const modal = fs.readFileSync(path.join(sourceRoot,'src/resources/js/citation/citation_modal.js'),'utf8');
const typeahead = fs.readFileSync(path.join(sourceRoot,'src/resources/js/bootstrap/bootstrap-3-typeahead.js'),'utf8');
const directory = fs.mkdtempSync(path.join(os.tmpdir(),'yarm-stored-person-'));
const fixture = path.join(directory,'fixture.html');
fs.writeFileSync(fixture, `<!doctype html><html><head><meta http-equiv="Content-Security-Policy" content="default-src 'none'; script-src 'unsafe-inline'; style-src 'unsafe-inline'; img-src 'none'"></head><body>
<button class="viewCitationNames" data-id="1" data-names="true">Open</button><div id="accordion"></div>
<div class="template" hidden><button class="btn-link"><span class="name_title"></span></button><div class="collapse">
<div><span class="address"></span></div><div><span class="xLink"></span></div><div><span class="VIAF_id"></span></div>
<div><span class="WIKIDATA_image"></span></div></div></div><div id="modal"></div><div id="suggestions"></div>
<script>${jquery}</script><script>window.YARM={sys_name:'yarm'};window.alert=function(){};jQuery.fn.modal=function(){return this;};</script>
<script>${typeahead}</script><script>${modal}</script><script>
jQuery(function(){try{
const payload='<img src=x onerror=alert(1)> & "quoted"';
jQuery.ajax=options=>options.success([{id:1,name:'Name',first_name:'First',address:payload,
 xLink:'javascript:alert(1);https://example.test/good',VIAF_id:payload,
 WIKIDATA_image:'javascript:alert(1)'}]);
jQuery('.viewCitationNames').trigger('click');
const card=document.querySelector('.template_clone');
if(card.querySelector('img')||card.querySelector('[onerror]')||card.querySelector('a[href^="javascript:"]'))throw Error('Active injected person markup');
if(card.querySelector('.address').textContent!==payload)throw Error('Person text changed');
if(!card.querySelector('a[href="https://example.test/good"]'))throw Error('Safe link missing');
const highlighter=jQuery.fn.typeahead.Constructor.prototype.highlighter;
for(const query of ['', '<img','[','quoted']){
const html=highlighter.call({query},payload); const target=document.getElementById('suggestions');target.innerHTML=html;
if(target.querySelector('img')||target.querySelector('[onerror]')||target.textContent!==payload)throw Error('Unsafe suggestion or changed label');
}
const result=document.createElement('pre');result.id='regression-result';result.textContent='PASS_STORED_MARKUP';document.body.appendChild(result);
}catch(error){const result=document.createElement('pre');result.id='regression-result';result.textContent='FAIL: '+error.message;document.body.appendChild(result);}});
</script></body></html>`);
const result=spawnSync(process.env.YARM_CHROMIUM_EXECUTABLE||'C:/Program Files/Google/Chrome/Application/chrome.exe',
 ['--headless=new','--disable-gpu','--disable-background-networking','--no-first-run', '--user-data-dir='+path.join(directory,'profile'),
 '--timeout=10000','--virtual-time-budget=3000','--dump-dom',pathToFileURL(fixture).href],
 {encoding:'utf8',timeout:30000,maxBuffer:2*1024*1024});
const marker=result.stdout?.match(/<pre id="regression-result">([^<]*)<\/pre>/)?.[1];
assert.equal(marker,'PASS_STORED_MARKUP',marker||result.error?.message||'Browser did not finish');
console.log('PASS: person fields, URL schemes, authority links and typeahead labels remain inert literal text');
