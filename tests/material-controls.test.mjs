import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
const read=p=>readFileSync(new URL('../'+p,import.meta.url),'utf8');
test('native material controls keep paging and accessibility semantics',()=>{for(const path of ['src/admin/MediaStudio.tsx','src/admin/RecruiterCrm.tsx','src/apps/workspace/TaskManager.tsx']){const s=read(path);assert.ok(s.includes('bw-pagination'));assert.ok(s.includes('aria-live="polite">Page {page}'));assert.ok(s.includes('>Previous</button>'));assert.ok(s.includes('>Next</button>'));}const css=read('src/design-system/material.css');for(const selector of ['--bw-shadow-button','[aria-invalid=true]','accent-color:var(--studio-accent)','.task-table,.crm-table,.seo-table table','color-scheme:dark'])assert.ok(css.includes(selector));});
