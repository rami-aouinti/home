import test from 'node:test';
import assert from 'node:assert/strict';
import {changeTime,gridTarget} from './time-grid-edit.mjs';
const e={source:'calendar',allDay:false,startAt:'2026-12-09T08:00:00Z',endAt:'2026-12-09T09:30:00Z'};
test('move rounds to 15 minutes and preserves elapsed duration',()=>assert.deepEqual(changeTime(e,'2026-12-10',610,'Europe/Berlin','move'),{startAt:'2026-12-10T09:15:00Z',endAt:'2026-12-10T10:45:00Z'}));
test('resize enforces minimum duration',()=>{assert.equal(changeTime(e,'2026-12-09',540,'Europe/Berlin','resize'),null);assert.deepEqual(changeTime(e,'2026-12-09',720,'Europe/Berlin','resize'),{startAt:e.startAt,endAt:'2026-12-09T11:00:00Z'})});
test('reject imported events, tasks, DST gaps and overlaps',()=>{for(const source of ['google','task'])assert.equal(changeTime({...e,source},'2026-12-10',600,'Europe/Berlin','move'),null);assert.equal(gridTarget('2026-03-29',150,'Europe/Berlin'),null);assert.equal(gridTarget('2026-10-25',150,'Europe/Berlin'),null)});
test('midnight rollover',()=>assert.equal(gridTarget('2026-12-09',1440,'Europe/Berlin'),'2026-12-09T23:00:00Z'));
