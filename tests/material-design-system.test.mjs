import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
const read=p=>readFileSync(new URL('../'+p,import.meta.url),'utf8');
test('Material foundation is scoped and imported by both private applications',()=>{
 const css=read('src/design-system/material.css');
 for(const token of ['--bw-radius-card','--bw-shadow-card','--bw-space-4','--bw-duration'])assert.ok(css.includes(token));
 assert.ok(css.includes('.dark :is(.studio,.studio-login,.office-login)'));
 assert.ok(css.includes('prefers-reduced-motion:reduce'));
 assert.ok(read('src/admin/Admin.tsx').includes("import '../design-system/material.css';"));
 assert.ok(read('src/apps/workspace/Workspace.tsx').includes("import '../../design-system/material.css';"));
 assert.ok(!read('src/App.tsx').includes('design-system/material.css'));
});
