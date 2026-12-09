// Callback runs before the public application or analytics are rendered.
export function googleCallback(){
 const params=new URLSearchParams(location.search);
 const code=params.get('code'),state=params.get('state'),error=params.get('error');
 history.replaceState(null,'',location.pathname);
 document.title='Google Calendar connection';
 const root=document.getElementById('root');
 const message=document.createElement('p');message.textContent='Return to your Workspace to finish connecting Google Calendar.';
 if(root)root.replaceChildren(message);
 if(window.opener&&state&&/^[A-Za-z0-9_-]{43}$/.test(state)){
  window.opener.postMessage({type:'ra-google-calendar-callback',state,code:code&&code.length<=4096?code:null,error:error?'authorization_denied':null},location.origin);
 }else{message.textContent='No active Workspace connection. Close this window and start again.'}
}
