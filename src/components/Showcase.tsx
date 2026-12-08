import {track} from '../analytics';
import {useState} from 'react';
import {skills,jobs} from '../resume';
import type {Translate} from './Branding';
const services=[
['Gateway','API-Routing und zentraler Zugriff','API routing and centralized access','Kong'],
['Catalog','Produkte, Kategorien und Katalogdaten','Products, categories and catalog data','Symfony · MySQL'],
['Inventory','Bestände und Verfügbarkeit','Stock and availability','Symfony · MySQL'],
['Order','Bestellungen und Geschäftsprozesse','Orders and business processes','CQRS · Symfony'],
['Payment','Zahlungsprozesse','Payment workflows','Symfony'],
['Events','Asynchrone Integration und Outbox','Asynchronous integration and outbox','RabbitMQ']
];
export function Showcase({t}:{t:Translate}){
 const [active,setActive]=useState(0);
 const [selected,setSelected]=useState(0);
 const projects=[{name:'Bro World',de:'Persönliche E-Commerce-Plattform mit modularen Services, Shop und Administration.',en:'Personal e-commerce platform with modular services, storefront and administration.',tags:['Symfony 7','React','CQRS','RabbitMQ','Docker'],url:'https://github.com/rami-aouinti/bro-world-cqrs-symfony-7'},{name:'Shopware Bro World',de:'Persönliches Shopware-Projekt für Plugin-Entwicklung, Themes und ERP-Anbindung.',en:'Personal Shopware project for plugin development, themes and ERP integration.',tags:['Shopware 6','PHP','Symfony','ERP'],url:'https://github.com/rami-aouinti/shopware-bro-world'}];
 const p=projects[active];
 return <><div className="project-switch" aria-label={t('Projekt auswählen','Select project')}>{projects.map((x,i)=><button key={x.name} aria-pressed={i===active} onClick={()=>{setActive(i);track('project_view')}}>{x.name}</button>)}</div><article className="project-panel"><div className="eyebrow">{t('Persönliches Projekt','Personal project')} / 0{active+1}</div><h3>{p.name}</h3><p>{t(p.de,p.en)}</p><div className="tags">{p.tags.map(x=><span className="tag" key={x}>{x}</span>)}</div><p><a href={p.url} onClick={()=>track('github_click')}>{t('Quellcode ansehen','View source')} ↗</a></p>{active===0?<div className="explorer"><h4>{t('Architektur entdecken','Explore architecture')}</h4><div className="service-grid">{services.map((s,i)=><button key={s[0]} aria-pressed={selected===i} onClick={()=>setSelected(i)}>{s[0]}</button>)}</div><div className="service-detail" aria-live="polite"><strong>{services[selected][0]}</strong><p>{t(services[selected][1],services[selected][2])}</p><small>{services[selected][3]}</small></div><small>{t('Vereinfachte Darstellung, keine Live-Überwachung.','Simplified illustration, not live monitoring.')}</small></div>:<div className="service-grid">{['Advanced Pricing','ERP Connector','Theme'].map(x=><span className="tag" key={x}>{x}</span>)}</div>}</article></>
}
export function SkillStudio({t,lang}:{t:Translate,lang:number}){
 const [query,setQuery]=useState('');
 const q=query.trim().toLowerCase();
 const filtered=skills.map(s=>({name:s[lang],tags:s[2].split(', ').filter(x=>!q||s[lang].toLowerCase().includes(q)||x.toLowerCase().includes(q))})).filter(s=>s.tags.length);
 return <><div className="skill-search"><label htmlFor="skill-query">{t('Technologie suchen','Find a technology')}</label><input id="skill-query" type="search" value={query} onChange={e=>setQuery(e.target.value)} placeholder="PHP, Docker, Redis…"/><small aria-live="polite">{filtered.reduce((n,s)=>n+s.tags.length,0)} {t('Einträge','entries')}</small></div>{filtered.map(s=><div className="skill-category" key={s.name}><h3>{s.name}</h3><p className="tags">{s.tags.map(x=><span className="tag" key={x}>{x}</span>)}</p></div>)}{!filtered.length&&<p>{t('Keine passenden Technologien.','No matching technologies.')}</p>}</>
}
export function RecruiterSummary({t,lang}:{t:Translate,lang:number}){return <section className="card recruiter-summary"><div className="eyebrow">{t('Profil auf einen Blick','Profile at a glance')}</div><h2>{t('Backend-Entwicklung & Integration','Backend engineering & integration')}</h2><p>{t('PHP, Symfony, REST APIs, Microservices und E-Commerce. Erfahrung mit ERP/PIM, Cloud und automatisierten Tests.','PHP, Symfony, REST APIs, microservices and e-commerce. Experience with ERP/PIM, cloud and automated testing.')}</p><div className="summary-jobs">{jobs.map(j=><div key={j.company}><strong>{j.company}</strong><small>{j.role[lang]}</small><small>{j.date}</small></div>)}</div></section>}
