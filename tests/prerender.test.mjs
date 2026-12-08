import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
const read=p=>readFileSync(new URL('../'+p,import.meta.url),'utf8');
test('build includes SSR and public hydration',()=>{
 assert.match(JSON.parse(read('package.json')).scripts.build,/vite build --ssr/);
 assert.ok(read('src/main.tsx').includes('hydrateRoot(root,<App lang={lang}/>)'));
 assert.match(read('src/entry-server.tsx'),/renderToString/);
});
test('private routes retain an isolated shell',()=>{
 const nginx=read('nginx.conf');
 for(const route of ['/admin','/workspace'])assert.ok(nginx.includes('location = '+route+' { try_files /private-shell.html =404; }'));
 assert.ok(nginx.includes('location = /private-shell.html { internal; }'));
});
