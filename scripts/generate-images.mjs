import sharp from 'sharp';
import {mkdir} from 'node:fs/promises';
const dir=new URL('../public/images/',import.meta.url);
await mkdir(dir,{recursive:true});
for(const width of [320,640,960]){
 await sharp(new URL('../public/photo.jpg',import.meta.url).pathname).rotate().resize(width,Math.round(width*1.25),{fit:'cover',position:'attention'}).webp({quality:82}).toFile(new URL('portrait-'+width+'.webp',dir).pathname);
}
