import {emptyContact} from '../profile';
import type {ContactSettings} from '../profile';
import type {Translate} from './Branding';
export function ContactLinks({t,compact=false,settings=emptyContact}:{t:Translate;compact?:boolean;settings?:ContactSettings}){
 const links=[{show:settings.showEmail&&!!settings.email,href:'mailto:'+settings.email,label:t('E-Mail','Email'),value:settings.email},{show:settings.showPhone&&!!settings.phone,href:'tel:'+settings.phone,label:t('Telefon','Phone'),value:settings.phone},{show:!!settings.linkedinUrl,href:settings.linkedinUrl,label:'LinkedIn',value:t('Profil ansehen','View profile')},{show:!!settings.websiteUrl,href:settings.websiteUrl,label:'Website',value:t('Website besuchen','Visit website')}].filter(x=>x.show);
 return links.length?<div className={'contact-links'+(compact?' compact':'')}>{links.map(x=><a key={x.label} href={x.href}><span className="contact-icon" aria-hidden="true">{x.href.startsWith('mailto:')?'✉':x.href.startsWith('tel:')?'☎':x.label==='LinkedIn'?'in':'↗'}</span><span><small>{x.label}</small><strong>{x.value}</strong></span></a>)}</div>:null;
}
export function WorkPreferences({t,settings=emptyContact}:{t:Translate;settings?:ContactSettings}){
 const status={unspecified:'',available:t('Verfügbar','Available'),open:t('Offen für Angebote','Open to opportunities'),unavailable:t('Derzeit nicht verfügbar','Currently unavailable')}[settings.availability];
 const modes:Record<string,string>={remote:'Remote',hybrid:'Hybrid',onsite:t('Vor Ort','On-site')};
 return status||settings.workModes.length?<div className="hero-stack work-preferences">{status&&<span className="availability-label">{status}</span>}{settings.workModes.map(x=><span key={x}>{modes[x]??x}</span>)}</div>:null;
}
