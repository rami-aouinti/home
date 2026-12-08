import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
const read=p=>readFileSync(new URL('../'+p,import.meta.url),'utf8');
test('responsive hero and performance build checks',()=>{
 const code=read('src/components/Branding.tsx');
 for(const token of ['srcSet=','portrait-320.webp','portrait-960.webp','fetchPriority="high"','width={640}','height={800}'])assert.ok(code.includes(token));
 assert.ok(JSON.parse(read('package.json')).scripts.build.includes('check-performance.mjs'));
});
test('cache and compression preserve security headers',()=>{
 const nginx=read('nginx.conf');
 for(const token of ['gzip on','immutable','no-store','Cache-Control $home_cache_control always','X-Robots-Tag','Content-Security-Policy'])assert.ok(nginx.includes(token));
});
