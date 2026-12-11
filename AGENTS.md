# Repository instructions

## Reuse first; ask before introducing alternatives

- Before editing, locate the implementation actually in use in this repository and its shared packages. Identify the existing domain type, data owner, workflow, and UI components. Trace the relevant path from the real screen or entry point to persistence or execution; similar names alone are not evidence of reuse.
- Reuse the existing implementation by default. If reuse alone is insufficient, make the smallest compatible extension to the shared implementation. Use the existing design tokens and interaction patterns. Do not copy components, add special-case views, or introduce a parallel implementation for the same purpose.
- Before introducing a new domain type, data model, UI component, separate detail view, or parallel workflow, ask for explicit approval. Also ask before an extension that fundamentally changes existing users' experience, projects, or interfaces. State what you checked, why reuse is insufficient, and what the options change. Ask: **Should we reuse the existing implementation, extend it in a focused way, or deliberately introduce something new?** Remain read-only until the decision. A request to solve the problem is not by itself approval for a new variant.
- Different sources, entry points, or permissions do not justify a separate domain type or UI. A task originating in Training or DMS is still the same Hub task. The source is metadata, not a new task type, detail view, or commenting system.
- Before closing the work, verify that the real entry point uses the existing implementation and retains the expected functionality. For UI changes, compare real views and exercise the complete workflow. Sharing a file or CSS classes is not enough to establish equivalent behavior.
