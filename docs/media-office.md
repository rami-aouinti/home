# Media Office — architecture and operations

## Scope

The portfolio administration Media Library is a document explorer for JPEG, PNG, WebP and PDF assets. It is not the separate encrypted Workspace Vault. Existing API contracts and physical asset URLs are retained.

## Frontend

- `src/admin/MediaStudio.tsx`: orchestration, selection, upload, clipboard, publication and trash.
- `MediaFolderTree.tsx`: expandable Home root, nested folders and drag/drop.
- `MediaAccess.ts` / `MediaPicker.tsx`: shared authentication context and published-media selection.
- `useMediaQuery.ts`: paginated queries, cancellation, timeout and stale response protection.
- `MediaThumbnail.tsx` / `thumbnailQueue.ts`: viewport loading, four concurrent requests, token-isolated in-flight deduplication, object URL cleanup. No global persistent private-thumbnail cache.
- `MediaCrop.tsx` / `ImageEditor.tsx`: crop and image transformations saved as private versions.
- `MediaDialogs.tsx`: version history and label assignment.
- `DocumentViewer.tsx`: authenticated preview; PDF rendering depends on browser support.
- `StorageHealth.tsx`: paginated integrity checks.
- `mediaZip.ts`: browser ZIP32 stored entries, at most ten files and 50 MiB.

## Backend

```text
MediaController
  -> MediaLibrary (application facade)
     -> Application/MediaFolderService
     -> Application/MediaLabelService
     -> Application/MediaVersionService
     -> Application/MediaIntegrityService
     -> Infrastructure/Persistence/MediaReadRepository
     -> Infrastructure/Persistence/MediaWriteRepository
     -> Infrastructure/MediaStorage
     -> Infrastructure/MediaImageProcessor
     -> Domain/MediaName
```

The facade retains the public PHP method signatures and response mapping. Doctrine DBAL read and write repositories share the same database. Folder and label services currently own their dedicated SQL and transactions; this is a pragmatic layered architecture, not separate CQRS databases or event sourcing.

## Storage and security

Files live in the backend persistent media volume under `var/media`, using random 32-character hexadecimal IDs and fixed extensions. Folder moves and renames only change metadata. Uploads are limited to 10 MiB; images are limited to 5000 pixels per dimension and 8 megapixels. GD generates a WebP thumbnail with maximum dimension 480 pixels. Server encoding may override editor quality. Files are created private; admin endpoints require bearer authentication and admin authorization. Private responses use no-store. Public image delivery revalidates ETags after checking publication. PDF upload checks MIME and signature; it is not a malware scanning guarantee.

Batch move/trash/restore accepts 1–50 IDs, copy 1–10. IDs are sorted before locking; DBAL transactions roll back metadata changes on failure. Copy and upload attempt filesystem cleanup on errors; database and filesystem are not a single atomic transaction. Published files must be unpublished before trash. Restore retains the original folder. No permanent purge or folder deletion is implemented. Copies and edited versions are private and link to their source/root. Labels are not automatically copied. Recent means created within 30 days.

## API overview

Base path: `/api/v1/admin/media` (admin bearer token).
- GET/POST base: list / multipart upload (file, optional folderId, sourceAssetId, transformation).
- GET/POST folders; PUT folders/{id}: hierarchy management.
- PUT {id}: altDe, altEn, published; PUT {id}/move, rename, favorite.
- GET {id}/file, thumbnail, versions, labels; PUT {id}/labels.
- GET/POST labels; GET statistics and integrity.
- PUT batch/move, batch/trash, batch/restore; POST batch/copy.
- Public binary URL: `/api/v1/media/{id}.{extension}` only when published and active.

## Tests

Run `npm test` and `npm run build` for frontend verification. Scheduler tests cover concurrency, cancellation, token isolation and input validation. The backend GitHub Actions workflow runs PHP syntax checks, Symfony container lint, migrations and HTTP integration tests on MySQL 8.0.33 and 8.4. The script `scripts/media-integration-test.sh` modifies fixtures and is intended only for the disposable CI environment, not production.

## Deployment

Deploy only a commit whose frontend and backend CI succeeded and whose two GHCR images are available. On the shared-MySQL Strato deployment:

```bash
cd /opt/projects/home
git pull --ff-only origin main
# Set RELEASE_SHA to the validated full commit hash.
bash scripts/backend-shared-preflight.sh "$RELEASE_SHA" &&
bash scripts/deploy-backend-shared.sh "$RELEASE_SHA" &&
bash scripts/deploy.sh "$RELEASE_SHA" &&
bash scripts/backend-smoke.sh
```

Preflight requires at least 1 GiB available RAM and 5 GiB free disk. Do not bypass it. Backend deployment takes a backup before migrations; database migrations are not automatically reverted. Preserve the last known-good image and backup. Check `.deployed-image` and `.deployed-api-image`, local `http://127.0.0.1:8189/health/ready`, public `/healthz` and `/api/v1/profile/de`. The backend readiness endpoint need not be public.

## Acceptance checks

In the browser: open Home and nested folders, move a private image, upload and edit a copy, inspect versions, assign a collection, toggle favorite, trash and restore a private asset, run storage health, and select a published image in a content editor. Confirm no unintended public exposure. Review browser console and network errors. Do not use personal documents as test fixtures.
