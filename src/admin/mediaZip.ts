// Bounded, uncompressed ZIP32 export. No server archive or dependency required.
const table=Uint32Array.from({length:256},(_,i)=>{let c=i;for(let j=0;j<8;j++)c=c&1?0xedb88320^(c>>>1):c>>>1;return c>>>0});
function crc32(bytes:Uint8Array){let c=0xffffffff;for(const b of bytes)c=table[(c^b)&255]^(c>>>8);return (c^0xffffffff)>>>0}
type FileRef={id:string;filename:string;sizeBytes:number};
export async function exportMediaZip(files:FileRef[],token:string){
 const max=50*1024*1024;
 if(!files.length||files.length>10||files.reduce((s,f)=>s+f.sizeBytes,0)>max)throw Error('Select up to 10 files and 50 MiB total.');
 const encoder=new TextEncoder(),parts:BlobPart[]=[],central:BlobPart[]=[];let offset=0,centralSize=0,total=0;
 for(const [i,file] of files.entries()){
  if(!/^[a-f0-9]{32}$/.test(file.id))throw Error('Invalid asset ID');
  const response=await fetch('/api/v1/admin/media/'+file.id+'/file',{headers:{Authorization:'Bearer '+token},cache:'no-store',redirect:'error',signal:AbortSignal.timeout(60000)});
  if(!response.ok)throw Error('Unable to download '+file.filename);
  const buffer=await response.arrayBuffer();total+=buffer.byteLength;if(total>max)throw Error('Archive exceeds 50 MiB');
  const name=encoder.encode((i+1)+'-'+file.filename.replace(/[\\/\x00-\x1f\x7f]/g,'_').slice(0,200));
  const size=buffer.byteLength,crc=crc32(new Uint8Array(buffer));
  const local=new ArrayBuffer(30),l=new DataView(local);l.setUint32(0,0x04034b50,true);l.setUint16(4,20,true);l.setUint16(6,0x800,true);l.setUint16(12,33,true);l.setUint32(14,crc,true);l.setUint32(18,size,true);l.setUint32(22,size,true);l.setUint16(26,name.length,true);
  const header=new ArrayBuffer(46),h=new DataView(header);h.setUint32(0,0x02014b50,true);h.setUint16(4,20,true);h.setUint16(6,20,true);h.setUint16(8,0x800,true);h.setUint16(14,33,true);h.setUint32(16,crc,true);h.setUint32(20,size,true);h.setUint32(24,size,true);h.setUint16(28,name.length,true);h.setUint32(42,offset,true);
  parts.push(local,name,buffer);central.push(header,name);offset+=30+name.length+size;centralSize+=46+name.length;
 }
 const end=new ArrayBuffer(22),e=new DataView(end);e.setUint32(0,0x06054b50,true);e.setUint16(8,files.length,true);e.setUint16(10,files.length,true);e.setUint32(12,centralSize,true);e.setUint32(16,offset,true);
 const url=URL.createObjectURL(new Blob([...parts,...central,end],{type:'application/zip'}));const a=document.createElement('a');a.href=url;a.download='media-export.zip';a.click();setTimeout(()=>URL.revokeObjectURL(url),1000);
}
