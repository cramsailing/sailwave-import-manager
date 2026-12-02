# Sailwave Import Manager

A **public** Joomla 6 extension (package `pkg_sailwaveimport`: component `com_sailwaveimport` and task plugin `plg_task_sailwaveimport`). Read `docs/build-brief.md` first.

## Rules

- **Public repo: no site details.** Never put server names, host names, paths, database names or prefixes, FTP account names, passwords, member data or a club's private details in code, tests, docs, issues or commit messages. Use `example.org`-style placeholders.
- **No hard-coded site settings.** Anything specific to a site or club (inbox folder, regatta list, who may confirm, email recipients, automatic posting on or off, size limits, retention) is a component option in the admin screen, with a safe default. Never read it from a constant or a file edited by hand.
- Commit with a GitHub no-reply email address.
- Target Joomla 6's current extension structure (namespaced, services providers, dependency injection). Do not copy the old-style code of earlier Sailwave importers.
- Never execute an uploaded file. Store it outside the web root. Serve it only through the sandboxed frame (`Content-Security-Policy: sandbox allow-scripts`).
- Test on a development site, never on a live one first.
