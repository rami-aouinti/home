export const dayString=d=>d.toISOString().slice(0,10);
export function addDays(s,n){const d=new Date(s+'T12:00:00Z');d.setUTCDate(d.getUTCDate()+n);return dayString(d)}
const formatters=new Map();
function formatter(zone){let f=formatters.get(zone);if(!f){f=new Intl.DateTimeFormat('en-GB',{timeZone:zone,year:'numeric',month:'2-digit',day:'2-digit',hour:'2-digit',minute:'2-digit',second:'2-digit',hourCycle:'h23'});if(formatters.size>=32)formatters.delete(formatters.keys().next().value);formatters.set(zone,f)}return f}
export function localStamp(instant,zone){const p=formatter(zone).formatToParts(new Date(instant));const v=k=>p.find(x=>x.type===k).value;return v('year')+'-'+v('month')+'-'+v('day')+'T'+v('hour')+':'+v('minute')+':'+v('second')}
export function candidates(local,zone){if(!/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(:\d{2})?$/.test(local))return [];const full=local.length===16?local+':00':local;const target=Date.parse(full+'Z');if(!Number.isFinite(target))return [];const offsets=new Set();for(let h=-48;h<=48;h+=6){const t=target+h*3600000;offsets.add(Date.parse(localStamp(t,zone)+'Z')-t)}return [...offsets].map(o=>target-o).filter(t=>localStamp(t,zone)===full).sort((a,b)=>a-b).map(t=>new Date(t).toISOString().replace('.000Z','Z'))}
export function eventOnDay(e,day,zone){if(e.allDay)return e.startDate<=day&&e.endDate>day;const start=localStamp(e.startAt,zone).slice(0,10),last=localStamp(Date.parse(e.endAt)-1,zone).slice(0,10);return start<=day&&last>=day}
export function weekStart(s){return addDays(s,-((new Date(s+'T12:00:00Z').getUTCDay()+6)%7))}
