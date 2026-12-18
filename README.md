# Sailwave Import Manager

A Joomla extension that gets a sailing club's [Sailwave](https://www.sailwave.com) results onto its website exactly as Sailwave made them, without copying, pasting or editing HTML.

**Status: version 0.7.0, a pre-release. In use on a club website; see [`docs/club-test-checklist.md`](docs/club-test-checklist.md) for what to test on your own.** Results can be uploaded, checked, published, replaced and restored, and files in an FTP inbox are picked up and emailed about. Older results can be imported in bulk, and signed-in members can search them. A season can also carry its standings, uploaded as CSV. Automatic posting is optional. Setup is in [`docs/install.md`](docs/install.md); the scorer's side is in [`docs/ftp-setup.md`](docs/ftp-setup.md) and [`docs/scorer-checklist.md`](docs/scorer-checklist.md). The brief is in [`docs/build-brief.md`](docs/build-brief.md); local development is in [`dev/README.md`](dev/README.md). From 0.6.0, Joomla offers new versions itself.

## The idea

- The scorer publishes from Sailwave straight to an FTP inbox (explicit FTPS), or uses an upload form on the website.
- The server checks the file, keeps it unchanged, and waits for an authorised person to confirm it (or posts it automatically once the club trusts the process).
- The stored file is shown in an isolated, sandboxed frame, so Sailwave's own styles and scripts work and cannot touch the site.
- Each regatta has a fixed address, and earlier versions can be put back with one click.
- Signed-in members can search regatta names and the text of the posted results.

## Parts

| Part | What it is |
|---|---|
| `pkg_sailwaveimport` | The installable package |
| `com_sailwaveimport` | Admin screens, upload form, checks, emails, and the page that shows results |
| `plg_task_sailwaveimport` | Joomla scheduled task that picks files up from the inbox |

Targets Joomla 6. Licensed GPL-2.0-or-later.

## Configuration, not code

Nothing specific to one site or club is built in. The inbox location, regatta list, groups allowed to confirm, email recipients, automatic-posting switch, who may search, size limits and frame settings are all options in the component's admin screen.
