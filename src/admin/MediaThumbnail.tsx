import {useEffect,useRef,useState} from 'react';
import type {Asset} from './mediaTypes';
import {acquireThumbnail} from './thumbnailQueue';
export function useObjectUrl(file:Blob|null){const [url,setUrl]=useState('');useEffect(()=>{if(!file){setUrl('');return}const next=URL.createObjectURL(file);setUrl(next);return()=>URL.revokeObjectURL(next)},[file]);return url}
export function Thumbnail({asset,token}:{asset:Asset;token:string}){
 const ref=useRef<HTMLDivElement>(null),[visible,setVisible]=useState(false),[preview,setPreview]=useState<{url:string;token:string;blob:Blob}|null>(null),[failed,setFailed]=useState(false);
 const blob=preview?.url===asset.thumbnailUrl&&preview?.token===token?preview.blob:null;
 const url=useObjectUrl(blob);
 useEffect(()=>{const el=ref.current;if(!el)return;if(!('IntersectionObserver' in window)){setVisible(true);return}const observer=new IntersectionObserver(entries=>setVisible(entries.some(e=>e.isIntersecting)),{rootMargin:'180px'});observer.observe(el);return()=>observer.disconnect()},[]);
 useEffect(()=>{setPreview(null);setFailed(false);if(!visible||!asset.thumbnailUrl)return;let active=true;const source=asset.thumbnailUrl;const handle=acquireThumbnail(source,token);handle.promise.then(b=>{if(active)setPreview({url:source,token,blob:b})}).catch(()=>{if(active)setFailed(true)});return()=>{active=false;handle.release()}},[visible,asset.thumbnailUrl,token]);
 return <div ref={ref} className="media-thumb">{visible&&blob&&url?<img src={url} alt={asset.altEn||asset.filename} loading="lazy" decoding="async"/>:asset.mime==='application/pdf'?<span>PDF</span>:failed?<span>Preview unavailable</span>:asset.thumbnailUrl?<div className="media-thumb-skeleton" aria-label="Loading image preview"/>:<span>IMAGE</span>}</div>
}
