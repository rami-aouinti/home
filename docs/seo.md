# Home SEO
Canonical public URL: https://bro-world.tech/. The single-page portfolio currently uses a language toggle, not separate indexable translations; do not add hreflang until distinct language URLs exist.
Submit https://bro-world.tech/sitemap.xml in Google Search Console and inspect the homepage. Keep the existing Google verification file.
Admin/workspace routes use X-Robots-Tag noindex, nofollow; the downloadable CV has noindex to avoid duplicate search results. Robots.txt permits crawling so crawlers can see noindex. These directives are not access control; authentication remains mandatory for private data.
After deployment, check with curl -I for /, /workspace, /admin, /Rami-Resume.pdf and curl for /robots.txt and /sitemap.xml. Run npm test and npm run build. SSR/prerendering is a separate follow-up.
