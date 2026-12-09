import test from 'node:test';
import assert from 'node:assert/strict';
import {layoutDay} from './time-grid.mjs';
const event=(id,startAt,endAt)=>({id,startAt,endAt,allDay:false,startDate:null,endDate:null});
test('overlap lanes and adjacent events',()=>{const rows=layoutDay([event('a','2026-12-09T08:00:00Z','2026-12-09T10:00:00Z'),event('b','2026-12-09T09:00:00Z','2026-12-09T11:00:00Z'),event('c','2026-12-09T11:00:00Z','2026-12-09T12:00:00Z')],'2026-12-09','Europe/Berlin');assert.equal(rows[0].start,540);assert.equal(rows[0].lanes,2);assert.equal(rows[1].lane,1);assert.equal(rows[2].lanes,1)});
test('overnight clipping',()=>{const rows=layoutDay([event('a','2026-12-08T22:00:00Z','2026-12-09T02:00:00Z')],'2026-12-09','Europe/Berlin');assert.equal(rows[0].start,0);assert.equal(rows[0].end,180)});
