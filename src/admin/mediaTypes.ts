export type MediaLabel={id:string;kind:'tag'|'collection';name:string};
export type Folder={id:string;parentId:string|null;name:string};
export type Asset={favorite?:boolean;sourceAssetId?:string|null;rootAssetId?:string|null;transformation?:{operation?:string}|null;deletedAt?:string|null;folderId?:string|null;id:string;filename:string;mime:string;sizeBytes:number;width:number|null;height:number|null;published:boolean;altDe:string;altEn:string;publicUrl:string|null;thumbnailUrl:string|null;createdAt:string};
export type Access={token:string;fail:(e:unknown)=>void};
export const formatSize=(n:number)=>n<1024*1024?Math.round(n/1024)+' KB':(n/1024/1024).toFixed(1)+' MB';
export const allowed=['image/jpeg','image/png','image/webp','application/pdf'];
