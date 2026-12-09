import {readFile,writeFile,rm} from 'node:fs/promises';
import {render} from '../.prerender/entry-server.js';
const file=new URL('../dist/index.html',import.meta.url);
const template=await readFile(file,'utf8');
const marker='<div id="root"></div>';
// Stable same-origin entrypoints for Symfony-rendered project pages.
const projectScript=template.match(/<script[^>]*type="module"[^>]*src="(\/assets\/[^"\s]+\.js)"/);
const projectStyles=[...template.matchAll(/<link[^>]*rel="stylesheet"[^>]*href="(\/assets\/[^"\s]+\.css)"/g)];
if(!projectScript||!projectStyles.length)throw Error('Missing built project entrypoints');
await writeFile(new URL('../dist/project-client.js',import.meta.url),'import '+JSON.stringify(projectScript[1])+';\n');
await writeFile(new URL('../dist/project-client.css',import.meta.url),projectStyles.map(m=>'@import url('+JSON.stringify(m[1])+');').join('\n'));
if(!template.includes(marker))throw new Error('Missing prerender root');
const privateShell=template.replace(/<meta (?:property="og:[^"]+"|name="twitter:[^"]+")[^>]*>/g,'').replace('content="index,follow"','content="noindex,nofollow"').replace(/<script type="application\/ld\+json">[\s\S]*?<\/script>/,'').replace(/<link rel="(?:canonical|alternate)"[^>]*>/g,'');
await writeFile(new URL('../dist/private-shell.html',import.meta.url),privateShell);
for(const [lang,output,heading] of [[0,'index.html','Berufserfahrung'],[1,'en.html','Professional experience']]){
 let page=template;
 if(lang===1){
  page=page.replace('<html lang="de">','<html lang="en">')
   .replaceAll('Rami Aouinti | PHP &amp; Symfony Backend Entwickler in Köln','Rami Aouinti | PHP &amp; Symfony Backend Developer in Cologne')
   .replaceAll('Rami Aouinti – PHP und Symfony Backend Entwickler in Köln. Berufserfahrung, REST APIs, Microservices, E-Commerce, ERP/PIM und Softwareprojekte.','Rami Aouinti – PHP and Symfony backend developer in Cologne. Professional experience, REST APIs, microservices, e-commerce, ERP/PIM and software projects.')
   .replace('content="de_DE"','content="en_GB"')
   .replace('property="og:locale:alternate" content="en_GB"','property="og:locale:alternate" content="de_DE"')
   .replaceAll('/social/portfolio-de.png','/social/portfolio-en.png')
   .replaceAll('Rami Aouinti – PHP und Symfony Backend Entwickler"','Rami Aouinti – PHP and Symfony Backend Developer"')
   .replace('"inLanguage": "de"','"inLanguage": "en"')
   .replace('https://bro-world.tech/#profile','https://bro-world.tech/en#profile')
   .replace('rel="canonical" href="https://bro-world.tech/"','rel="canonical" href="https://bro-world.tech/en"')
   .replace('property="og:url" content="https://bro-world.tech/"','property="og:url" content="https://bro-world.tech/en"')
   .replace('"url": "https://bro-world.tech/",','"url": "https://bro-world.tech/en",');
 }
 const markup=render(lang);
 if(!markup.includes('Rami Aouinti')||!markup.includes(heading))throw new Error('Incomplete prerender: '+output);
 await writeFile(new URL('../dist/'+output,import.meta.url),page.replace(marker,()=>'<div id="root">'+markup+'</div>'));
}
await rm(new URL('../.prerender',import.meta.url),{recursive:true,force:true});
console.log('DE and EN portfolio prerendered; private shell generated.');
