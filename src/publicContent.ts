import {useEffect,useState} from 'react';
import {request} from './api';
import type {PublicProfile} from './profile';
export type CareerItem={id:string;organization:string;title:string;period:string;description:string[];logoUrl:string;visible:boolean};
export type Technology={categories:{id:string;name:string;technologies:{id:string;name:string;logoUrl:string;level:string|null;years:number|null}[]}[]};
export type Project={id:string;name:string;summary:string;repositoryUrl:string;demoUrl:string;tags:string[];screenshots:{url:string;alt:string}[];caseStudy:{challenge:string;approach:string;outcome:string};architecture:{id?:string;name:string;stack:string;description:string;x?:number;y?:number}[];features?:string[];connections?:{from:string;to:string;label:string;kind?:'rest'|'grpc'|'event'|'database'|'other'}[];seo?:{title:string;description:string}};
type Content={projectFailed?:boolean;profile:PublicProfile&{summary:string};career:{experience:CareerItem[];education:CareerItem[];certifications:CareerItem[]};technology:Technology;project:{items:Project[]};labels:Record<string,string>};
const pendingProjects=new Map<string,Promise<{project:Content['project']}>>();
export function loadPublicProjects(locale:string){
 const pending=pendingProjects.get(locale);if(pending)return pending;
 const next=request<{project:Content['project']}>('/project/'+locale).finally(()=>{pendingProjects.delete(locale)});
 pendingProjects.set(locale,next);return next;
}
export function usePublicContent(locale:string,detail=false){
 const [state,setState]=useState<{locale:string;data:Partial<Content>}|null>(null);
 useEffect(()=>{
  let live=true;
  const merge=(data:Partial<Content>)=>{if(live)setState(prev=>({locale,data:{...(prev?.locale===locale?prev.data:{}),...data}}))};
  const ignore=()=>{};
  if(!detail){
   void loadPublicProjects(locale).then(p=>merge({project:p.project,projectFailed:false})).catch(()=>merge({projectFailed:true}));
   void request<Content['profile']>('/profile/'+locale).then(profile=>merge({profile})).catch(ignore);
   void request<{career:Content['career']}>('/career/'+locale).then(c=>merge({career:c.career})).catch(ignore);
  }
  void request<{technology:Technology}>('/technology/'+locale).then(t=>merge({technology:t.technology})).catch(ignore);
  void request<{translation:{labels:{key:string;value:string}[]}}>('/translation/'+locale).then(l=>merge({labels:Object.fromEntries(l.translation.labels.map(x=>[x.key,x.value]))})).catch(ignore);
  return()=>{live=false};
 },[locale,detail]);
 return state?.locale===locale?state.data:null;
}
