import {track} from '../analytics';
import '../admin/crm.css';
import {useState} from 'react';
import type {FormEvent} from 'react';
import type {Translate} from './Branding';
import {request} from '../api';
export function ContactForm({t,lang}:{t:Translate;lang:number}){
 const [busy,setBusy]=useState(false),[status,setStatus]=useState('');
 async function submit(e:FormEvent<HTMLFormElement>){e.preventDefault();const form=e.currentTarget;const d=new FormData(form);setBusy(true);setStatus('');try{await request('/contact',undefined,{method:'POST',body:JSON.stringify({name:d.get('name'),email:d.get('email'),company:d.get('company'),message:d.get('message'),website:d.get('website'),locale:lang?'en':'de',privacyAcknowledged:d.get('privacy')==='on'})});form.reset();track('contact_success');setStatus(t('Nachricht erhalten. Vielen Dank!','Message received. Thank you!'))}catch{setStatus(t('Nachricht konnte nicht gesendet werden. Bitte später erneut versuchen.','Unable to send. Please try again later.'))}finally{setBusy(false)}}
 return <form className="contact-form" onSubmit={submit}><h3>{t('Kontakt aufnehmen','Get in touch')}</h3><label>{t('Name','Name')}<input name="name" required maxLength={150} autoComplete="name"/></label><label>Email<input name="email" type="email" required maxLength={254} autoComplete="email"/></label><label>{t('Unternehmen','Company')}<input name="company" maxLength={150} autoComplete="organization"/></label><label>{t('Nachricht','Message')}<textarea name="message" required maxLength={5000} rows={5}/></label><div hidden><label>Website<input name="website" tabIndex={-1} autoComplete="off"/></label></div><p>{t('Ihre Angaben werden zur Bearbeitung Ihrer Nachricht im privaten Administrationsbereich gespeichert. Bitte senden Sie keine sensiblen Daten.','Your details are stored in the private administration workspace to handle your message. Please do not send sensitive information.')}</p><label><input type="checkbox" name="privacy" required/> {t('Ich habe den Hinweis gelesen.','I have read this notice.')}</label><button disabled={busy}>{busy?t('Senden…','Sending…'):t('Nachricht senden','Send message')}</button><p role="status">{status}</p></form>
}
