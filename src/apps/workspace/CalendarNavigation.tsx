import {useState,useEffect} from 'react';
import {addDays,weekStart} from './calendar-time.mjs';
type Props={selected:string;today:string;busy:boolean;onSelect:(day:string)=>void;source:string;onSource:(source:string)=>void;category:string;onCategory:(category:string)=>void;query:string;onQuery:(query:string)=>void;items:{source?:string;category:string}[]};
const sources=[['','All sources'],['calendar','Workspace'],['task','Tasks'],['google','Google Calendar']];
const categories=['personal','career','administration','development','health','other','task','google'];
export function CalendarNavigation({selected,today,busy,onSelect,source,onSource,category,onCategory,query,onQuery,items}:Props){
 const [month,setMonth]=useState(selected.slice(0,7)+'-01');
 useEffect(()=>setMonth(selected.slice(0,7)+'-01'),[selected]);
 const shift=(n:number)=>{const d=new Date(month+'T12:00:00Z');d.setUTCMonth(d.getUTCMonth()+n);const value=d.toISOString().slice(0,10);if(value>='1900-02-01'&&value<='2099-12-01')setMonth(value)};
 const days=Array.from({length:42},(_,i)=>addDays(weekStart(month),i));
 return <aside className="calendar-navigation" aria-label="Calendar navigation">
 <p className="calendar-nav-eyebrow">JUMP TO DATE</p><div className="calendar-mini-heading"><button type="button" aria-label="Previous mini calendar month" onClick={()=>shift(-1)} disabled={busy}>‹</button><strong>{new Intl.DateTimeFormat('en-GB',{month:'short',year:'numeric',timeZone:'UTC'}).format(new Date(month+'T12:00:00Z'))}</strong><button type="button" aria-label="Next mini calendar month" onClick={()=>shift(1)} disabled={busy}>›</button></div>
 <div className="calendar-mini-grid">{['M','T','W','T','F','S','S'].map((d,i)=><span key={i}>{d}</span>)}{days.map(day=><button type="button" key={day} disabled={busy||day<'1900-02-01'||day>'2099-12-01'} aria-label={'Jump to '+day} aria-current={day===today?'date':undefined} aria-pressed={day===selected} className={(day.slice(0,7)!==month.slice(0,7)?'outside ':'')+(day===today?'is-today':'')} onClick={()=>onSelect(day)}>{day.slice(-2)}</button>)}</div>
 <label>Search visible period<input type="search" value={query} maxLength={200} disabled={busy} placeholder="Title, location, notes" onChange={e=>onQuery(e.target.value)}/></label>
 <div className="calendar-source-list"><h3>Sources</h3>{sources.map(([id,label])=><button type="button" key={id} disabled={busy} aria-pressed={source===id} onClick={()=>onSource(source===id?'':id)}><span><i className={"calendar-source-dot source-"+(id||"all")}/>{label}</span><small>{items.filter(e=>!id||(e.source||'calendar')===id).length}</small></button>)}</div>
 <div className="calendar-source-list"><h3>Categories</h3>{categories.map(id=><button type="button" key={id} disabled={busy} aria-pressed={category===id} onClick={()=>onCategory(category===id?'':id)}><span><i className={'calendar-legend category-'+id}/>{id}</span><small>{items.filter(e=>e.category===id).length}</small></button>)}</div>
 <button type="button" disabled={busy||(!source&&!category&&!query)} onClick={()=>{onSource('');onCategory('');onQuery('')}}>Reset filters</button>
 </aside>
}
