# Suite brand colors

The default primary color is Davyro violet (`#613583`); the secondary color is teal (`#0F766E`). Brand actions, focus indicators, selection fills and their tints use CSS tokens. Neutral surfaces and semantic success, warning, danger and calendar/event colors remain independent.

Hub resolves platform settings plus the current user's optional profile overrides. The profile settings endpoint only updates the authenticated user. Empty overrides restore the configured platform defaults. Training and DMS receive `davyro_theme` through verified UserInfo at login and existing access revalidation. Mail receives the same user-specific theme through signed access checks; the legacy Calendar ticket also carries this theme. Existing open modules refresh their colors on their next authenticated synchronization/navigation.

The shared TypeScript contract lives in `davyro-ui/src/theme/index.ts`. Consumers vendor an identical copy until a shared package release is published, so these changes do not depend on an unavailable npm version. Legacy blue/indigo/violet/purple utilities resolve through brand tokens; sky/cyan actions in the Tailwind 4 applications also follow the primary color. Red/amber/green status palettes and persisted calendar/event colors are not rewritten.

Rollout: apply the Hub migration adding nullable `users.theme_preferences`, deploy Hub's claims/API changes first, then deploy the module consumers. Consumers remain backward compatible with older Hub responses and use violet/teal when no theme is supplied. No production settings or user data are changed by these branches.
