export const kinds=['rest','grpc','event','database','other'];
export function validateGraph(graph){
 const errors=[],warnings=[];
 if(!graph||!Array.isArray(graph.architecture)||!Array.isArray(graph.connections))return {errors:['Expected architecture and connections arrays'],warnings};
 const nodes=graph.architecture,edges=graph.connections,ids=new Set(),pairs=new Set(),connected=new Set();
 if(nodes.length>40||edges.length>120)errors.push('Maximum 40 components and 120 connections');
 for(const n of nodes){
  if(!n||typeof n.id!=='string'||!/^[a-zA-Z0-9_-]{1,64}$/.test(n.id)||ids.has(n.id)){errors.push('Invalid or duplicate component ID');continue}
  ids.add(n.id);
  for(const [key,max,required] of [['name',100,true],['stack',200,false],['description',2000,false]])if(typeof n[key]!=='string'||new TextEncoder().encode(n[key].trim()).length>max||(required&&!n[key].trim()))errors.push(n.id+': invalid '+key);
  if(n.x!==undefined||n.y!==undefined)if(![n.x,n.y].every(x=>typeof x==='number'&&Number.isFinite(x)&&x>=0&&x<=10000))errors.push(n.id+': invalid position');
 }
 for(const e of edges){
  if(!e||!ids.has(e.from)||!ids.has(e.to)||e.from===e.to){errors.push('Invalid connection endpoints');continue}
  const pair=e.from+'|'+e.to;if(pairs.has(pair))errors.push('Duplicate connection '+pair);pairs.add(pair);
  if(!kinds.includes(e.kind??'other')||typeof e.label!=='string'||new TextEncoder().encode(e.label.trim()).length>150)errors.push('Invalid connection metadata');
  connected.add(e.from);connected.add(e.to);
 }
 for(const n of nodes)if(n&&typeof n.id==='string'&&!connected.has(n.id))warnings.push((n.name||n.id)+' is isolated');
 return {errors:[...new Set(errors)],warnings};
}
export function autoLayout(nodes,edges){
 const index=new Map(nodes.map((n,i)=>[n.id,i])),depth=nodes.map(()=>0),indegree=nodes.map(()=>0),out=nodes.map(()=>[]);
 for(const e of edges){const a=index.get(e.from),b=index.get(e.to);if(a!==undefined&&b!==undefined&&a!==b){out[a].push(b);indegree[b]++}}
 const queue=indegree.flatMap((d,i)=>d===0?[i]:[]),seen=new Set();
 for(let k=0;k<queue.length;k++){const a=queue[k];seen.add(a);for(const b of out[a]){depth[b]=Math.max(depth[b],depth[a]+1);if(--indegree[b]===0)queue.push(b)}}
 const rows=new Map();return nodes.map((n,i)=>{const level=seen.has(i)?depth[i]:0;const row=rows.get(level)??0;rows.set(level,row+1);return {...n,x:24+level*240,y:24+row*110}});
}
const templates={
 microservices:[['gateway','API Gateway','Kong'],['service-a','Service A','Symfony'],['service-b','Service B','Symfony'],['broker','Event Bus','RabbitMQ'],['db','Database','MySQL']],
 cqrs:[['api','API','Symfony'],['command','Command Handler','Messenger'],['query','Query Handler','Symfony'],['write','Write Model','MySQL'],['read','Read Model','Redis']],
 event:[['producer','Producer','Symfony'],['broker','Event Broker','RabbitMQ'],['consumer','Consumer','Messenger'],['store','Persistence','MySQL']],
 hexagonal:[['adapter','Inbound Adapter','HTTP'],['application','Application','Use cases'],['domain','Domain','PHP'],['port','Outbound Port','Interface'],['infra','Infrastructure','Doctrine']],
 monolith:[['ui','Web UI','React'],['app','Application','Symfony'],['db','Database','MySQL']]
};
const links={microservices:[[0,1,'rest'],[0,2,'rest'],[1,3,'event'],[1,4,'database']],cqrs:[[0,1,'other'],[0,2,'other'],[1,3,'database'],[2,4,'database']],event:[[0,1,'event'],[1,2,'event'],[2,3,'database']],hexagonal:[[0,1,'other'],[1,2,'other'],[1,3,'other'],[4,3,'other']],monolith:[[0,1,'rest'],[1,2,'database']]};
export const templateNames=Object.keys(templates);
export function createTemplate(name){if(!Object.hasOwn(templates,name))throw Error('Unknown template');const architecture=templates[name].map(([id,name,stack])=>({id,name,stack,description:'Illustrative template component — customize before publishing.'}));const connections=links[name].map(([a,b,kind])=>({from:architecture[a].id,to:architecture[b].id,kind,label:''}));return {architecture:autoLayout(architecture,connections),connections}}
