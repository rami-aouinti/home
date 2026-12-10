# Workspace theme engine

The private Workspace offers 18 palettes in both light and dark modes, plus the legacy palette with its original three accents. Changes preview immediately and persist per administrator through the existing revision-checked preferences endpoint. Existing JSON records inherit `palette: legacy`; no database migration is needed. Deploy backend before frontend so the new preference is retained. The public portfolio appearance is not modified. Cancel discards the draft. Run `npm test` and `npm run build`, and verify save/reload and old preferences on staging.
