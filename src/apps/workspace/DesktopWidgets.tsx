import {useEffect,useState} from 'react';
export type Widget='metrics'|'mission'|'favorites'|'activity'|'roadmap';
export const widgetNames:Record<Widget,string>={metrics:'Career overview',mission:'Daily mission control',favorites:'Favorite apps',activity:'Recent notifications',roadmap:'Coming next'};
export function WorkspaceClock({timezone}:{timezone:string}){
 const [now,setNow]=useState(()=>new Date());
 useEffect(()=>{const timer=setInterval(()=>setNow(new Date()),15000);return()=>clearInterval(timer)},[]);
 return <div className="office-clock"><strong>{new Intl.DateTimeFormat('en-GB',{hour:'2-digit',minute:'2-digit',timeZone:timezone}).format(now)}</strong><small>{new Intl.DateTimeFormat('en-GB',{weekday:'short',day:'numeric',month:'short',timeZone:timezone}).format(now)} · {timezone}</small></div>
}
export function WidgetPreferences({widgets,change}:{widgets:Widget[];change:(v:Widget[])=>void}){
 function move(i:number,by:number){const next=[...widgets];const j=i+by;if(j<0||j>=next.length)return;[next[i],next[j]]=[next[j],next[i]];change(next)}
 return <div className="office-widget-settings"><h3>Dashboard widgets</h3><p>Choose and reorder the sections of your desktop.</p>{(Object.keys(widgetNames) as Widget[]).map(id=><label key={id} className="visual-toggle"><input type="checkbox" checked={widgets.includes(id)} onChange={e=>change(e.target.checked?[...widgets,id]:widgets.filter(x=>x!==id))}/>{widgetNames[id]}</label>)}{widgets.map((id,i)=><div className="office-widget-row" key={id}><span>{widgetNames[id]}</span><button type="button" disabled={i===0} aria-label={'Move '+widgetNames[id]+' up'} onClick={()=>move(i,-1)}>↑</button><button type="button" disabled={i===widgets.length-1} aria-label={'Move '+widgetNames[id]+' down'} onClick={()=>move(i,1)}>↓</button></div>)}</div>
}
