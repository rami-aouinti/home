import {useContext,useRef,useState,useEffect} from 'react';
import {MediaAccess} from './MediaStudio';
import {request,ApiError} from '../api';
import type {Project} from '../publicContent';
type Shot=Project['screenshots'][number];
type Asset={id:string;mime:string;publicUrl:string|null};
type Entry={id:string;file:File;url:string;assetId?:string;error?:string;progress:number};
function upload(file:File,token:string,signal:AbortSignal,progress:(value:number)=>void):Promise<Asset>{
 return new Promise((resolve,reject)=>{
  const xhr=new XMLHttpRequest();const abort=()=>xhr.abort();
  if(signal.aborted){reject(new Error('Upload cancelled'));return}
  signal.addEventListener('abort',abort,{once:true});const cleanup=()=>signal.removeEventListener('abort',abort);
  xhr.open('POST','/api/v1/admin/media');xhr.timeout=60000;xhr.setRequestHeader('Authorization','Bearer '+token);
  xhr.upload.onprogress=e=>{if(e.lengthComputable)progress(Math.round(e.loaded/e.total*100))};
  xhr.onload=()=>{cleanup();let body;try{body=JSON.parse(xhr.responseText)}catch{reject(new Error('Invalid upload response'));return}if(xhr.status!==201){reject(new ApiError(xhr.status,body.error||'Upload failed'));return}resolve(body)};
  xhr.onerror=()=>{cleanup();reject(new Error('Network error'))};xhr.ontimeout=()=>{cleanup();reject(new Error('Upload timed out'))};xhr.onabort=()=>{cleanup();reject(new Error('Upload cancelled'))};
  const form=new FormData();form.append('file',file);try{xhr.send(form)}catch(e){cleanup();reject(e)}
 });
}
export function ScreenshotUpload({remaining,projectName,onAdd,onBusy}:{remaining:number;projectName:string;onAdd:(shots:Shot[])=>void;onBusy:(busy:boolean)=>void}){
 const access=useContext(MediaAccess),input=useRef<HTMLInputElement>(null),controller=useRef<AbortController|null>(null),urls=useRef(new Set<string>());
 const [entries,setEntries]=useState<Entry[]>([]),[busy,setBusy]=useState(false),[hover,setHover]=useState(false),[message,setMessage]=useState('');
 useEffect(()=>()=>{controller.current?.abort();urls.current.forEach(url=>URL.revokeObjectURL(url));urls.current.clear()},[]);
 function remove(id:string){setEntries(prev=>prev.filter(e=>e.id!==id));const entry=entries.find(e=>e.id===id);if(entry){URL.revokeObjectURL(entry.url);urls.current.delete(entry.url)}}
 function choose(files:FileList|File[]){
  if(busy)return;const next:Entry[]=[];let rejected=0;const room=Math.max(0,remaining-entries.length);
  for(const file of Array.from(files)){if(next.length>=room||!['image/jpeg','image/png','image/webp'].includes(file.type)||file.size<1||file.size>10*1024*1024){rejected++;continue}const url=URL.createObjectURL(file);urls.current.add(url);next.push({id:crypto.randomUUID(),file,url,progress:0})}
  setEntries(prev=>[...prev,...next]);setMessage(rejected?rejected+' file(s) skipped: check format, size or available slots.':'');
 }
 async function publish(){
  if(!access||busy||controller.current||!entries.length||entries.length>remaining)return;
  if(!window.confirm('Make these screenshots publicly accessible and add them to '+projectName+'? Check that no private data is visible.'))return;
  const abort=new AbortController();controller.current=abort;setBusy(true);onBusy(true);setMessage('');
  const added:Shot[]=[];const done=new Set<string>();let failed=0;
  try{
   for(const entry of entries){
    if(abort.signal.aborted)break;
    const update=(patch:Partial<Entry>)=>setEntries(prev=>prev.map(x=>x.id===entry.id?{...x,...patch}:x));
    try{
     update({error:undefined});
     let id=entry.assetId;
     if(!id){const asset=await upload(entry.file,access.token,abort.signal,progress=>update({progress}));if(!asset.mime.startsWith('image/'))throw new Error('Image required');id=asset.id;update({assetId:id,progress:100})}
     const alt=Array.from(entry.file.name.replace(/\.[^.]+$/,'').replace(/[_-]+/g,' ')).slice(0,60).join('');
     const published=await request<Asset>('/admin/media/'+id,access.token,{method:'PUT',body:JSON.stringify({altDe:alt,altEn:alt,published:true}),signal:abort.signal});
     if(!published.publicUrl||!/^\/api\/v1\/media\/[a-f0-9]{32}\.(jpg|png|webp)$/.test(published.publicUrl))throw new Error('Published image URL unavailable');
     added.push({url:published.publicUrl,alt});done.add(entry.id);
    }catch(e){failed++;update({error:e instanceof Error?e.message:'Upload failed'});if(e instanceof ApiError&&e.status===401){access.fail(e);break}}
   }
   if(!abort.signal.aborted){
    if(added.length)onAdd(added);
    setEntries(prev=>prev.filter(x=>!done.has(x.id)));
    for(const entry of entries)if(done.has(entry.id)){URL.revokeObjectURL(entry.url);urls.current.delete(entry.url)}
    setMessage(added.length+' screenshot(s) added to draft.'+(failed?' '+failed+' failed; retry remaining images.':' Save draft, then Publish project.'));
   }
  }finally{controller.current=null;if(!abort.signal.aborted){setBusy(false);onBusy(false)}}
 }
 return <div className="shot-uploader"><div className={'media-drop'+(hover?' active':'')} onDragOver={e=>{e.preventDefault();if(!busy)setHover(true)}} onDragLeave={()=>setHover(false)} onDrop={e=>{e.preventDefault();setHover(false);choose(e.dataTransfer.files)}}><svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5" aria-hidden="true"><path d="M12 16V4m-5 5 5-5 5 5M4 16v4h16v-4"/></svg><strong>Drop screenshots here</strong><small>PNG · JPG · WebP · 10 MiB each · {remaining} slots left</small><button type="button" disabled={busy||remaining<=entries.length} onClick={()=>input.current?.click()}>Browse images</button><input ref={input} hidden type="file" multiple accept="image/png,image/jpeg,image/webp" onChange={e=>{if(e.target.files)choose(e.target.files);e.target.value=''}}/></div>{entries.length>0&&<><div className="shot-queue">{entries.map(e=><div key={e.id} className="shot-queue-item"><img src={e.url} alt=""/><strong>{e.file.name}</strong><progress value={e.progress} max={100}/>{e.error&&<small role="alert">{e.error}</small>}<button type="button" disabled={busy} onClick={()=>remove(e.id)}>Remove</button></div>)}</div><div className="studio-actions"><button type="button" className="studio-primary" disabled={busy||entries.length>remaining} onClick={()=>void publish()}>{busy?'Uploading & publishing…':'Upload & add '+entries.length+' image(s)'}</button></div><small>Images become public when uploaded and published. Project changes remain a draft until you publish the project.</small></>}{message&&<p role="status">{message}</p>}</div>
}
