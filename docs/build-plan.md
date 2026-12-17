# Build plan

Turns [`build-brief.md`](build-brief.md) into an order of work. Generic: no site details. Where the brief says "a setting", it is a component option with a safe default.

## Decisions

| Topic | Decision |
|---|---|
| Stored versions | In the database (raw bytes, untouched, with the declared character set recorded). No storage-path setting. The FTP inbox is a folder, set by an option. |
| Pickup | A Joomla scheduler task plus a command-line entry point, both calling one service class. Install notes recommend a real cron job calling the CLI entry point when arrival emails must be prompt, because the scheduler can run lazily on page visits. The club's host is known to support cron, so that is expected to be the live setup; step 8 confirms it. |
| Matching a file to a regatta | Each regatta has a "match text" field. A file matches if its event or venue contains it. Blog-template files cannot match and always wait for a person. An unmatched file waits as unassigned and the confirmer picks the regatta. |
| Dev and test | Local Joomla 6 in Docker (generic compose file in the repo, local-folder inbox, mail catcher), PHPUnit for pure logic. A real dev site is used only for the final FTPS, CDN and real-Sailwave tests. |
| Settings instead of open points | Email recipients (groups and extra addresses), who may switch to automatic, versions kept per regatta (default 5), retention of unconfirmed and rejected files (default 30 days), size limit, earlier-season access level, current season. All options. |
| Second pages per regatta | Data model has a `slot` column (default 1). No UI for extra slots in version 1. |

## Data model

- `regattas`: id, season, name, date, alias, match_text, state.
- `uploads`: id, regatta_id (nullable until assigned), slot, source (ftp account folder or user id), received_at, sha256, size, charset, content (blob), state (waiting, current, replaced, rejected, withdrawn), search text, summary JSON (event, venue, fleets, race count, final or provisional, as-of text), warnings JSON, template kind (V2, Results, blog).
- Indexed on sha256 (not unique): the pickup service looks a fingerprint up before storing, so an identical re-send is not stored twice, while a deliberate restore of an older identical file stays possible.
- Regattas use the standard `published` column (1 published, 0 unpublished, -2 trashed). The season and address word lock once a file has been posted for the regatta. A regatta with files cannot be deleted.
- A single "current" upload per (regatta, slot), enforced in the service.

## Components

1. **Services (pure PHP, unit-tested):** `SailwaveParser` (template kind, event, venue, fleets, race count, final or provisional), `CheckRunner` (type, size, Sailwave markers, regatta match, regression holds), `InboxScanner` (fingerprint, stability window, take-once, quarantine of rejects), `PublishService` (publish, replace, restore, auto-mode rules), `Mailer`.
2. **Frontend:** regatta results view (page with frame, "Results will be posted here." fallback, season access), raw file endpoint (sandbox header, charset, injected height, width and link script, access check), Post Results view (waiting list, preview and summary, warnings, publish, restore), upload form (token, group check, rate limit).
3. **Admin:** regattas list and edit, uploads list, options screen, `access.xml` actions (post, manage).
4. **Plugin `plg_task_sailwaveimport`:** scheduler task and the CLI entry.
5. **Package:** `pkg_sailwaveimport` manifest, install SQL, update path, language files, build script producing the zip.

## Security points to hold throughout

- The frame element also carries `sandbox="allow-scripts"` as defence in depth if a proxy strips the header.
- The parent accepts `postMessage` only from its own frame's window, since a sandboxed frame has an opaque origin.
- The raw endpoint checks access (season and level) before sending, and the file is never executed or included.
- State-changing actions, including the emailed undo link, go through a logged-in POST with a token, never a bare GET.
- Any script that changes data checks the database name first (handoff rule).

## Order of work

| Step | Deliverable | Done when |
|---|---|---|
| 0 | Docker dev environment, package skeleton, CI that builds the zip and runs PHPUnit | Package installs on a fresh local Joomla 6 |
| 1 | Data model, options screen, ACL, regatta admin (**done**, checked by `dev/smoke-step1.sh`) | Options save; regatta list editable by the right group only |
| 2 | Parser and checks, with synthetic fixtures for Results V2, Results, blog and non-Sailwave files (**done**; also run once over real private files, nothing copied) | Unit tests accept the three templates and reject others |
| 3 | Raw endpoint and frame page with height, width and link scripts (**done**: `dev/smoke-step3.sh`, plus the browser checks below) | Isolation, highlights, race links, phone-width pan verified in the browser |
| 4 | Upload form, Post Results screen, publish, replace, restore (**done**: `dev/smoke-step4.sh`, 38 checks as non-administrator accounts) | Full flow as a non-administrator account |
| 5 | Inbox scanner, scheduler task, CLI, emails (**done**: `dev/smoke-step5.sh`, 17 checks) | Sent file found once; identical re-send ignored; half-written file skipped; email arrives |
| 6 | Automatic mode and holds (**done**: `dev/smoke-step6.sh`) | Auto posts only on clean match; fewer races and final-to-provisional are held |
| 7 | Season access rollover, docs (install, scorer checklist, FTP setup and error table), release zip (**done**) | Docs cover setup from scratch |
| 8 | Club dev-site tests: real FTPS, CDN or bot check on the form, second-PC setup from the checklist (checklist written: [club-test-checklist.md](club-test-checklist.md)) | Brief's test list all ticked (see the results in the checklist; only the second-PC setup remains) |

Steps 0 to 7 need no club site. Fixtures are synthetic, written from the documented structure. Real Sailwave files stay private test input.

## Not in version 1

As listed in the brief: archive and legacy entries, schedule sync, one-click from Sailwave, phone layout, season standings, extra slots UI.

## To confirm before step 8

Whether a write failure after a good login is visible in Sailwave. It does not block earlier steps.

Cron is available on the club's host (set up through the host's control panel before, and shell access should work too), so the install notes can recommend a real cron job calling the CLI entry point. The Joomla scheduler task stays as the default for sites without cron.

## Step 3 browser results (local Joomla, Chrome)

| Check | Result |
|---|---|
| Styles, highlight script, accented character in the venue | Display as made; the script ran and the ISO-8859-1 byte showed as the accent |
| Frame fit | Frame height matched the content (about 1.9k px for the synthetic file); width followed the widest results table |
| Race links | Clicking a race link in the summary scrolled the page to that race table |
| Phone width (Chrome's minimum window is 500 px) | A 636 px frame inside a 468 px scrolling box; the page itself did not overflow |
| Isolation, framed | Reading the parent, `top.location`, cookies and storage, navigating the top page and fetching an admin page were all blocked |
| Isolation, file opened on its own | Cookies, storage and the admin fetch were blocked. A page opened on its own *can* navigate itself elsewhere, since the sandbox only stops it steering other pages. This moves that tab only |

Notes for later steps:

- If the club site turns on Joomla's HTTP headers plugin with its own Content-Security-Policy, that policy applies to the served file as well as ours, and could block Sailwave's CDN script or inline scripts. Check this on the club dev site in step 8.
- The widest-table measure ignores percentage-width header tables on purpose: they follow the frame, so measuring them made the frame grow without limit.

## Step 4 decisions and notes

- **One intake path.** `UploadService::ingest()` is what the upload form calls now and the FTP pickup will call in step 5, so both routes get the same checks, duplicate detection and regatta matching. Every arrival is stored, including rejected ones, so there is a record.
- **Publishing re-runs the checks** on the stored bytes. A warning needs the person to tick a box; a rejected file cannot be published; a hold (fewer races, final to provisional) only stops *automatic* posting, since a person is confirming.
- **Restore.** A person with the posting permission can put back the most recent replaced version ("Put the old one back"). Putting back anything older needs the manage permission. The service supports older versions; the screen only offers the latest. A fuller version list for managers can come later.
- **Emails are not sent yet.** Arrival, rejection and posting emails with the one-click undo belong to step 5, with the pickup.
- **Tests now run on PHP 8.3** (`scripts/test.sh`, or `scripts/test.sh 8.5`). The parser double-decoded accented letters on 8.3 while passing on 8.5, because libxml re-read the file's charset declaration. Found by the review screen showing a doubled accent; fixed by dropping the declaration from the decoded working copy, and the existing charset test now guards it on the supported version.
- A live version stored without a summary is read from its file for the "this replaces" line, not shown as zero races.

## Step 5 decisions and notes

- **One service, two ways to run it.** `Pickup` is called by the scheduler task. The command-line route is Joomla's own `scheduler:run` (`php cli/joomla.php scheduler:run --id=<task id> --live-site=https://example.org`), so a server cron job runs the same task and the same code. No separate command to keep in step.
- **`--live-site` matters for cron.** Emails from the command line need to know the site address. Pass `--live-site` in the cron line (or set it in the site's configuration). Without it the console falls back to a placeholder address and the links in emails are wrong. This goes in the install notes.
- **Install.** A first install enables the plugin and adds one task, every 5 minutes. An upgrade changes neither, so a site that switched the task off or changed the interval keeps its choice.
- **What a run does.** Scans each account folder; skips links, dot-names, sub-folders and loose files; leaves a file changed within the wait time (`stability_seconds`, at least 10) for the next run; sends each other file through `UploadService::ingest()`; then moves it to `.taken/<account>/` in the inbox root (not visible to an FTP account). A move that fails leaves the file, and the next run sees it as a duplicate. Taken files older than the retention option are deleted, as are waiting and rejected rows.
- **Emails.** Arrival (to the configured groups and extra addresses, duplicates removed), rejection (FTP only; a person using the form sees the reason at once), and "posted" with the undo link (from the form's publish and restore). A mail failure is logged and never stops the work.
- **Size limit.** The pickup reads at most the limit plus one byte, so an oversize file is rejected without loading it.
- **Not yet.** Automatic posting, and the hold rules that go with it, are step 6. The "posted" email is sent for confirmed publishes now and will cover automatic ones then.

## Step 6 decisions and notes

- **Automatic posting is for files that arrive by FTP.** A person using the form is looking at the review page anyway, so the form never posts by itself.
- **What counts as clean.** The file is not rejected, is matched to a published regatta by the matcher (not chosen by anyone), and has no warning and no hold. Holds are fewer races than the live version, and final turning provisional. A blog-template file has no event to match, so it stays unassigned and waits.
- **The checks run again on the stored bytes** inside `UploadService::autoPublish()`, which also reads the option itself, so no caller can post by mistake with the option off.
- **Recorded as automatic** with `decided_by` 0. The "posted" email says it was automatic and carries the Post Results link for the undo. A file held in automatic mode gets an arrival email that says automatic posting is on but a person is needed, with the reasons.
- **Undo.** Putting the old one back works as in step 4 (latest replacement). **Gap:** if an automatic post is the *first* version for a regatta there is nothing to put back; a manager would unpublish the regatta. Closed by the take-down below.

## Step 7 notes

- **Season rollover** was built with step 3 (`SeasonPolicy`, unit-tested, and checked in `dev/smoke-step3.sh`: a later season published makes the earlier one members-only, and it is public again when it is the newest). Nothing new was needed.
- **Docs**: [install and set up](install.md), [FTP setup for Sailwave](ftp-setup.md) with the error table, and the [scorer's checklist](scorer-checklist.md). They use `example.org` only.
- **Release**: `scripts/release.sh` names the zip with the version, checks that all three manifests agree, and writes a SHA-256 file. CI uploads both. The zip was installed on a fresh local site and the step 1, 3, 4, 5 and 6 checks run against it.
- **Not yet checked on a real site**: that the three menu items give the friendly addresses the docs describe (the local checks used the component's direct addresses), and the real-FTPS, CDN and second-PC items, which are step 8.

## Step 8 notes

- Results of the first club development-site session are in [club-test-checklist.md](club-test-checklist.md). Everything on the brief's test list passed on the host except the second-PC setup, which needs a second computer.
- 0.1.1 fixes found on phones and tablets (sideways scrolling inside the frame; the template's narrow column) and adds the Display option.
- Fine-tuning for later: warn when a file's "as of" time is older than the live version's (added since); a phone layout of the results themselves (not in version 1).
- **Zoom out to the full table on a phone (tester feedback, tabled for a later update).** The page is only as wide as the screen and the table scrolls inside a box, so a pinch cannot zoom out to see every column. Freezing the rank and skipper columns (0.1.1) helps but is not a full answer. Ideas: scale the framed table to fit the screen width with a "fit to screen" toggle, let the page be as wide as the table so the browser's own pinch zoom works, or show a fixed Rank and Skipper table beside the scrolling one (smoother than moving cells by script).
- **Header on component pages.** On the club's template the logo sits a little further right on the component's pages than on article pages (the template styles each page's header separately). The menu itself is correct once its module is assigned to the new menu items. Worth a look when the club tunes the template.

## Take down and delete (issue #4)

- **Take down** (posting permission, confirmed with a tick box): the live version becomes `withdrawn`. The regatta page goes back to "Results will be posted here." and the file address returns 404. The file is kept and a poster can preview it.
- **No automatic repost.** A taken-down file counts for the duplicate check, so an identical re-send by FTP or the form is "already received" and is not stored or posted again. A different file goes through the usual checks.
- **Put back.** A poster can put back the most recently taken-down version while nothing else is live. Putting one back over live results, or an older one, needs the manage permission. The rules are in `VersionRules`, unit-tested.
- **Delete** (manage permission, confirmed): removes a stored version that is not live (earlier, taken down, waiting or rejected) for good, for example a file with personal details or a test upload. The live version has to be taken down first. Not for routine cleanup: waiting and rejected files already expire.
- **Record.** Each take-down, put-back and deletion goes to the component log (`com_sailwaveimport.php`) with upload, regatta and user numbers, and an email goes to the usual recipients. Delete emails name the regatta and file, never what was in it.
- **Screens.** Post Results has **Take down** beside live results, a "Taken down" mark with a link to look or put back, and a list of earlier and taken-down versions per regatta. The actions themselves are on the file's review page, under the preview.
- Checked by `dev/smoke-takedown.sh`.

## Added after step 8

- Posting to earlier seasons and matching by the year in the file (0.3.0).
- Bulk import of older results (0.4.0), and files from Sailwave 1.x and 2.0 (0.4.1).
- Member search (0.5.0): the text of each file is kept in `uploads.search_text` and searched with `LIKE`, only for published regattas, live files and seasons the person may view. Checked by `dev/smoke-search.sh`.

## Roadmap

Planned work is tracked in the repository's [issues](https://github.com/cramsailing/sailwave-import-manager/issues?q=is%3Aissue+label%3Aenhancement).
