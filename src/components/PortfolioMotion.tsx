import {useEffect,useRef} from 'react';
/** Progressive enhancement: content remains visible without JavaScript. */
export function usePortfolioMotion(content:unknown,projectId:string|undefined,recruiter:boolean){
 useEffect(()=>{
  if(projectId!==undefined||typeof IntersectionObserver==='undefined'||matchMedia('(prefers-reduced-motion: reduce)').matches)return;
  const root=document.querySelector('.portfolio-signature');if(!root)return;
  const observer=new IntersectionObserver(entries=>{for(const entry of entries){if(entry.isIntersecting){entry.target.classList.add('signature-enter');observer.unobserve(entry.target)}}},{threshold:0.08,rootMargin:'0px 0px -24px 0px'});
  const targets=Array.from(root.querySelectorAll('.highlights article,.layout .card,.career-timeline .job,#projects .compact-project,.recruiter-tools'));
  for(const el of targets){if(!el.classList.contains('signature-enter'))observer.observe(el)}
  return()=>observer.disconnect();
 },[content,projectId,recruiter]);
}
export function ReadingProgress(){
 const bar=useRef<HTMLDivElement>(null);
 useEffect(()=>{
  let frame=0;const update=()=>{frame=0;const max=document.documentElement.scrollHeight-window.innerHeight;const value=max>0?Math.min(1,Math.max(0,window.scrollY/max)):0;if(bar.current)bar.current.style.transform='scaleX('+value+')'};
  const schedule=()=>{if(!frame)frame=requestAnimationFrame(update)};
  update();window.addEventListener('scroll',schedule,{passive:true});window.addEventListener('resize',schedule);const observer=typeof ResizeObserver==='undefined'?null:new ResizeObserver(schedule);observer?.observe(document.body);
  return()=>{cancelAnimationFrame(frame);observer?.disconnect();window.removeEventListener('scroll',schedule);window.removeEventListener('resize',schedule)};
 },[]);
 return <div className="signature-progress" aria-hidden="true"><div ref={bar}/></div>;
}
