import {useEffect,useState} from 'react';
import {request} from './api';
import type {PublicProfile} from './profile';
export type CareerItem={id:string;organization:string;title:string;period:string;description:string[];logoUrl:string;visible:boolean};
export type Technology={categories:{id:string;name:string;technologies:{id:string;name:string;logoUrl:string;level:string|null;years:number|null}[]}[]};
export type Project={id:string;name:string;summary:string;repositoryUrl:string;demoUrl:string;tags:string[];screenshots:{url:string;alt:string}[];caseStudy:{challenge:string;approach:string;outcome:string};architecture:{id?:string;name:string;stack:string;description:string;x?:number;y?:number}[];features?:string[];connections?:{from:string;to:string;label:string;kind?:'rest'|'grpc'|'event'|'database'|'other'}[];seo?:{title:string;description:string}};
type Content={profile:PublicProfile&{summary:string};career:{experience:CareerItem[];education:CareerItem[];certifications:CareerItem[]};technology:Technology;project:{items:Project[]};labels:Record<string,string>};
export function usePublicContent(locale:string){
 const [state,setState]=useState<{locale:string;data:Content}|null>(null);
 useEffect(()=>{let live=true;Promise.all([request<Content['profile']>('/profile/'+locale),request<{career:Content['career']}>('/career/'+locale),request<{technology:Technology}>('/technology/'+locale),request<{project:Content['project']}>('/project/'+locale),request<{translation:{labels:{key:string;value:string}[]}}>('/translation/'+locale)]).then(([profile,c,t,p,l])=>{if(live)setState({locale,data:{profile,career:c.career,technology:t.technology,project:p.project,labels:Object.fromEntries(l.translation.labels.map(x=>[x.key,x.value]))}})}).catch(()=>{if(live)setState(null)});return()=>{live=false}},[locale]);
 return state?.locale===locale?state.data:null;
}
