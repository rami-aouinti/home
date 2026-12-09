import {candidates,addDays,localStamp} from './calendar-time.mjs';
export const editable=e=>!e.allDay&&(!e.source||e.source==='calendar')&&!!e.startAt&&!!e.endAt;
export function gridTarget(day,minute,zone){
 if(!Number.isFinite(minute))return null;
 const n=Math.max(0,Math.min(1440,Math.round(minute/15)*15));
 const stamp=addDays(day,Math.floor(n/1440))+'T'+String(Math.floor(n%1440/60)).padStart(2,'0')+':'+String(n%60).padStart(2,'0')+':00';
 const options=candidates(stamp,zone);return options.length===1?options[0]:null;
}
export function changeTime(event,day,minute,zone,mode){
 if(!editable(event))return null;
 const target=gridTarget(day,minute,zone);if(!target)return null;
 const duration=Date.parse(event.endAt)-Date.parse(event.startAt);
 if(!Number.isFinite(duration)||duration<=0)return null;
 if(mode==='resize'){
  if(Date.parse(target)-Date.parse(event.startAt)<900000)return null;
  return {startAt:event.startAt,endAt:target};
 }
 if(mode!=='move')return null;
 const end=new Date(Date.parse(target)+duration).toISOString().replace('.000Z','Z');
 if(localStamp(target,zone).slice(0,10)<'1900-01-01'||end.slice(0,10)>'2100-12-31')return null;
 return {startAt:target,endAt:end};
}
