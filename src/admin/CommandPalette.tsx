import {useEffect,useRef,useState} from 'react';
import {StudioIcon} from './StudioIcon';
type Command={id:string;title:string;description:string;run:()=>void};
export function CommandPalette({open,onClose,commands}:{open:boolean;onClose:()=>void;commands:Command[]}){
 const dialog=useRef<HTMLDialogElement>(null),input=useRef<HTMLInputElement>(null);
 const [query,setQuery]=useState(''),[active,setActive]=useState(0);
 const matches=commands.filter(c=>(c.title+' '+c.description).toLowerCase().includes(query.toLowerCase()));
 useEffect(()=>{const d=dialog.current;if(!d)return;if(open){setQuery('');setActive(0);if(!d.open)d.showModal();input.current?.focus()}else if(d.open)d.close()},[open]);
 function run(c:Command){onClose();c.run()}
 return <dialog ref={dialog} className="studio-command" onCancel={e=>{e.preventDefault();onClose()}} onClose={onClose}><div className="studio-command-search"><input ref={input} aria-label="Search commands" placeholder="Search modules or actions…" value={query} onChange={e=>{setQuery(e.target.value);setActive(0)}} onKeyDown={e=>{if(e.key==='ArrowDown'){e.preventDefault();setActive(i=>Math.min(Math.max(0,matches.length-1),i+1))}else if(e.key==='ArrowUp'){e.preventDefault();setActive(i=>Math.max(0,i-1))}else if(e.key==='Enter'&&matches[active]){e.preventDefault();run(matches[active])}}}/><button type="button" onClick={onClose}>Esc</button></div><div className="studio-command-results">{matches.map((c,i)=><button type="button" key={c.id} className={i===active?'active':''} onMouseEnter={()=>setActive(i)} onClick={()=>run(c)}><StudioIcon name={c.id}/><span><strong>{c.title}</strong><small>{c.description}</small></span><span aria-hidden="true">↵</span></button>)}{!matches.length&&<p>No matching commands.</p>}</div><footer>↑ ↓ Navigate · Enter Open · Esc Close</footer></dialog>
}
