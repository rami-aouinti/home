import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
const read = p => readFileSync(new URL('../'+p, import.meta.url), 'utf8');
test('public homepage metadata and structured profile', () => {
 const html = read('index.html');
 assert.match(html, /rel="canonical" href="https:\/\/bro-world\.tech\/"/);
 assert.match(html, /name="description" content="[^"]+"/);
 assert.match(html, /property="og:image"/);
 const data = JSON.parse(html.match(/<script type="application\/ld\+json">([\s\S]*?)<\/script>/)[1]);
 assert.equal(data['@type'], 'ProfilePage');
 assert.equal(data.mainEntity['@type'], 'Person');
});
test('sitemap contains both canonical public URLs', () => {
 const sitemap = read('public/sitemap.xml');
 assert.deepEqual([...sitemap.matchAll(/<loc>(.*?)<\/loc>/g)].map(m=>m[1]), ['https://bro-world.tech/','https://bro-world.tech/en']);
 assert.ok(read('public/robots.txt').includes('Sitemap: https://bro-world.tech/sitemap.xml'));
});
test('verification file is retained and private routes use response noindex', () => {
 assert.equal(read('public/googleadd34599172d494b.html').trim(), 'google-site-verification: googleadd34599172d494b.html');
 const nginx = read('nginx.conf');
 assert.ok(nginx.includes('X-Robots-Tag $home_robots_header always'));
 assert.ok(nginx.includes('admin|workspace'));
 assert.ok(nginx.includes('noindex, nofollow'));
 assert.ok(nginx.includes('Content-Security-Policy'));
});
