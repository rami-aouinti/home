# Home SEO
German: https://bro-world.tech/ (default). English: https://bro-world.tech/en. Both are prerendered and have reciprocal hreflang, self-canonicals and sitemap entries. Language navigation uses normal links. French is not yet supported; do not advertise untranslated URLs. Admin/workspace remain noindex and use a separate shell. Public HTML is generated from static fallback data; API content loads after hydration. Submit sitemap.xml in Search Console. Verify both URLs and private route headers after deployment.

Social preview PNGs are generated at build time from the public portrait, 1200×630 in DE and EN. Test both pages and images after deploy. Printable CV routes are noindex to avoid duplicate results. Native sharing falls back to copying the canonical locale URL; LinkedIn and WhatsApp links are user-initiated, with no tracking SDK.

Performance: responsive WebP portrait generated at build time (custom backend portrait URLs preserved), gzip, immutable hashed assets, short-lived social/portrait assets and no-store private shells. Build budgets cover raw HTML, gzip initial JS/CSS and generated portrait sizes; these are not measured Core Web Vitals. Verify LCP, CLS and INP with PageSpeed Insights and field data when available.

## Analytics activation
GTM container GTM-PGR89MRT; GA4 measurement G-L39MH583PZ. Publish one Google Tag in GTM with this measurement ID and All Pages trigger (container only loads after consent); require analytics_storage for custom GA4 event tags, use custom event triggers named as in src/analytics.ts. Disable advertising, Google Signals, automatic form interactions and enhanced measurement if using explicit equivalent events. Never add PII, URL query parameters, custom HTML or advertising tags. Configure page_location as canonical URL and page_referrer as empty or sanitized; verify with Tag Assistant and browser network. Publish only after privacy notice is completed with actual controller/contact, retention, transfer and rights information. Consent is local, revocable and versioned; no Google requests before acceptance from this integration. Private routes retain original CSP. No direct GA4 script. Consent storage failures leave analytics disabled. 

## Dynamic project SEO (Strato)
Deploy both images before activating the proxy. The frontend build generates stable /project-client.js and /project-client.css pointing to hashed Vite assets. Symfony serves HTML from published, visible project records only, and returns 404 for absent/hidden IDs. The React application enhances the HTML after loading. The sitemap uses current published records, not build-time seeds. Back up existing Plesk Apache directives. Before the frontend catch-all, on the bro-world.tech vhost only, add:

```apache
ProxyPassMatch "^/((?:en/)?projects/[A-Za-z0-9_-]{1,64})$" "http://127.0.0.1:8189/$1"
ProxyPass /sitemap.xml http://127.0.0.1:8189/sitemap.xml
ProxyPassReverse /sitemap.xml http://127.0.0.1:8189/sitemap.xml
```

Keep /project-client.js, /project-client.css and /assets/ on the frontend and retain the existing API proxy. Check apachectl configtest and use Plesk-supported graceful reload. Verify direct loopback backend HTML, public HTML, asset URLs, sitemap and missing-project 404 before resubmitting sitemap. Ensure Plesk nginx does not intercept sitemap.xml as a static file; disable that exception if present. No draft or admin routes are exposed. Noncanonical trailing-slash paths still use the existing noindex shell. JSON-LD has no fabricated ratings or offers; eligibility for rich results is not guaranteed.
