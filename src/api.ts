export class ApiError extends Error {
 constructor(public status:number,message:string){super(message)}
}
export async function request<T>(path:string,token?:string,init:RequestInit={}):Promise<T>{
 const headers=new Headers(init.headers);
 if(token)headers.set('Authorization','Bearer '+token);
 if(init.body && !(init.body instanceof FormData))headers.set('Content-Type','application/json');
 const response=await fetch('/api/v1'+path,{...init,headers,cache:'no-store',redirect:'error',signal:init.signal??AbortSignal.timeout(60000)});
 if(!response.ok){
  const body=await response.json().catch(()=>({}));
  throw new ApiError(response.status,body.error|| (body.errors?JSON.stringify(body.errors):'HTTP '+response.status));
 }
 return response.json() as Promise<T>;
}
export async function download(path:string,token:string,name:string){
 const response=await fetch('/api/v1'+path,{headers:{Authorization:'Bearer '+token},cache:'no-store',redirect:'error'});
 if(!response.ok)throw new ApiError(response.status,'Download failed');
 const url=URL.createObjectURL(await response.blob());const a=document.createElement('a');a.href=url;a.download=name;a.click();setTimeout(()=>URL.revokeObjectURL(url),1000);
}
