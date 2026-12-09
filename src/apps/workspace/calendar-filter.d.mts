export function filterEvents<T extends {source?:string;category:string;title:string;description:string;location:string}>(items:T[],source:string,category:string,query:string):T[];
