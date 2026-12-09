type E={allDay:boolean;source?:string;startAt:string|null;endAt:string|null};
export function editable(e:E):boolean;
export function gridTarget(day:string,minute:number,zone:string):string|null;
export function changeTime(e:E,day:string,minute:number,zone:string,mode:'move'|'resize'):{startAt:string;endAt:string}|null;
