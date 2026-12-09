export function calendarShortcut(key,modifiers=false,editing=false){
 if(modifiers||editing)return null;
 return ({n:'new',t:'today',m:'month',w:'week',d:'day',a:'agenda',ArrowLeft:'previous',ArrowRight:'next','/':'search'})[key]??null;
}
