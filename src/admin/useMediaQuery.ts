import {useEffect,useRef} from 'react';
import {request} from '../api';
import type {Asset} from './mediaTypes';
type Query={token:string;page:number;folder:string|null;trash:boolean;scope:'folder'|'all'|'favorites'|'duplicates'|'recent'|'label';search:string;sort:string;filter:string;labelId:string};
type Handlers={onItems:(items:Asset[])=>void;onLoading:(loading:boolean)=>void;onError:(error:unknown)=>void};
export function useMediaQuery(query:Query,handlers:Handlers){
 const sequence=useRef(0),controller=useRef<AbortController|null>(null),latest=useRef(handlers);
 latest.current=handlers;
 const {token,page,folder,trash,scope,search,sort,filter,labelId}=query;
 async function load(){
  const seq=++sequence.current;controller.current?.abort();
  const abort=new AbortController();controller.current=abort;
  latest.current.onLoading(true);
  try{
   const params=new URLSearchParams({page:String(page),q:search,sort,filter});
   if(scope==='folder')params.set('folder',folder??'root');
   if(trash)params.set('view','trash');else if(scope==='favorites')params.set('favorites','1');else if(scope==='duplicates')params.set('duplicates','1');else if(scope==='recent')params.set('recentOnly','1');else if(scope==='label')params.set('label',labelId);
   const result=await request<{items:Asset[]}>('/admin/media?'+params,token,{signal:AbortSignal.any([abort.signal,AbortSignal.timeout(60000)])});
   if(seq===sequence.current&&!abort.signal.aborted)latest.current.onItems(result.items);
  }catch(error){if(seq===sequence.current&&!abort.signal.aborted)latest.current.onError(error)}
  finally{if(seq===sequence.current){controller.current=null;latest.current.onLoading(false)}}
 }
 useEffect(()=>{void load();return()=>{sequence.current++;controller.current?.abort();controller.current=null}},[token,page,folder,trash,scope,search,sort,filter,labelId]);
 return load;
}
