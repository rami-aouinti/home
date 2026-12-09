export function filterEvents(items,source,category,query){
 const q=query.trim().toLocaleLowerCase();
 return items.filter(e=>(!source||(e.source||'calendar')===source)&&(!category||e.category===category)&&(!q||[e.title,e.description,e.location].some(v=>typeof v==='string'&&v.toLocaleLowerCase().includes(q))));
}
