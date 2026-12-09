import {useEffect,useRef,useState} from 'react';
import {ApiError} from '../../api';
type Props={documentId:string;token:string;enabled:boolean;busy:boolean;maxBytes:number;onBusy:(busy:boolean)=>void;onUploaded:()=>void;fail:(e:unknown)=>void};
export function VaultTransferPanel({documentId,token,enabled,busy,maxBytes,onBusy,onUploaded,fail}:Props){
 const input=useRef<HTMLInputElement>(null),xhr=useRef<XMLHttpRequest|null>(null);
 const [drag,setDrag]=useState(false),[progress,setProgress]=useState<number|null>(null),[error,setError]=useState(''),[notice,setNotice]=useState('');
 useEffect(()=>()=>{const req=xhr.current;xhr.current=null;req?.abort()},[]);
 useEffect(()=>{if(!enabled){xhr.current?.abort();setDrag(false)}},[enabled]);
 function upload(files:FileList|null){
  if(!enabled||busy||xhr.current||!files)return;
  setError('');setNotice('');
  if(files.length!==1){setError('Choose exactly one file.');return}
  const file=files[0];
  if(file.size<1||file.size>Math.min(maxBytes,10485760)||!['application/pdf','image/png','image/jpeg'].includes(file.type)){setError('Choose a PDF, PNG or JPEG up to 10 MiB.');return}
  const req=new XMLHttpRequest();xhr.current=req;onBusy(true);setProgress(0);
  req.open('POST','/api/v1/admin/workspace/documents/'+documentId+'/attachments');
  req.setRequestHeader('Authorization','Bearer '+token);req.timeout=60000;
  req.upload.onprogress=e=>{if(xhr.current===req&&e.lengthComputable)setProgress(Math.min(100,Math.round(e.loaded/e.total*100)))};
  function finish(){if(xhr.current!==req)return false;xhr.current=null;onBusy(false);setProgress(null);return true}
  req.onload=()=>{if(!finish())return;if(req.status===201){setNotice('File received. Antivirus clearance is pending.');onUploaded()}else if(req.status===401||req.status===403)fail(new ApiError(req.status,'Access denied'));else setError('Upload unavailable. Refresh before retrying; the file may already be reserved.')};
  req.onerror=req.ontimeout=()=>{if(finish()){setError('Connection interrupted. Refresh before retrying.');onUploaded()}};
  req.onabort=()=>{if(finish()){setNotice('Transfer cancelled. Refresh to check retained objects.');onUploaded()}};
  const form=new FormData();form.append('file',file,'document');req.send(form);
 }
 return <div className={'vault-transfer-zone '+(drag?'dragging':'')+(!enabled?' locked':'')} onDragOver={e=>{e.preventDefault();if(enabled&&!busy)setDrag(true)}} onDragLeave={()=>setDrag(false)} onDrop={e=>{e.preventDefault();setDrag(false);upload(e.dataTransfer.files)}}>
  <span className="vault-transfer-icon" aria-hidden="true">{enabled?'↑':'◇'}</span><div><strong>{enabled?'Drop a document here':'Secure transfers locked'}</strong><p>PDF, PNG or JPEG · maximum 10 MiB · encrypted private storage</p><small>{enabled?'Files remain quarantined until cleared.':'Upload and download are disabled until security validation is complete.'}</small></div>
  <input ref={input} type="file" accept="application/pdf,image/png,image/jpeg" hidden disabled={!enabled||busy} onChange={e=>{upload(e.target.files);e.target.value=''}}/>
  <button type="button" className="office-primary" disabled={!enabled||busy} onClick={()=>input.current?.click()}>Choose file</button>
  {progress!==null&&<div className="vault-transfer-progress"><progress aria-label="Upload progress" value={progress} max={100}/><small role="status">{progress===100?'Waiting for server confirmation…':progress+'% uploaded'}</small><button type="button" onClick={()=>xhr.current?.abort()}>Cancel</button></div>}
  {error&&<p role="alert" className="vault-transfer-message">{error}</p>}{notice&&<p role="status" className="vault-transfer-message">{notice}</p>}
 </div>
}
