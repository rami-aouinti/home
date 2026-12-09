import {request} from './api';
export type BrowserSession={accessToken:string;expiresIn:number};
const headers={'X-RA-Session':'1'};
export const restoreSession=()=>request<BrowserSession>('/admin/session',undefined,{method:'POST',headers});
export const loginSession=(email:string,password:string,remember:boolean)=>request<BrowserSession>('/admin/login',undefined,{method:'POST',headers,body:JSON.stringify({email,password,remember})});
