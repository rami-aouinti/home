import {useEffect,useMemo,useState} from 'react';
import {eventOnDay,localStamp} from './calendar-time.mjs';
import {layoutDay} from './time-grid.mjs';
type GridEvent={id:string;title:string;category:string;allDay:boolean;startAt:string|null;endAt:string|null;startDate:string|null;endDate:string|null;source?:string};
export function TimeGrid<T extends GridEvent>({days,items,timezone,busy,onOpen,onCreate}:{days:string[];items:T[];timezone:string;busy:boolean;onOpen:(e:T)=>void;onCreate:(day:string,minute:number)=>void}){
 const [now,setNow]=useState(Date.now());
 useEffect(()=>{const timer=setInterval(()=>setNow(Date.now()),30000);return()=>clearInterval(timer)},[]);
 const stamp=localStamp(now,timezone),today=stamp.slice(0,10),minute=Number(stamp.slice(11,13))*60+Number(stamp.slice(14,16));
 const columns=useMemo(()=>days.map(day=>({day,all:items.filter(e=>e.allDay&&eventOnDay(e,day,timezone)),timed:layoutDay(items,day,timezone)})),[days.join(','),items,timezone]);
 return <div className="time-grid-scroll"><div className="time-grid" style={{gridTemplateColumns:'56px repeat('+days.length+', minmax(130px,1fr))'}}>
 <div className="time-grid-label">Time</div>{columns.map(c=><div key={c.day} className={'time-grid-date'+(c.day===today?' is-today':'')}><small>{new Intl.DateTimeFormat('en-GB',{weekday:'short',timeZone:'UTC'}).format(new Date(c.day+'T12:00:00Z'))}</small><strong>{c.day.slice(8)}</strong></div>)}
 <div className="time-grid-label">All day</div>{columns.map(c=><div key={c.day} className="time-grid-all-day">{c.all.map(e=><button type="button" disabled={busy} key={e.id} className={'time-grid-pill category-'+e.category} onClick={()=>onOpen(e)}>{e.title}</button>)}</div>)}
 <div className="time-grid-hours">{Array.from({length:24},(_,h)=><div key={h}>{String(h).padStart(2,'0')}:00</div>)}</div>
 {columns.map(c=><div className="time-grid-track" key={c.day}>{Array.from({length:24},(_,h)=><button key={h} type="button" disabled={busy} className="time-grid-slot" aria-label={'Create appointment '+c.day+' '+String(h).padStart(2,'0')+':00'} onClick={()=>onCreate(c.day,h*60)}/>)}{c.timed.map(b=><button type="button" disabled={busy} key={b.event.id} className={'time-grid-block category-'+b.event.category} style={{top:(b.start/1440*100)+'%',height:Math.max((b.end-b.start)/1440*100,1.5)+'%',left:(b.lane/b.lanes*100)+'%',width:(100/b.lanes)+'%'}} title={b.event.title} onClick={()=>onOpen(b.event)}><small>{localStamp(b.event.startAt!,timezone).slice(11,16)} · {b.event.source==='google'?'Google':'Workspace'}</small><strong>{b.event.title}</strong></button>)}{c.day===today&&<div className="time-grid-now" aria-hidden="true" style={{top:(minute/1440*100)+'%'}}/>}</div>)}
 </div></div>
}
