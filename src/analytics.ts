export const GTM_ID='GTM-PGR89MRT';
export const GA4_ID='G-L39MH583PZ';
export const CONSENT_KEY='home.analytics.consent.v1';
export type Consent='accepted'|'rejected'|'pending';
type EventName='cv_download'|'cv_print'|'github_click'|'project_view'|'share_linkedin'|'share_whatsapp'|'share_native'|'contact_success'|'language_switch'|'recruiter_mode';
type AnalyticsWindow=Window & {dataLayer?:unknown[]};
let enabled=false;
const publicPage=()=>typeof window!=='undefined'&&['/','/en'].includes(location.pathname);
export function readConsent():Consent{try{const v=localStorage.getItem(CONSENT_KEY);return v==='accepted'||v==='rejected'?v:'pending'}catch{return 'pending'}}
function push(value:unknown){const w=window as AnalyticsWindow;(w.dataLayer??=[]).push(value)}
function consentCommand(mode:'default'|'update',analytics:'granted'|'denied'){function gtag(..._args:unknown[]){push(arguments)}gtag('consent',mode,{analytics_storage:analytics,ad_storage:'denied',ad_user_data:'denied',ad_personalization:'denied'})}
export function activateAnalytics(){if(!publicPage()||enabled||readConsent()!=='accepted')return;
 consentCommand('default','denied');consentCommand('update','granted');
 enabled=true;push({'gtm.start':Date.now(),event:'gtm.js'});
 const script=document.createElement('script');script.async=true;script.src='https://www.googletagmanager.com/gtm.js?id='+GTM_ID;script.id='home-gtm';document.head.appendChild(script);
}
export function track(event:EventName){if(!enabled||!publicPage()||readConsent()!=='accepted')return;push({event,portfolio_language:location.pathname==='/en'?'en':'de'})}
export function saveConsent(value:'accepted'|'rejected'){try{localStorage.setItem(CONSENT_KEY,value)}catch{return false}
 if(value==='accepted'){activateAnalytics();return true}
 const wasEnabled=enabled;enabled=false;
 if(wasEnabled)consentCommand('update','denied');
 for(const item of document.cookie.split(';')){const name=item.split('=')[0].trim();if(/^_ga(?:_|$)|^_gid$|^_gat(?:_|$)/.test(name)){for(const domain of ['', '; Domain='+location.hostname,'; Domain=.'+location.hostname])document.cookie=name+'=; Max-Age=0; Path=/'+domain+'; SameSite=Lax'}}
 if(wasEnabled)location.reload();
 return true;
}
