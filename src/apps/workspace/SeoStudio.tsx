import {useEffect,useRef,useState} from 'react';
import {GTM_ID,GA4_ID} from '../../analytics';
import './seo-studio.css';
type Check={label:string;ok:boolean;detail:string};
type Report={checkedAt:string;checks:Check[]};
const origin='https://bro-world.tech';
const pages=[{path:'/',lang:'de',heading:'Berufserfahrung'},{path:'/en',lang:'en',heading:'Professional experience'}];
async function inspect(signal:AbortSignal):Promise<Report>{
 const checks:Check[]=[];
 const add=(label:string,ok:boolean,detail:string)=>checks.push({label,ok,detail});
 async function get(path:string,method='GET'){return fetch(path,{method,signal,cache:'no-store',credentials:'omit',redirect:'error'})}
 for(const p of pages){
  try{
   const response=await get(p.path);const html=await response.text();
   const doc=new DOMParser().parseFromString(html,'text/html');
   const attr=(selector:string,name:string)=>doc.querySelector(selector)?.getAttribute(name);
   add(p.lang+' · HTTP',response.ok,'HTTP '+response.status);
   add(p.lang+' · language',doc.documentElement.lang===p.lang,doc.documentElement.lang);
   add(p.lang+' · canonical',attr('link[rel="canonical"]','href')===origin+p.path,attr('link[rel="canonical"]','href')??'Missing');
   add(p.lang+' · title and description',!!doc.title&&!!attr('meta[name="description"]','content'),doc.title);
   add(p.lang+' · hreflang',pages.every(x=>attr('link[hreflang="'+x.lang+'"]','href')===origin+x.path)&&attr('link[hreflang="x-default"]','href')===origin+'/', 'DE / EN / x-default');
   add(p.lang+' · prerender',!!doc.querySelector('#root h1')&&!!doc.querySelector('#root')?.textContent?.includes(p.heading),'Public content in initial HTML');
   add(p.lang+' · H1',doc.querySelectorAll('h1').length===1,String(doc.querySelectorAll('h1').length));
   add(p.lang+' · structured profile',!!doc.querySelector('script[type="application/ld+json"]')?.textContent?.includes('ProfilePage'),'ProfilePage JSON-LD');
   add(p.lang+' · social image',attr('meta[property="og:image"]','content')===origin+'/social/portfolio-'+p.lang+'.png','Locale-specific PNG');
  }catch(e){if(signal.aborted)throw e;add(p.lang+' · page',false,'Unable to retrieve page')}
 }
 for(const path of ['/admin','/workspace']){
  try{const res=await get(path,'HEAD');add(path+' · private headers',res.ok&&/noindex/i.test(res.headers.get('x-robots-tag')??'')&&/no-store/i.test(res.headers.get('cache-control')??''),'Noindex and no-store')}catch(e){if(signal.aborted)throw e;add(path+' · headers',false,'Unable to retrieve headers')}
 }
 for(const path of ['/robots.txt','/sitemap.xml','/googleadd34599172d494b.html','/social/portfolio-de.png','/social/portfolio-en.png']){
  try{const res=await get(path,path.endsWith('.png')?'HEAD':'GET');let ok=res.ok;
   if(path==='/robots.txt')ok=ok&&(await res.text()).includes(origin+'/sitemap.xml');
   if(path==='/sitemap.xml'){const xml=new DOMParser().parseFromString(await res.text(),'application/xml');const locs=Array.from(xml.getElementsByTagNameNS('*','loc')).map(n=>n.textContent);ok=ok&&pages.every(p=>locs.includes(origin+p.path))&&!xml.querySelector('parsererror')}
   if(path.includes('googleadd'))ok=ok&&(await res.text()).trim()==='google-site-verification: googleadd34599172d494b.html';
   if(path.endsWith('.png'))ok=ok&&(res.headers.get('content-type')??'').includes('image/png');
   add(path,ok,'HTTP '+res.status);
  }catch(e){if(signal.aborted)throw e;add(path,false,'Unable to retrieve resource')}
 }
 return {checkedAt:new Date().toISOString(),checks};
}
const reports=[{name:'Search Console',description:'Search clicks, impressions, CTR and indexing',url:'https://search.google.com/search-console/'},{name:'Google Analytics',description:'Audience, sessions and recruiter events',url:'https://analytics.google.com/'},{name:'PageSpeed Insights',description:'Measured LCP, INP and CLS when available',url:'https://pagespeed.web.dev/analysis?url=https%3A%2F%2Fbro-world.tech%2F'},{name:'Tag Manager',description:'Published tags and consent configuration',url:'https://tagmanager.google.com/'}];
export function SeoStudio(){
 const [report,setReport]=useState<Report|null>(null),[busy,setBusy]=useState(false),[error,setError]=useState(''),[filter,setFilter]=useState(false);
 const controller=useRef<AbortController|null>(null);
 useEffect(()=>()=>controller.current?.abort(),[]);
 async function run(){controller.current?.abort();const next=new AbortController();controller.current=next;setBusy(true);setError('');try{const result=await inspect(next.signal);if(!next.signal.aborted)setReport(result)}catch{if(!next.signal.aborted)setError('Audit could not be completed.')}finally{if(!next.signal.aborted)setBusy(false)}}
 const passed=report?.checks.filter(c=>c.ok).length;
 return <div className="seo-studio"><div className="office-hero"><p className="office-kicker">GROWTH / SEARCH INTELLIGENCE</p><h1>SEO & Analytics Studio</h1><p>Technical visibility and audience integrations for bro-world.tech.</p><button className="office-primary" disabled={busy} onClick={run}>{busy?'Inspecting…':'Run technical audit'}</button></div>
 <div className="office-metrics">{[{label:'Technical checks passed',value:report?passed+'/'+report.checks.length:'—'},{label:'Search impressions',value:'—'},{label:'Active users',value:'—'},{label:'CV downloads',value:'—'}].map(m=><article key={m.label}><small>{m.label}</small><strong>{m.value}</strong></article>)}</div>
 <p className="seo-note">Google metrics are unavailable until a reporting API is connected. Technical checks do not prove Google indexing or measure Core Web Vitals.</p>
 <section className="studio-panel"><div className="office-heading"><h2>Page inspector</h2><label><input type="checkbox" checked={filter} onChange={e=>setFilter(e.target.checked)}/> Issues only</label></div>{error&&<p role="alert">{error}</p>}{report?<><p>Last checked: {new Date(report.checkedAt).toLocaleString()}</p><div className="seo-checks">{report.checks.filter(c=>!filter||!c.ok).map(c=><article key={c.label}><span className={c.ok?'seo-pass':'seo-fail'}>{c.ok?'PASS':'FAIL'}</span><div><strong>{c.label}</strong><small>{c.detail}</small></div></article>)}</div>{filter&&report.checks.every(c=>c.ok)&&<p>No issues detected by this audit.</p>}</>:<p role="status">{busy?'Running audit…':'Run an audit to inspect the live public HTML and response headers.'}</p>}</section>
 <section className="studio-panel"><h2>Google integrations</h2><dl className="seo-config"><dt>GTM container</dt><dd>{GTM_ID}</dd><dt>GA4 measurement</dt><dd>{GA4_ID}</dd><dt>Canonical domain</dt><dd>{origin}</dd><dt>Reporting API</dt><dd>Not connected</dd></dl><div className="seo-links">{reports.map(r=><a key={r.name} href={r.url} target="_blank" rel="noopener noreferrer"><strong>{r.name} ↗</strong><small>{r.description}</small></a>)}</div></section>
 </div>
}
