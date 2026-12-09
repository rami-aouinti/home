import {lazy,Suspense} from 'react';
import {createRoot,hydrateRoot} from 'react-dom/client';
import {App} from './App';
import {googleCallback} from './apps/workspace/google-callback';
import './style.css';
import './premium.css';
import './portfolio-pro.css';
const Workspace=lazy(()=>import('./apps/workspace/Workspace').then(m=>({default:m.Workspace})));
const Admin=lazy(()=>import('./admin/Admin').then(m=>({default:m.Admin})));
const root=document.getElementById('root')!;
const path=location.pathname;
const lang=path==='/en'||path==='/en/'?1:0;
if(path==='/workspace/google-calendar/callback'){
 googleCallback();
}else if(path==='/workspace'||path==='/workspace/'){
 createRoot(root).render(<Suspense fallback={<div className="studio-loading" role="status">RA. Workspace · Loading…</div>}><Workspace/></Suspense>);
}else if(path==='/admin'||path==='/admin/'){
 createRoot(root).render(<Suspense fallback={<div className="studio-loading" role="status">RA. Studio · Loading…</div>}><Admin/></Suspense>);
}else if(root.hasChildNodes()){
 hydrateRoot(root,<App lang={lang}/>);
}else{
 createRoot(root).render(<App lang={lang}/>);
}
