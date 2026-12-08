import {readFile,readdir,stat} from 'node:fs/promises';
import {gzipSync} from 'node:zlib';
const dist=new URL('../dist/',import.meta.url);
const limits={html:160*1024,initialJsGzip:160*1024,cssGzip:100*1024,portrait:150*1024};
const check=(label,actual,max)=>{console.log(label,actual,'/',max,'bytes');if(actual>max)throw new Error('Performance budget exceeded: '+label)};
for(const name of ['index.html','en.html']){
 const html=await readFile(new URL(name,dist),'utf8');
 check(name,Buffer.byteLength(html),limits.html);
 const assets=[...new Set([...html.matchAll(/(?:src|href)="(\/assets\/[^"]+\.(?:js|css))"/g)].map(m=>m[1]))];
 for(const kind of ['js','css']){
 const list=assets.filter(x=>x.endsWith('.'+kind));
 if(!list.length)throw new Error('No initial '+kind+' assets in '+name);
 let total=0;for(const path of list)total+=gzipSync(await readFile(new URL(path.slice(1),dist))).length;
 check(name+' '+kind+' gzip',total,kind==='js'?limits.initialJsGzip:limits.cssGzip);
 }
}
for(const width of [320,640,960])check('portrait '+width,(await stat(new URL('images/portrait-'+width+'.webp',dist))).size,limits.portrait);
