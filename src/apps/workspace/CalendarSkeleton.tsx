export function CalendarSkeleton({view}:{view:'month'|'week'|'day'|'agenda'}){
 return <div className={'calendar-skeleton calendar-skeleton-'+view} role="status" aria-label="Loading calendar events"><span className="calendar-sr-only">Loading calendar events…</span>{Array.from({length:view==='month'?42:view==='week'?7:view==='day'?1:5},(_,i)=><div key={i} aria-hidden="true"><i/><b/><b/></div>)}</div>
}
