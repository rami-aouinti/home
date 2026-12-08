import sharp from 'sharp';
import {mkdir} from 'node:fs/promises';
const dir=new URL('../public/social/',import.meta.url);
await mkdir(dir,{recursive:true});
const portrait=await sharp(new URL('../public/photo.jpg',import.meta.url).pathname).resize(310,390,{fit:'cover',position:'attention'}).png().toBuffer();
for(const [locale,role,location] of [['de','PHP &amp; Symfony Backend Entwickler','KÖLN · DEUTSCHLAND'],['en','PHP &amp; Symfony Backend Developer','COLOGNE · GERMANY']]){
 const svg=Buffer.from(`<svg xmlns="http://www.w3.org/2000/svg" width="1200" height="630">
 <defs><linearGradient id="bg"><stop stop-color="#10252c"/><stop offset="1" stop-color="#193b42"/></linearGradient></defs>
 <rect width="1200" height="630" fill="url(#bg)"/><rect x="34" y="34" width="1132" height="562" rx="26" fill="none" stroke="#48766f"/>
 <rect x="72" y="76" width="65" height="65" rx="15" fill="#a2e8d4"/><text x="84" y="118" font-family="sans-serif" font-size="26" font-weight="bold" fill="#10252c">RA.</text>
 <g font-family="sans-serif"><text x="159" y="115" font-size="21" letter-spacing="3" fill="#a2e8d4">BRO WORLD / PORTFOLIO</text>
 <text x="72" y="208" font-size="21" letter-spacing="2" fill="#a2e8d4">${location}</text>
 <text x="72" y="288" font-size="72" font-weight="bold" fill="#ffffff">Rami Aouinti</text>
 <text x="75" y="342" font-size="29" fill="#e2f5ef">${role}</text>
 <text x="75" y="417" font-size="25" fill="#b9d8d1">REST APIs · Microservices · E-Commerce</text>
 <text x="75" y="530" font-size="25" fill="#a2e8d4">bro-world.tech</text></g>
 <rect x="787" y="111" width="326" height="406" rx="6" fill="#a2e8d4"/></svg>`);
 await sharp(svg).composite([{input:portrait,left:795,top:119}]).png().toFile(new URL('portfolio-'+locale+'.png',dir).pathname);
}
