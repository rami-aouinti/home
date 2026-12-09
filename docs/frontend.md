# Public frontend

## Responsibilities

The public site presents the professional profile in German and English, career and education, language flags, searchable technologies, project portfolio, CV and contact. Project details include gallery, case study, technology stack, architecture explorer, documentation export and related projects. Visitors can select light/dark mode; the owner publishes one global color palette from Studio.

## Source map

| Path | Responsibility |
| --- | --- |
| src/main.tsx | Route dispatch, hydration, lazy Admin and Workspace |
| src/App.tsx | Public application composition, locale, theme and preferences |
| src/publicContent.ts | Published content contracts and loading |
| src/api.ts | Shared same-origin API request/download helpers |
| src/components/Branding.tsx | Hero, expertise cards, section headings |
| src/components/PublicNav.tsx | App bar, anchor navigation, locale and theme switch |
| src/components/DynamicContent.tsx | Experience, skills, project cards |
| src/components/ProjectPage.tsx | Project details and related projects |
| src/components/ProjectShowcase.tsx | Project hero, blueprint, documentation and pagination |
| src/components/ProjectExperience.tsx | Gallery and architecture inspector |
| src/components/ArchitectureCanvas.tsx | SVG canvas, zoom, pan, minimap and export |
| src/components/PortfolioMotion.tsx | Progressive scroll reveal and reading progress |
| src/portfolioThemes.ts | Six palette definitions |
| src/style.css, src/premium.css, src/portfolio-pro.css | Base and public layout styles |
| src/portfolio-themes.css, src/portfolio-motion.css | Palette overrides and Signature Edition |

## Rendering and routing

The build generates CV and social assets, type-checks, bundles with Vite, builds a server entry and prerenders DE/EN HTML. React hydrates the public home page. Public project pages have server-rendered SEO metadata and browser-rendered interactive content. Admin and Workspace use separate lazy-loaded entrypoints. See scripts/prerender.mjs and nginx.conf.

The initial fallback is static when the published API is unavailable. The final project list is populated from published locale-specific data. A successful HTTP 200 is not proof of Google indexation.

## Design system

Use semantic CSS variables --bg, --card, --fg, --muted, --line, --accent and --soft. The published palette is emerald, ocean, violet, amber, graphite or rose. Preserve visitor light/dark preference. Generated project covers, blueprint, diagram nodes and minimap inherit the palette; actual screenshots remain unchanged and edge colors identify connection types.

The home grid aims for 3 projects per row, or 4 on wide desktops when at least 4 exist; it collapses on smaller screens. Related-project cards use their own layout. Motion is progressive, local CSS/SVG and respects reduced-motion preference. Keep content visible without JavaScript and avoid heavy continuous animation.

## Quality checks

Run npm test and npm run build. In a real browser check DE/EN, mobile/tablet/desktop, keyboard navigation, contrast, reduced motion, theme changes, project gallery, SVG exports and CV links. Check layout at 1280px and with four projects. CI compilation is not a substitute for browser verification.

If old styles appear, compare deployed image marker and HTML asset URLs at localhost:8188 and public HTTPS. Hashed assets are immutable; HTML should be revalidated. See [operations](operations.md).
