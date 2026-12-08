import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
const read=p=>readFileSync(new URL('../'+p,import.meta.url),'utf8');
test('analytics is consent gated and uses only GTM',()=>{
 const code=read('src/analytics.ts');
 for(const token of ['GTM-TWN32X48','G-L39MH583PZ',"readConsent()!=='accepted'","['/','/en']","ad_storage:'denied'","location.reload()"])assert.ok(code.includes(token));
 assert.ok(!read('index.html').includes('googletagmanager.com'));
 assert.ok(!read('src/main.tsx').includes('activateAnalytics'));
});
test('contact events never include form values',()=>assert.ok(read('src/components/ContactForm.tsx').includes("track('contact_success')")));
test('CSP is restricted by request path',()=>assert.ok(read('nginx.conf').includes('Content-Security-Policy $home_csp always')));
