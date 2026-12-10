import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
const read=p=>readFileSync(new URL('../'+p,import.meta.url),'utf8');
test('Material navigation retains links, active semantics and responsive shell',()=>{const a=read('src/admin/Admin.tsx'),w=read('src/apps/workspace/Workspace.tsx'),css=read('src/design-system/material.css');for(const s of [a,w]){assert.ok(s.includes('bw-brand-mark'));assert.ok(s.includes('bw-toolbar-title'));assert.ok(s.includes('aria-current'));assert.ok(s.includes('aria-expanded'));}assert.ok(a.includes('href="/admin"'));assert.ok(w.includes('href="/workspace"'));assert.ok(w.includes('data?.notifications.unread??0'));assert.ok(css.includes('inset 3px 0 var(--studio-accent)'));assert.ok(css.includes('@media(max-width:760px)'));});
