// Only in-flight requests are shared; private thumbnails are never retained in a global cache.
type Task={controller:AbortController;promise:Promise<Blob>;resolve:(blob:Blob)=>void;reject:(error:unknown)=>void;users:number;started:boolean;url:string;token:string;key:string};
const pending=new Map<string,Task>();
const queue:Task[]=[];
const MAX_CONCURRENT=4;
let running=0;
function abortError(){return new DOMException('Thumbnail request cancelled','AbortError')}
function pump(){
 while(running<MAX_CONCURRENT&&queue.length){
  const task=queue.shift()!;
  if(task.controller.signal.aborted)continue;
  task.started=true;running++;
  void (async()=>{
   try{
    const response=await fetch(task.url,{headers:{Authorization:'Bearer '+task.token},cache:'no-store',redirect:'error',signal:task.controller.signal});
    if(!response.ok||response.headers.get('content-type')?.split(';')[0]!=='image/webp')throw Error('Thumbnail unavailable');
    const blob=await response.blob();
    if(blob.size>2*1024*1024)throw Error('Thumbnail too large');
    task.resolve(blob);
   }catch(error){task.reject(error)}
   finally{running--;if(pending.get(task.key)===task)pending.delete(task.key);pump()}
  })();
 }
}
export function acquireThumbnail(url:string,token:string):{promise:Promise<Blob>;release:()=>void}{
 if(!/^\/api\/v1\/admin\/media\/[a-f0-9]{32}\/thumbnail$/.test(url))return {promise:Promise.reject(Error('Invalid thumbnail URL')),release:()=>{}};
 const key=JSON.stringify([token,url]);
 let task=pending.get(key);
 if(!task){
  let resolve!:(blob:Blob)=>void,reject!:(error:unknown)=>void;
  const promise=new Promise<Blob>((yes,no)=>{resolve=yes;reject=no});
  task={controller:new AbortController(),promise,resolve,reject,users:0,started:false,url,token,key};
  pending.set(key,task);queue.push(task);
 }
 const current=task;current.users++;pump();
 let released=false;
 return {promise:current.promise,release:()=>{
  if(released)return;released=true;current.users--;
  if(current.users===0&&pending.get(key)===current){
   pending.delete(key);current.controller.abort();
   if(!current.started){const index=queue.indexOf(current);if(index>=0)queue.splice(index,1);current.reject(abortError());pump()}
  }
 }};
}
