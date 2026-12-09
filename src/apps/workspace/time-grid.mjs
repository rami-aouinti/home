import {eventOnDay,localStamp} from './calendar-time.mjs';
const minute=s=>Number(s.slice(11,13))*60+Number(s.slice(14,16))+Number(s.slice(17,19)||0)/60;
export function layoutDay(items,day,zone){
 const blocks=[];
 for(const event of items){
  if(event.allDay||!event.startAt||!event.endAt||!eventOnDay(event,day,zone))continue;
  const a=localStamp(event.startAt,zone),b=localStamp(event.endAt,zone);
  const start=a.slice(0,10)<day?0:minute(a);
  const end=b.slice(0,10)>day?1440:minute(b);
  if(start>=1440||end<=0)continue;
  // A repeated DST hour can run backwards on a wall-clock grid; keep it visible.
  blocks.push({event,start,end:Math.min(1440,Math.max(start+1,end)),lane:0,lanes:1});
 }
 blocks.sort((a,b)=>a.start-b.start||b.end-a.end||a.event.id.localeCompare(b.event.id));
 let group=[],ends=[],boundary=-1;
 const flush=()=>{for(const b of group)b.lanes=ends.length;group=[];ends=[];boundary=-1};
 for(const b of blocks){if(b.start>=boundary&&group.length)flush();let lane=ends.findIndex(e=>e<=b.start);if(lane<0)lane=ends.length;ends[lane]=b.end;b.lane=lane;group.push(b);boundary=Math.max(boundary,b.end)}
 flush();return blocks;
}
