# Cursor workflow

1. Ask Cursor to inspect repository and summarize architecture.
2. Prefer **module blueprint workshops** (`docs/12-module-blueprints/`)—freeze Product → Orders → Store/Vendor… before coding those domains.
3. Ask it to list unresolved decisions; resolve them before risky implementation.
4. Execute one phase specification at a time, consuming frozen blueprints.
5. For each task, request a plan before edits.
6. Review migrations and security-sensitive code carefully.
7. Run tests after each vertical slice.
8. Update parity matrix only with evidence.
9. Commit completed slices with descriptive messages (when asked).
10. Generate a phase completion report; start next phase only after approval.

Suggested prompt:
"Read AGENTS.md, PROJECT_CONTEXT, COMMERCE_SAAS_OS, and the current module blueprint. Inspect the repository. Do not edit files yet. Summarize frozen vs open rules, dependencies, risks, and a proposed plan."
