import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
const read=p=>readFileSync(new URL('../'+p,import.meta.url),'utf8');
test('large social cards are locale-aware and generated during build',()=>{
 const html=read('index.html');
 for(const value of ['summary_large_image','portfolio-de.png','content="1200"','content="630"'])assert.ok(html.includes(value));
 assert.ok(read('scripts/prerender.mjs').includes('portfolio-en.png'));
 assert.ok(JSON.parse(read('package.json')).scripts.build.includes('generate-social.mjs'));
});
test('share links point to the current canonical locale',()=>{
 const code=read('src/components/Recruiter.tsx');
 assert.ok(code.includes("new URL(lang?'https://bro-world.tech/en':'https://bro-world.tech/')"));
 assert.ok(code.includes('navigator.share'));
 assert.ok(code.includes('encodeURIComponent(url.href)'));
});
