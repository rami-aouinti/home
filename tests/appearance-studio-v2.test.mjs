import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
const read=p=>readFileSync(new URL('../'+p,import.meta.url),'utf8');
test('appearance V2 keeps revision-checked publishing and local previews',()=>{const s=read('src/admin/AppearanceStudio.tsx');for(const v of ['revision:saved.revision','...colors','ThemeThumbnail','Filter theme family','Preview viewport','Preview mode','aria-live="polite"','t.id===saved?.theme','appearance-preview-'])assert.ok(s.includes(v),v);assert.ok(read('src/admin/appearance.css').includes('.appearance-preview-mobile'));});
