import test from 'node:test';import assert from 'node:assert/strict';import {calendarShortcut} from './calendar-shortcuts.mjs';
test('calendar keyboard actions',()=>{assert.equal(calendarShortcut('n'),'new');assert.equal(calendarShortcut('ArrowLeft'),'previous');assert.equal(calendarShortcut('/'),'search');assert.equal(calendarShortcut('w'),'week');assert.equal(calendarShortcut('x'),null)});
test('ignores typing and modifiers',()=>{assert.equal(calendarShortcut('n',false,true),null);assert.equal(calendarShortcut('n',true,false),null)});
