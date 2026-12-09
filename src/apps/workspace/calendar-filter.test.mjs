import test from 'node:test';import assert from 'node:assert/strict';import {filterEvents} from './calendar-filter.mjs';
const a=[{title:'Interview',category:'career',location:'Berlin',description:''},{title:'Meeting',source:'google',category:'google',description:'Planning',location:''},{title:'Deadline',source:'task',category:'task',description:'',location:''}];
test('source defaults to workspace',()=>assert.deepEqual(filterEvents(a,'calendar','',''),[a[0]]));
test('combined filters and case insensitive search',()=>{assert.deepEqual(filterEvents(a,'google','google',' PLANNING '),[a[1]]);assert.deepEqual(filterEvents(a,'google','career',''),[]);assert.deepEqual(filterEvents(a,'','','berlin'),[a[0]])});
test('reset preserves input',()=>assert.deepEqual(filterEvents(a,'','',''),a));
