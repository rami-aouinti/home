import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
const read=p=>readFileSync(new URL('../'+p,import.meta.url),'utf8');
test('shared KPI cards retain dashboard data bindings and accessible labels',()=>{const a=read('src/admin/Admin.tsx'),w=read('src/apps/workspace/Workspace.tsx'),c=read('src/design-system/MetricCard.tsx');for(const field of ['coverage.complete','coverage.total','percentage'])assert.ok(a.includes(field));for(const field of ['applications','interviews','recruiterMessages','notifications'])assert.ok(w.includes('value={data.metrics.'+field+'}'));assert.ok(c.includes('aria-hidden="true"'));assert.ok(c.includes('{label}'));assert.ok(c.includes('{value}'));assert.ok(read('src/design-system/material.css').includes('.studio .bw-metrics .bw-metric'));});
