import type {ReactNode} from 'react';

type MetricTone='accent'|'info'|'success'|'warning';
type MetricIcon='chart'|'briefcase'|'calendar'|'mail'|'bell'|'check'|'alert';
const paths:Record<MetricIcon,string>={
 chart:'M4 19V5 M4 19h16 M8 15v-4 M12 15V7 M16 15v-6',
 briefcase:'M3 7h18v13H3z M8 7V4h8v3 M3 12h18 M10 12v2h4v-2',
 calendar:'M3 5h18v16H3z M7 3v4 M17 3v4 M3 10h18 M8 14h2 M14 14h2',
 mail:'M3 5h18v14H3z M3 6l9 7 9-7',
 bell:'M5 17h14l-2-3V9a5 5 0 0 0-10 0v5z M10 20h4',
 check:'M5 12l4 4L19 6',
 alert:'M12 3L2 20h20z M12 9v5 M12 17v.5'
};
export function MetricCard({label,value,detail,icon,tone='accent'}:{label:string;value:ReactNode;detail?:ReactNode;icon:MetricIcon;tone?:MetricTone}){
 return <article className="bw-metric" data-tone={tone}><div className="bw-metric-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.7" strokeLinecap="round" strokeLinejoin="round"><path d={paths[icon]}/></svg></div><div className="bw-metric-content"><small>{label}</small><strong>{value}</strong>{detail!=null&&<span className="bw-metric-detail">{detail}</span>}</div></article>
}
