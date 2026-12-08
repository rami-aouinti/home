import {useEffect,useState} from 'react';
import type {FormEvent} from 'react';
import {request,ApiError} from '../api';
import './admin.css';
import {CvStudio} from './CvStudio';
import {ProfileContactEditor} from './ProfileContactEditor';
import type {ContactSettings} from '../profile';
import {MediaStudio,MediaPicker,MediaAccess} from './MediaStudio';
import './visual.css';
import {VisualEditor,cleanLines} from './VisualEditor';
import './studio-premium.css';
import {StudioIcon} from './StudioIcon';
import {RecruiterCrm} from './RecruiterCrm';
type Module='profile'|'career'|'technology'|'project'|'translation';
type Draft={revision:number;publishedRevision?:number;[key:string]:unknown};
const modules:Module[]=['profile','career','technology','project','translation'];
const names:Record<string,string>={dashboard:'Dashboard',profile:'Profile',career:'Career & education',technology:'Technologies',project:'Projects',translation:'Translations',media:'Media library',cv:'CV manager',recruiter:'Recruiter CRM'};
const msg=(e:unknown)=>e instanceof Error?e.message:'Unexpected error';
export function Admin(){
 const [token,setToken]=useState(''),[email,setEmail]=useState(''),[password,setPassword]=useState(''),[error,setError]=useState(''),[busy,setBusy]=useState(false),[page,setPage]=useState('dashboard'),[locale,setLocale]=useState('de'),[dark,setDark]=useState(true);
 const [editorDirty,setEditorDirty]=useState(false);
 function canLeave(){return !editorDirty||window.confirm('Discard unsaved content changes?')}
 function navigate(next:string){if(canLeave()){setEditorDirty(false);setPage(next);setError('')}}
 useEffect(()=>{if(!editorDirty)return;const warn=(e:BeforeUnloadEvent)=>{e.preventDefault();e.returnValue=''};window.addEventListener('beforeunload',warn);return()=>window.removeEventListener('beforeunload',warn)},[editorDirty]);
 useEffect(()=>{document.title='RA. Studio';document.documentElement.lang='en';document.documentElement.classList.toggle('dark',dark)},[dark]);
 function fail(e:unknown){if(e instanceof ApiError&&e.status===401){setToken('');setEditorDirty(false);setError('Session expired. Sign in again.')}else setError(msg(e))}
 async function login(e:FormEvent){e.preventDefault();setBusy(true);setError('');try{const result=await request<{accessToken:string;expiresIn:number}>('/admin/login',undefined,{method:'POST',body:JSON.stringify({email,password})});await request('/admin/me',result.accessToken);setToken(result.accessToken);setPage('dashboard')}catch(e){setError(msg(e))}finally{setPassword('');setBusy(false)}}
 async function logout(){if(!canLeave())return;setEditorDirty(false);try{await request('/admin/logout',token,{method:'POST'})}catch{}finally{setToken('');setError('')}}
 if(!token)return <div className="studio-login"><form onSubmit={login} className="studio-panel"><a href="/" className="studio-brand">RA.</a><small>PRIVATE WORKSPACE</small><h1>Portfolio Studio</h1><p>Sign in to manage your professional portfolio.</p><label>Email<input type="email" autoComplete="username" required value={email} onChange={e=>setEmail(e.target.value)}/></label><label>Password<input type="password" autoComplete="current-password" required value={password} onChange={e=>setPassword(e.target.value)}/></label>{error&&<p role="alert" className="studio-error">{error}</p>}<button className="studio-primary" disabled={busy}>{busy?'Signing in…':'Sign in →'}</button><a href="/">← Public portfolio</a></form></div>;
 return <MediaAccess.Provider value={{token,fail}}><div className="studio"><aside className="studio-sidebar"><a className="studio-brand" href="/">RA. <span>Studio</span></a><small>CONTENT WORKSPACE</small>{Object.entries(names).map(([key,title])=><button key={key} aria-current={page===key?'page':undefined} onClick={()=>navigate(key)}><StudioIcon name={key}/>{title}</button>)}<a href="/">↗ Public portfolio</a></aside><div className="studio-main"><header className="studio-top"><strong>{names[page]}</strong><select aria-label="Content language" value={locale} onChange={e=>{if(canLeave()){setEditorDirty(false);setLocale(e.target.value)}}}><option value="de">Deutsch</option><option value="en">English</option></select><button onClick={()=>setDark(!dark)} aria-label="Toggle theme">{dark?'☀':'☾'}</button><button onClick={logout}>Sign out</button></header>{error&&<p role="alert" className="studio-error">{error}</p>}{page==='dashboard'?<Dashboard token={token} fail={fail} go={navigate}/>:modules.includes(page as Module)?<Editor key={page+locale} module={page as Module} locale={locale} token={token} fail={fail} onDirty={setEditorDirty}/>:page==='media'?<MediaStudio token={token} fail={fail}/>:page==='recruiter'?<RecruiterCrm token={token} fail={fail}/>:<CvStudio token={token} locale={locale} fail={fail}/>}</div></div></MediaAccess.Provider>
}
function Dashboard({token,fail,go}:{token:string;fail:(e:unknown)=>void;go:(p:string)=>void}){
 const [coverage,setCoverage]=useState<{total:number;complete:number;missing:{key:string;missingLocales:string[]}[]}|null>(null);
 useEffect(()=>{let active=true;request<typeof coverage>('/admin/translation/coverage',token).then(x=>{if(active)setCoverage(x)}).catch(e=>{if(active)fail(e)});return()=>{active=false}},[token]);
 return <section><p className="studio-kicker">YOUR PROFESSIONAL BRAND</p><h1>Content overview</h1><div className="studio-grid">{Object.entries(names).filter(([k])=>k!=='dashboard').map(([k,v])=><button className="studio-tile" key={k} onClick={()=>go(k)}><StudioIcon name={k}/><strong>{v}</strong><span>Open module →</span></button>)}</div>{coverage&&<div className="studio-panel"><h2>Translation coverage</h2><strong>{coverage.complete} / {coverage.total} complete</strong><progress value={coverage.complete} max={Math.max(1,coverage.total)}/>{coverage.missing.slice(0,20).map(x=><p key={x.key}>{x.key} · {x.missingLocales.join(', ')}</p>)}</div>}</section>
}
function Editor({module,locale,token,fail,onDirty}:{module:Module;locale:string;token:string;fail:(e:unknown)=>void;onDirty:(v:boolean)=>void}){
 const path='/admin/'+module+'/'+locale;
 const [draft,setDraft]=useState<Draft|null>(null),[text,setText]=useState(''),[original,setOriginal]=useState(''),[busy,setBusy]=useState(false),[status,setStatus]=useState(''),[history,setHistory]=useState<unknown[]>([]);
 function accept(d:Draft){setDraft(d);const json=JSON.stringify(d[module],null,2);setText(json);setOriginal(json)}
 async function load(){setBusy(true);try{accept(await request<Draft>(path,token));setHistory((await request<{items:unknown[]}>(path+'/history',token)).items)}catch(e){fail(e)}finally{setBusy(false)}}
 useEffect(()=>{void load()},[path,token]);
 const dirty=text!==original;
 const [raw,setRaw]=useState(false);
 useEffect(()=>{onDirty(dirty)},[dirty,onDirty]);
 useEffect(()=>{if(!status)return;const timer=setTimeout(()=>setStatus(''),4500);return()=>clearTimeout(timer)},[status]);
 async function save(){if(!draft)return;setBusy(true);setStatus('');try{const value=cleanLines(JSON.parse(text));accept(await request<Draft>(path,token,{method:'PUT',body:JSON.stringify({revision:draft.revision,[module]:value})}));setStatus('Draft saved. Not published.')}catch(e){fail(e)}finally{setBusy(false)}}
 async function publish(){if(!draft||dirty||!window.confirm('Publish this saved revision?'))return;setBusy(true);try{await request(path+'/publish',token,{method:'POST',body:JSON.stringify({revision:draft.revision})});setStatus('Published successfully.');await load()}catch(e){fail(e)}finally{setBusy(false)}}
 let fields:Record<string,unknown>={};let valid=true;try{const parsed=JSON.parse(text);if(!parsed||typeof parsed!=='object'||Array.isArray(parsed))throw Error();fields=parsed}catch{valid=false}
 return <section className="studio-panel"><p className="studio-kicker">{locale.toUpperCase()} CONTENT</p><h1>{names[module]}</h1><p>Draft revisions are separate from public content.</p>{draft&&<><p>Revision {draft.revision}{dirty?' · Unsaved changes':''}</p><div className="visual-toolbar"><strong>{dirty?'Unsaved changes':'Saved draft'}</strong>{module!=='profile'&&<button disabled={raw&&!valid} onClick={()=>setRaw(!raw)}>{raw?'Visual editor':'Advanced JSON'}</button>}</div><fieldset disabled={busy} style={{border:0,padding:0,margin:0,minWidth:0}}>{module==='profile'?<>{Object.entries(fields).filter(([key])=>key!=='contact').map(([key,val])=><label key={key}>{key}{key==='summary'?<textarea value={String(val)} onChange={e=>setText(JSON.stringify({...fields,[key]:e.target.value},null,2))}/>:<><input value={String(val)} onChange={e=>setText(JSON.stringify({...fields,[key]:e.target.value},null,2))}/>{(key==='portraitUrl'||key==='resumeUrl')&&<MediaPicker pdf={key==='resumeUrl'} onSelect={url=>setText(JSON.stringify({...fields,[key]:url},null,2))}/>}</>}</label>)}<ProfileContactEditor value={fields.contact as ContactSettings|undefined} onChange={v=>setText(JSON.stringify({...fields,contact:v},null,2))}/></>:!raw&&valid?<VisualEditor module={module} value={fields} change={v=>setText(JSON.stringify(v,null,2))}/>:<label>Structured content editor (JSON)<textarea className="studio-json" spellCheck={false} value={text} onChange={e=>setText(e.target.value)}/></label>}</fieldset><div className="studio-actions visual-savebar"><button disabled={busy} onClick={()=>{if(!dirty||window.confirm('Discard unsaved changes?'))void load()}}>Reload</button><button disabled={busy||!dirty||!valid} onClick={save}>Save draft</button><button className="studio-primary" disabled={busy||dirty} onClick={publish}>Publish</button></div>{status&&<p className="visual-toast" role="status">{status}</p>}<details><summary>Audit history</summary><pre>{JSON.stringify(history,null,2)}</pre></details></>}{!draft&&(busy?<div role="status" aria-label="Loading content">{[1,2,3].map(i=><div key={i} className="visual-skeleton"/>)}</div>:<button onClick={load}>Retry</button>)}</section>
}
