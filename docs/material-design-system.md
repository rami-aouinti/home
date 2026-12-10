# BroWorld Material design foundation

The supplied reference is Vuetify Material Dashboard 2 PRO v3.0.0 by Creative Tim (2022), located in `scss/`. Retain its copyright notices and verify the applicable license before redistribution.

The React application does not use Vuetify. We adapt the reference's spacing, radius, typography, elevation and transition values into scoped CSS custom properties in `src/design-system/material.css`. No Sass compiler or Vue dependency is introduced.

Admin and Workspace import this stylesheet after their shell styles. The public portfolio keeps its own theme system; no palette IDs, API settings, session behavior or layout geometry are changed.

The initial consumers are panels, visual editor entries, workspace metric/app cards, primary controls and keyboard focus rings. Later modules can consume the same tokens rather than adding arbitrary shadows and radii.

## Validation

Run `npm test` and `npm run build`. Verify Admin and Workspace in light/dark mode, compact sidebar, mobile viewport and keyboard navigation. Check the portfolio remains unchanged.
