# Admin theme engine

Studio theme is a separate Admin navigation module. The 18 shared palette definitions plus Classic Studio support both light and dark modes. Palette selection is applied immediately and stored in the browser under `studio-palette`, independent of the existing `studio-theme` mode preference. This is device-local, not account-synchronized. Workspace preferences and public appearance publication remain separate. No API or database migration is required. Verify compact and expanded navigation, reload, login, and both modes after building.
