import {ContactLinks} from './ContactLinks';
import {contact} from '../contact';
import {ContactForm} from './ContactForm';
import {request} from '../api';
import {useState,useEffect} from 'react';
import {jobs,skills} from '../resume';
import {profile} from '../profile';
import type {Translate} from './Branding';
export function RecruiterTools({t,lang}:{t:Translate,lang:number}){
 const [status,setStatus]=useState('');
 const [contactEnabled,setContactEnabled]=useState(false);
 useEffect(()=>{let active=true;request<{enabled:boolean}>('/contact/status').then(x=>{if(active)setContactEnabled(x.enabled===true)}).catch(()=>{});return()=>{active=false}},[]);
 const url=new URL('/',window.location.origin);url.searchParams.set('lang',lang?'en':'de');
 async function copy(){try{await navigator.clipboard.writeText(url.href);setStatus(t('Link kopiert','Link copied'))}catch{setStatus(t('Bitte den Link manuell kopieren.','Please copy the link manually.'))}}
 return <section id="contact" className="card recruiter-tools"><div className="eyebrow">{t('Für Recruiter','For recruiters')}</div><h2>{t('Kontakt & Lebenslauf','Contact & resume')}</h2><p>{t('Mein Profil direkt teilen oder den Lebenslauf in der gewünschten Sprache öffnen.','Share my profile or open the resume in your preferred language.')}</p><ContactLinks t={t}/><div className="actions"><a className="action primary" href={profile.resumeUrl} download>{t("Original-CV (PDF)","Original CV (PDF)")} ↓</a><a className="action" href="/cv-de.html" target="_blank" rel="noopener">{t("Druckversion DE","Printable DE")}</a><a className="action" href="/cv-en.html" target="_blank" rel="noopener">{t("Druckversion EN","Printable EN")}</a><a className="action" href="https://github.com/rami-aouinti">GitHub ↗</a></div><div className="share-line"><input aria-label={t('Profil-Link','Profile link')} readOnly value={url.href} onFocus={e=>e.target.select()}/><button onClick={copy}>{t('Link kopieren','Copy link')}</button></div><small role="status">{status}</small>{contactEnabled&&<ContactForm t={t} lang={lang}/>}</section>
}
export function PrintResume({lang}:{lang:number}){const t=(de:string,en:string)=>lang?en:de;return <article className="print-resume"><h1>Rami Aouinti</h1><p>{contact.email} · {contact.phoneDisplay}</p><h2>PHP Backend Developer · {t('Köln, Deutschland','Cologne, Germany')}</h2><p>{t('Backend-Entwicklung, skalierbare APIs, Microservices und ERP/PIM-Integration.','Backend development, scalable APIs, microservices and ERP/PIM integration.')}</p><h2>{t('Berufserfahrung','Experience')}</h2>{jobs.map(j=><section key={j.company}><h3>{j.company}</h3><p>{j.role[lang]} · {j.date}</p><ul>{j.items.map(i=><li key={i[0]}>{i[lang]}</li>)}</ul></section>)}<h2>{t('Technische Kenntnisse','Technical skills')}</h2>{skills.map(s=><p key={s[0]}><strong>{s[lang]}:</strong> {s[2]}</p>)}<h2>{t('Ausbildung','Education')}</h2><p>Master · {t('Telekommunikations- und Informationstechnik','Telecommunications and Information Technology')} · Berlin · 2016–2018</p><p>{t('Ingenieur – Computernetzwerke und Telekommunikation','Engineering degree – Computer Networks and Telecommunications')} · Tunis · 2009–2014</p><h2>{t('Sprachen','Languages')}</h2><p>{t('Deutsch und Englisch fließend; Französisch Muttersprache.','German and English fluent; French native.')}</p><p>https://github.com/rami-aouinti</p></article>}
