import type {Project} from '../publicContent';
import type {Translate} from './Branding';
const clean=(value:string)=>value.replace(/[\r\n]+/g,' ').replace(/[\\`*_{}\[\]<>#!|]/g,'\\$&');
export function projectMarkdown(p:Project,t:Translate){
 const lines=['# '+clean(p.name),'',p.summary,'','## '+t('Technologien','Technologies'),'',...p.tags.map(x=>'- '+clean(x))];
 if(p.features?.length)lines.push('','## '+t('Funktionen','Key features'),'',...p.features.map(x=>'- '+clean(x)));
 for(const [key,label] of [['challenge',t('Herausforderung','Challenge')],['approach',t('Lösungsansatz','Approach')],['outcome',t('Ergebnis','Outcome')]] as const)if(p.caseStudy[key])lines.push('','## '+label,'',p.caseStudy[key]);
 if(p.architecture.length){lines.push('','## '+t('Architektur','Architecture'));for(const n of p.architecture)lines.push('','### '+clean(n.name),'',clean(n.stack),'',n.description)}
 if(p.connections?.length){lines.push('','## '+t('Verbindungen','Connections'),'');const name=(id:string)=>p.architecture.find(n=>n.id===id)?.name??id;for(const e of p.connections)lines.push('- '+clean(name(e.from))+' → '+clean(name(e.to))+' ('+clean(e.kind??'other')+'): '+clean(e.label))}
 if(p.repositoryUrl)lines.push('','Repository: '+p.repositoryUrl);
 if(p.demoUrl)lines.push('','Demo: '+p.demoUrl);
 return lines.join('\n')+'\n';
}
export function downloadProjectMarkdown(p:Project,t:Translate){const url=URL.createObjectURL(new Blob([projectMarkdown(p,t)],{type:'text/markdown;charset=utf-8'}));const a=document.createElement('a');a.href=url;a.download=p.id.replace(/[^A-Za-z0-9_-]/g,'-')+'.md';a.click();setTimeout(()=>URL.revokeObjectURL(url),1000)}
