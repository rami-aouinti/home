import test from 'node:test';
import assert from 'node:assert/strict';
import {readFile} from 'node:fs/promises';
const source=await readFile(new URL('../src/resume.ts',import.meta.url),'utf8');
const {jobs,skills}=await import('data:text/javascript;base64,'+Buffer.from(source).toString('base64'));
test('every job has bilingual roles and descriptions',()=>{assert.equal(jobs.length,4);for(const j of jobs){assert.ok(j.company);assert.equal(j.role.length,2);for(const item of j.items){assert.equal(item.length,2);assert.ok(item.every(Boolean));}}});
test('all skill categories have two labels and technologies',()=>{assert.equal(skills.length,9);for(const s of skills){assert.equal(s.length,3);assert.ok(s.every(Boolean));}});
