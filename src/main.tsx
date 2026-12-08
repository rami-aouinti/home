import {useState,useEffect,lazy,Suspense} from 'react';
import {createRoot} from 'react-dom/client';
const Admin=lazy(()=>import('./admin/Admin').then(m=>({default:m.Admin})));
import {usePublicContent} from './publicContent';
import {CareerItems,DynamicSkills,DynamicProjects} from './components/DynamicContent';
import {jobs} from './resume';
import './style.css';
import './premium.css';
import './portfolio-pro.css';
import {PublicNav} from './components/PublicNav';
import {Hero,Highlights,SectionTitle} from './components/Branding';
import {Showcase,SkillStudio,RecruiterSummary} from './components/Showcase';
import {RecruiterTools,PrintResume} from './components/Recruiter';
function App(){
 const [recruiter,setRecruiter]=useState(false);
 const [lang,setLang]=useState(()=>{const l=new URLSearchParams(location.search).get('lang');return l==='en'?1:l==='de'?0:localStorage.getItem('lang')==='en'?1:0});
 const [dark,setDark]=useState(localStorage.getItem('theme')==='dark'||(!localStorage.getItem('theme')&&matchMedia('(prefers-color-scheme: dark)').matches));
 const content=usePublicContent(lang?'en':'de');
 const t=(de:string,en:string)=>lang?en:de;
 const label=(key:string,de:string,en:string)=>content?.labels[key]??t(de,en);
 useEffect(()=>{document.documentElement.lang=lang?'en':'de';localStorage.setItem('lang',lang?'en':'de');const url=new URL(location.href);if(url.searchParams.has('lang')){url.searchParams.delete('lang');history.replaceState(history.state,'',url);}document.title=lang?'Rami Aouinti | Software Developer':'Rami Aouinti | Software Entwickler'},[lang]);
 useEffect(()=>{document.documentElement.classList.toggle('dark',dark);localStorage.setItem('theme',dark?'dark':'light')},[dark]);
 return <><a className="skip" href="#main">{t('Zum Inhalt','Skip to content')}</a><PublicNav t={t} lang={lang} setLang={setLang} dark={dark} setDark={setDark} label={label}/><main id="main" className="portfolio-pro"><Hero t={t} profile={content?.profile}/><Highlights t={t}/><div className="mode-bar"><div><span className="eyebrow">{t("PROFESSIONELLES PROFIL","PROFESSIONAL PROFILE")}</span><h2>{t("Erfahrung trifft Technologie.","Experience meets technology.")}</h2></div><button aria-pressed={recruiter} onClick={()=>setRecruiter(!recruiter)}>{recruiter?t("Vollständiges Profil","Full profile"):t("Recruiter-Übersicht","Recruiter overview")}</button></div>{recruiter&&<RecruiterSummary t={t} lang={lang}/>}<div className={"layout"+(recruiter?" recruiter-mode":"")}><div><section id="experience" className="card"><SectionTitle number="01">{label("section.experience","Berufserfahrung","Professional experience")}</SectionTitle>{content?<CareerItems items={content.career.experience}/>:jobs.map(j=><article className="job" key={j.company}><div className="muted">{j.date}</div><div className="company-heading"><span className="company-mark" aria-hidden="true">{j.company.split(' ').slice(0,2).map(x=>x[0]).join('')}</span><h3>{j.company}</h3></div><div>{j.role[lang]}</div><ul>{j.items.map(i=><li key={i[0]}>{i[lang]}</li>)}</ul></article>)}</section><section id="projects" className="card"><SectionTitle number="02">{t('Projekte','Projects')}</SectionTitle>{content?<DynamicProjects items={content.project.items} t={t}/>:<Showcase t={t}/>}</section></div><aside><section id="skills" className="card"><SectionTitle number="03">{label("section.skills","Technische Kenntnisse","Technical skills")}</SectionTitle>{content?<DynamicSkills data={content.technology} t={t}/>:<SkillStudio t={t} lang={lang}/>}</section><section className="card"><SectionTitle number="04">{label("section.education","Ausbildung","Education")}</SectionTitle>{content?<CareerItems items={[...content.career.education,...content.career.certifications]}/>:<><h3>Master</h3><p>{t('Telekommunikations- und Informationstechnik','Telecommunications and Information Technology')}<br/>Beuth Hochschule für Technik · Berlin<br/>2016–2018</p><h3>{t('Ingenieur','Engineering degree')}</h3><p>{t('Computernetzwerke und Telekommunikation','Computer Networks and Telecommunications')}<br/>Tunis · 2009–2014</p></>}</section><section className="card"><SectionTitle number="05">{label("section.languages","Sprachen","Languages")}</SectionTitle><p>{t('Deutsch – fließend','German – fluent')}<br/>{t('Englisch – fließend','English – fluent')}<br/>{t('Französisch – Muttersprache','French – native')}</p></section></aside></div><RecruiterTools t={t} lang={lang} profile={content?.profile}/><footer className="portfolio-footer"><span>© Rami Aouinti · {t("Köln, Deutschland","Cologne, Germany")}</span><a href="#about">{t("Nach oben","Back to top")} ↑</a></footer></main><PrintResume lang={lang} profile={content?.profile}/></>
}
createRoot(document.getElementById('root')!).render((location.pathname==='/admin'||location.pathname==='/admin/')?<Suspense fallback={<div className="studio-loading" role="status">RA. Studio · Loading…</div>}><Admin/></Suspense>:<App/>);
