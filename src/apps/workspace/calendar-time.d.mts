export function dayString(d:Date):string;
export function addDays(s:string,n:number):string;
export function localStamp(instant:string|number,zone:string):string;
export function candidates(local:string,zone:string):string[];
export function eventOnDay(e:{allDay:boolean;startDate:string|null;endDate:string|null;startAt:string|null;endAt:string|null},day:string,zone:string):boolean;
export function weekStart(s:string):string;
