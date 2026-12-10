import test from 'node:test';
import assert from 'node:assert/strict';
import {readFile} from 'node:fs/promises';
import ts from 'typescript';

const source=await readFile(new URL('../src/admin/thumbnailQueue.ts',import.meta.url),'utf8');
const js=ts.transpileModule(source,{compilerOptions:{target:ts.ScriptTarget.ES2022,module:ts.ModuleKind.ES2022}}).outputText;
let version=0;
const fresh=()=>import('data:text/javascript;base64,'+Buffer.from(js+'\n// '+(++version)).toString('base64'));
const url=i=>'/api/v1/admin/media/'+String(i).padStart(32,'0')+'/thumbnail';
const webp=()=>new Response(new Uint8Array([1,2,3]),{headers:{'Content-Type':'image/webp'}});
function mock(t){
 const original=globalThis.fetch,calls=[];
 globalThis.fetch=(url,options)=>new Promise((resolve,reject)=>{
  const call={url,options,resolve,reject};calls.push(call);
  options.signal.addEventListener('abort',()=>reject(new DOMException('Aborted','AbortError')),{once:true});
 });
 t.after(()=>{globalThis.fetch=original});
 return calls;
}
test('limits concurrent requests to four',async t=>{
 const calls=mock(t),{acquireThumbnail}=await fresh();
 const handles=Array.from({length:6},(_,i)=>acquireThumbnail(url(i),'admin'));
 assert.equal(calls.length,4);
 calls.slice(0,4).forEach(c=>c.resolve(webp()));
 await Promise.all(handles.slice(0,4).map(h=>h.promise));
 assert.equal(calls.length,6);
 calls.slice(4).forEach(c=>c.resolve(webp()));
 await Promise.all(handles.map(h=>h.promise));handles.forEach(h=>h.release());
});
test('deduplicates only within the same authorization context',async t=>{
 const calls=mock(t),{acquireThumbnail}=await fresh();
 const a=acquireThumbnail(url(1),'one'),b=acquireThumbnail(url(1),'one'),c=acquireThumbnail(url(1),'two');
 assert.equal(a.promise,b.promise);assert.notEqual(a.promise,c.promise);assert.equal(calls.length,2);
 a.release();assert.equal(calls[0].options.signal.aborted,false);
 calls.forEach(c=>c.resolve(webp()));await Promise.all([a.promise,b.promise,c.promise]);b.release();c.release();
 const d=acquireThumbnail(url(1),'one');assert.equal(calls.length,3);calls[2].resolve(webp());await d.promise;d.release();
});
test('cancels queued and running requests when the last consumer leaves',async t=>{
 const calls=mock(t),{acquireThumbnail}=await fresh();
 const handles=Array.from({length:5},(_,i)=>acquireThumbnail(url(i),'admin'));
 const queued=assert.rejects(handles[4].promise,{name:'AbortError'});handles[4].release();await queued;
 const running=assert.rejects(handles[0].promise,{name:'AbortError'});handles[0].release();await running;
 assert.equal(calls[0].options.signal.aborted,true);assert.equal(calls.length,4);
 calls.slice(1).forEach(c=>c.resolve(webp()));await Promise.all(handles.slice(1,4).map(h=>h.promise));handles.slice(1,4).forEach(h=>h.release());
});
test('rejects unsafe URLs and unexpected media types',async t=>{
 const calls=mock(t),{acquireThumbnail}=await fresh();
 await assert.rejects(acquireThumbnail('https://example.org/thumbnail','admin').promise,/Invalid thumbnail URL/);
 assert.equal(calls.length,0);
 const a=acquireThumbnail(url(1),'admin');calls[0].resolve(new Response('html',{headers:{'Content-Type':'text/html'}}));
 await assert.rejects(a.promise,/Thumbnail unavailable/);a.release();
});
