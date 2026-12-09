# RA. Studio — administration

Entry: /admin. Sign in with an operator-created account. Studio is a private content editor; public data changes only after publication where draft workflow applies.

## Modules

| Module | What it manages |
| --- | --- |
| Dashboard | Entry points and content workflow |
| Profile | Name, headline, portrait, contact preferences and CV links |
| Career & education | Experience, education, certifications, logos and order |
| Technologies | Categories, technology names, levels, logos and visibility |
| Projects | Overview, screenshots, architecture, features, case study, SEO |
| Translations | Localized UI strings and coverage |
| Media library | Private upload, preview, crop, alt text and public publication |
| CV manager | Generate, review, download and publish CV |
| Recruiter CRM | Applications and recruitment records shared with Career Hub |
| Appearance | Six published color palettes, light/dark preview |

## Content workflow

Choose DE or EN; locale drafts are independent. Edit the visual form, save draft, then publish. Use the advanced JSON editor only for troubleshooting structured data. Draft revision conflicts must be resolved by reloading and reconciling changes rather than overwriting silently. Unsaved-navigation guards protect edits. Studio login tokens are memory-only; refreshing or session expiry requires signing in again.

## Project screenshots

Open Projects, select a project, then Screenshots. Drop multiple PNG/JPG/WebP files or browse. Review previews, select Upload & add, and confirm public publication. Images upload sequentially and progress is shown per file. Successful images are added to the current draft. Save draft, then Publish. The first screenshot is the cover; Set as cover and reorder controls change it. Up to 20 screenshots per project, 10 MiB per file; backend image dimensions are capped at 5000 pixels per side and 8 megapixels. Existing published media can still be selected.

Publishing a media asset makes its URL public even before project publication. Never include passwords, tokens, private customer data or internal admin screens with sensitive information. Interrupted requests may leave unattached assets; review in Media Library. DE and EN associations are currently independent.

## Appearance

Choose Appearance, select one of Emerald Signature, Ocean Blue, Royal Violet, Amber Bronze, Graphite or Rose Quartz, preview light/dark and Publish palette. This stores a global palette in MySQL with optimistic revision checks; it does not change private Workspace preferences. Visitors retain their own light/dark setting. No deployment is needed for palette selection once the feature is installed.

## Source and verification

src/admin/Admin.tsx is the shell; VisualEditor.tsx, ProjectStudio.tsx, ScreenshotUpload.tsx, ArchitectureWorkbench.tsx, MediaStudio.tsx, CvStudio.tsx, AppearanceStudio.tsx and RecruiterCrm.tsx implement the modules. Backend controllers are under backend/src/Controller. Validate publication in a separate public tab and verify both languages. See [security](security-status.md).
