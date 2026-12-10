import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
const source=readFileSync(new URL('../src/portfolioThemes.ts',import.meta.url),'utf8');
const themes=JSON.parse(source.slice(source.indexOf('['),source.indexOf('] as const;')+1));
const css=readFileSync(new URL('../src/portfolio-themes.css',import.meta.url),'utf8');
const keys=['bg','card','fg','muted','line','accent','soft','secondary'];
test('all theme surfaces are distinct and CSS matches preview palettes',()=>{for(const mode of ['light','dark']){assert.equal(new Set(themes.map(t=>t[mode][0])).size,themes.length);for(const t of themes){const selector='html'+(mode==='dark'?'.dark':'')+'[data-portfolio-theme="'+t.id+'"]';const line=css.split('\n').find(l=>l.startsWith(selector+'{'));assert.ok(line,selector);t[mode].forEach((value,i)=>{const expected=i===5?'var(--custom-'+(mode==='dark'?'darkPrimary':'primary')+','+value+')':i===7?'var(--custom-'+(mode==='dark'?'darkSecondary':'secondary')+','+value+')':value;assert.ok(line.includes('--'+keys[i]+':'+expected),selector+' '+keys[i]);});}}});
