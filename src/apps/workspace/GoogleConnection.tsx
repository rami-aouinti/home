import {useEffect,useRef,useState} from 'react';
import {request,ApiError} from '../../api';
const root='/admin/workspace/calendar/google';
type Status={enabled:boolean;connected:boolean;authorizationAvailable:boolean;expiresAt?:string;updatedAt?:string};
type GoogleCalendar={id:string;summary?:string;summaryOverride?:string;primary?:boolean;timeZone?:string};
type Source={id:string;calendarId:string;lastSuccessAt:string|null;nextRunAt:string;failures:number|string};
type Run={id:string|number;sourceId:string;status:string;created:number;updated:number;removed:number;finishedAt:string;errorCode:string|null};
type Sync={status:string;created?:number;updated?:number;removed?:number};
export function GoogleConnection({token,fail,onChanged}:{token:string;fail:(e:unknown)=>void;onChanged:()=>void}){
 const [status,setStatus]=useState<Status|null>(null),[sources,setSources]=useState<Source[]>([]),[history,setHistory]=useState<Run[]>([]),[calendars,setCalendars]=useState<GoogleCalendar[]>([]),[selected,setSelected]=useState(''),[busy,setBusy]=useState(false),[waiting,setWaiting]=useState(false),[notice,setNotice]=useState(''),[error,setError]=useState('');
 const lock=useRef(false),popup=useRef<Window|null>(null),cleanup=useRef<(()=>void)|null>(null),alive=useRef(true);
 function report(e:unknown){if(!alive.current)return;if(e instanceof ApiError&&(e.status===401||e.status===403)){fail(e);return}setError(e instanceof Error?e.message:'Google Calendar request failed')}
 async function refresh(){const [s,a,h]=await Promise.all([request<Status>(root+'/status',token),request<{items:Source[]}>(root+'/sources',token),request<{items:Run[]}>(root+'/history',token)]);if(alive.current){setStatus(s);setSources(a.items);setHistory(h.items);if(!s.connected){setCalendars([]);setSelected('')}}}
 async function action(fn:()=>Promise<void>){if(lock.current)return;lock.current=true;setBusy(true);setError('');setNotice('');try{await fn()}catch(e){report(e)}finally{lock.current=false;if(alive.current)setBusy(false)}}
 useEffect(()=>{alive.current=true;void action(refresh);return()=>{alive.current=false;cleanup.current?.();popup.current?.close();popup.current=null}},[token]);
 function connect(){
  if(lock.current||waiting)return;
  // Open synchronously from the click to avoid popup blockers.
  const w=window.open('about:blank','ra-google-calendar-'+crypto.randomUUID(),'popup,width=600,height=720');
  if(!w){setError('Allow popups for this site and try again.');return}
  popup.current=w;setWaiting(true);setError('');setNotice('');lock.current=true;setBusy(true);
  let stop=()=>{};let timer=0,watch=0;
  const finish=()=>{if(popup.current!==w)return;stop();w.close();popup.current=null;lock.current=false;if(alive.current){setWaiting(false);setBusy(false)}};
  cleanup.current=finish;
  void(async()=>{try{
   const a=await request<{authorizationUrl:string}>(root+'/authorize',token,{method:'POST'});
   if(!alive.current||w.closed){if(popup.current===w)finish();return}
   const url=new URL(a.authorizationUrl);
   const expected=url.searchParams.get('state');
   if(url.origin!=='https://accounts.google.com'||url.pathname!=='/o/oauth2/v2/auth'||!expected||!/^[A-Za-z0-9_-]{43}$/.test(expected)){throw new Error('Invalid authorization URL')}
   const listener=(e:MessageEvent)=>{
    if(e.origin!==location.origin||e.source!==w||e.data?.type!=='ra-google-calendar-callback'||e.data.state!==expected)return;
    stop();w.close();
    void(async()=>{try{if(e.data.error||typeof e.data.code!=='string'||e.data.code.length>4096)throw new Error('Google authorization was cancelled.');await request(root+'/complete',token,{method:'POST',body:JSON.stringify({state:expected,code:e.data.code})});await refresh();if(alive.current)setNotice('Google Calendar connected. Select the calendars to synchronize.')}catch(err){report(err)}finally{finish()}})();
   };
   stop=()=>{window.removeEventListener('message',listener);window.clearTimeout(timer);window.clearInterval(watch);cleanup.current=null};
   cleanup.current=finish;
   window.addEventListener('message',listener);
   timer=window.setTimeout(()=>{if(alive.current)setError('Authorization expired. Try again.');finish()},600000);
   watch=window.setInterval(()=>{if(w.closed){if(alive.current)setError('Authorization window closed.');finish()}},750);
   w.location.href=url.href;
  }catch(e){if(popup.current===w){report(e);finish()}}})();
 }
 const title=(id:string)=>{const c=calendars.find(x=>x.id===id);return c?.summaryOverride||c?.summary||id};
 const utc=(s:string|null|undefined)=>s?new Date(s.replace(' ','T').replace(/ UTC$/,'')+'Z').toLocaleString('en-GB'):'Never';
 return <section className="google-connection" aria-label="Google Calendar integration"><div className="office-heading"><div><p className="office-kicker">EXTERNAL CALENDARS · READ ONLY</p><h2>Google Calendar</h2><p>Connect an account and choose which calendars to import. Google events cannot be edited here.</p></div><button disabled={busy} onClick={()=>void action(refresh)}>Refresh status</button></div>
 {!status?<p role="status">Connection status unavailable.</p>:<div className="google-status"><strong>{status.connected?'Connected':status.enabled?'Not connected':'Not configured'}</strong><small>{status.enabled?'Read-only access':'Server integration disabled'}</small>{status.connected&&<small>Credential updated: {utc(status.updatedAt)}</small>}</div>}
 {status&&!status.connected&&<button className="office-primary" disabled={busy||!status.authorizationAvailable} onClick={connect}>{waiting?'Waiting for Google consent…':'Connect Google Calendar'}</button>}
 {waiting&&<button onClick={()=>cleanup.current?.()}>Cancel connection</button>}
 {status?.connected&&<><div className="office-heading"><h3>Selected calendars</h3><button disabled={busy||!status.enabled} onClick={()=>void action(async()=>{const result=await request<{items:GoogleCalendar[]}>(root+'/calendars',token);setCalendars(result.items);setSelected('');setNotice(result.items.length?'Choose a calendar below.':'No accessible calendars.')})}>Discover calendars</button></div>
 {calendars.length>0&&<div className="google-source-picker"><label>Available calendar<select value={selected} onChange={e=>setSelected(e.target.value)} disabled={busy}><option value="">Select a calendar</option>{calendars.filter(c=>!sources.some(s=>s.calendarId===c.id)).map(c=><option key={c.id} value={c.id}>{c.summaryOverride||c.summary||c.id}{c.primary?' (Primary)':''}</option>)}</select></label><button disabled={busy||!selected} onClick={()=>void action(async()=>{await request(root+'/sources',token,{method:'POST',body:JSON.stringify({calendarId:selected})});setSelected('');await refresh();setNotice('Calendar selected. Synchronize now or wait for the configured server scheduler.')})}>Add calendar</button></div>}
 {!sources.length&&<p>No calendars selected.</p>}
 {sources.map(s=><article key={s.id} className="google-source"><div><strong>{title(s.calendarId)}</strong><small>Last successful sync: {utc(s.lastSuccessAt)}</small><small>Next scheduled sync: {utc(s.nextRunAt)} · Failures: {s.failures}</small></div><div className="google-source-actions"><button disabled={busy||!status.enabled} onClick={()=>void action(async()=>{const x=await request<Sync>(root+'/sources/'+s.id+'/sync',token,{method:'POST',signal:AbortSignal.timeout(180000)});await refresh();onChanged();if(x.status==='success')setNotice('Sync complete · '+(x.created??0)+' created, '+(x.updated??0)+' updated, '+(x.removed??0)+' removed');else setError(x.status==='skipped'?'Sync already running or unavailable.':'Sync failed. Check history.')})}>Sync now</button><button disabled={busy} onClick={()=>{if(confirm('Remove this calendar and its imported copies from Workspace?'))void action(async()=>{await request(root+'/sources/'+s.id,token,{method:'DELETE'});await refresh();onChanged();setNotice('Calendar removed from Workspace.')})}}>Remove</button></div></article>)}
 <h3>Synchronization history</h3>{!history.length?<p>No synchronization history yet.</p>:<div className="google-history">{history.map(h=><article key={h.id}><strong>{h.status}</strong><small>{utc(h.finishedAt)} · {h.created} created · {h.updated} updated · {h.removed} removed</small>{h.errorCode&&<small>Synchronization failed</small>}</article>)}</div>}
 <button disabled={busy} onClick={()=>{if(confirm('Disconnect Google and remove all imported calendars and history from Workspace?'))void action(async()=>{const x=await request<{providerRevoked:boolean}>(root+'/connection',token,{method:'DELETE'});await refresh();onChanged();setNotice(x.providerRevoked?'Disconnected and Google access revoked.':'Local connection removed. Revoke remaining access in your Google account settings.')})}}>Disconnect Google</button></>}
 {busy&&!waiting&&<p role="status">Working…</p>}{notice&&<p role="status">{notice}</p>}{error&&<p role="alert">{error}</p>}</section>
}
