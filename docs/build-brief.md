# Build brief

A generic description of what to build. Where the plan says "a setting", it is an option in the component's admin screen. Nothing site-specific goes in the code.

This is the brief the first version was built from. What has been added since is in the [changelog](../CHANGELOG.md).

## Aim

A scorer, or a stand-in who has never done it, publishes results with nothing to copy and no editor to get wrong, and a check happens before anything goes live. The file Sailwave makes is stored and shown untouched.

## Background: why not paste

Pasting Sailwave's rendered results into a Joomla article loses the formatting: the visual editor strips class names, column groups and inline styles, and Joomla's text filter removes `<style>` and `<script>`. The fix is to never put the file through the editor or the filter. Store the file as made and show it in an isolated frame.

## Workflow

Results reach the site by FTP from Sailwave (main route) or an upload form (alternate). Either way the file lands in one inbox, gets the same checks, and nothing is pasted or typed.

1. In Sailwave: Publish, choose a full-page template (Results or Results V2), and send with the FTP destination. FTP settings are entered once per scoring PC.
2. The file arrives in the inbox. A scheduled job picks it up, checks it, and emails the configured recipients ("results are waiting" or "rejected: not a Sailwave file").
3. An authorised user opens **Post Results**, which lists waiting files. With the upload form, they pick the regatta and choose the file there.
4. The page shows the results as they will appear, with a summary (event and venue read from the file, fleets and races, "final" or "provisional as of", what it replaces) and plain-words warnings, for example "This file says X, but you chose Y".
5. They publish. The previous version is kept, with a "Put the old one back" button.

**Confirm first, automatic later.** A setting chooses between "every file waits for confirmation" and "post automatically". In automatic mode a file still goes live only if every check passes and it matches a known regatta. A file with fewer races than the current version, or one that turns "final" into "provisional", is held for confirmation. Every posting sends an email and offers one-click undo.

## The FTP inbox

- One folder per FTP account under a single inbox folder outside the web root. The component scans all subfolders, so adding a sender is one new FTP account with no code change. The folder name identifies the sender in the waiting list and emails.
- The inbox path is a setting.
- Sailwave supports explicit FTPS if the port is entered as the real port plus 10000 (10021 for port 21). Plain FTP works as a fallback. SFTP and implicit FTPS are not generally usable.
- Sailwave saves FTP settings per PC, not in series files, and keeps the password unencrypted on the PC.
- **A re-send with the same file name overwrites the earlier file.** The inbox holds only the latest copy, so the pickup must copy each arrival into the version history first.
- **The pickup** takes each new or changed file once (by content fingerprint, so an identical re-send is not stored twice), ignores a file still being written (size or modified time changed in the last minute or so), and then moves it out of the inbox or marks it taken.
- Run it from Joomla's scheduler (a task plugin). Keep it callable from a command line so a server cron job can run it instead. Which is more reliable is to be tested.
- Sailwave's failure messages (for the scorer's checklist): "connection refused" means wrong port; "hostname could not be resolved" means wrong server name or no network; "unable to authenticate the specified user" means wrong user name or password (not distinguished). A login that works but cannot write has not been seen, so the arrival email is the safety net.

## What the site holds

- **A season's regatta list**, set by an authorised user: name, date, and a short address word. Each regatta has a fixed address (for example `/results/2027/<word>`) so links never change. Until a file is posted it shows "Results will be posted here."
- **Each upload:** the file, who sent it (FTP account or logged-in user), when, a fingerprint, and its state: waiting, current, replaced or rejected. A limited number of old versions per regatta (a setting).
- **A slot per regatta**, normally one. Leave room for extra slots; whether they are wanted is pending.
- **Season.** Current season public. Earlier seasons become members-only automatically (the access level is a setting).

## How a results page is shown

The regatta address returns a normal Joomla page containing a frame. The frame loads the stored file from a separate address.

- Serve the file with `Content-Security-Policy: sandbox allow-scripts`. Scripts run (jQuery, highlight scripts) but cannot read the site's cookies or session. This was tested: reading the parent, cookies, local storage and fetching an admin page were all blocked, even when the file's own address is opened directly.
- Send the file's declared character set (Sailwave uses ISO-8859-1). A default served without it displays wrongly.
- The stored file is never changed. The **served copy** gets a small injected script that:
  - reports the content height to the parent so the frame fits. **Measure `Math.ceil(document.documentElement.getBoundingClientRect().height)`, not `scrollHeight`**, which can never be smaller than the frame and makes it grow without limit;
  - reports the width of the widest table so the frame can be as wide as its tables inside a horizontally scrolling container (a 20-column table is cut off on a phone otherwise);
  - handles `#` links (race links at the top of each class): in a frame as tall as its content there is nothing to scroll, so the script posts the target's position to the parent, which scrolls.
- Sailwave's full-page files load jQuery from a public CDN. If it is blocked only the highlight colours are lost. Serving a local copy is optional later.

## Who can do what

All permissions use Joomla's own ACL for the component, so they are changed from the admin screens.

| Action | Default |
|---|---|
| View current season's results | Everyone |
| View earlier seasons | Registered members (a setting) |
| Search regatta names and posted results (added in 0.5.0) | Signed-in members (a setting) |
| Confirm and publish, and use the upload form | A configurable user group set |
| Send a file by FTP | Anyone with an FTP account's password; nothing goes public until confirmed |
| Manage the regatta list, restore an old version, delete | A more restricted group set |

## Checks on arrival (FTP or form)

| Check | Why |
|---|---|
| Form: logged in, right group, valid token. FTP: a known account that can see only its own folder | Bots and ordinary users cannot post |
| Held until confirmed; held again if race count falls or "final" becomes "provisional" | A leaked FTP password never goes straight to the public page |
| File type and size limit (setting; typical file under 200 KB) | Stray files |
| Looks like Sailwave output (class names such as `summarytable`) | Wrong file, saved web page |
| Event name or venue in the file matches the chosen regatta; warning can be overridden | Wrong regatta |
| Never executed; stored outside the web root; served only through the sandboxed frame | An uploaded file cannot run as part of the site |
| Rate limit on the form; quota per FTP inbox | Abuse |

## Sailwave templates

Same series published three ways:

| | Results V2 | Results | Results for a blog |
|---|---|---|---|
| Complete page with event name | Yes | Yes | **No**, a fragment |
| Event and venue in the file | Yes | Yes | **No** |
| "Final / provisional as of" line | Yes | Yes | Yes |
| Class names, column groups, race links | Yes | Yes | Yes, no `rank1` to `rank3` |
| Scripts | jQuery plus highlight scripts | Same | None |

Accept all three, but warn on a blog file that the event cannot be confirmed. The documentation should recommend one full-page template.

## First version

- Post Results screen: waiting list, check and preview, publish, put the old version back.
- Upload form and regatta list.
- Inbox scanner and pickup job.
- Checks, emails, confirm-first or automatic setting.
- Sandboxed frame page with the height, width and link scripts.
- Access rules and automatic members-only for earlier seasons.
- Options screen for every setting above.

Rough size guess: a few hundred to about a thousand lines of PHP plus templates, not properly estimated.

## Later (not in the first version)

- Archive page and registering existing articles as legacy entries.
- Keeping the regatta list in step with a published schedule: read the schedule, **propose** changes for approval.
- One click from Sailwave through its "installed application" destination (pending only, never publishes).
- A phone layout added when the page is served.
- Season standings from Sailwave's undocumented JSON (fragile).
- Second pages per regatta (pending a club decision).
- A season filter on the search page.

## Tests to run before calling it done

- Display of Results, Results V2 and blog files in the frame: highlights, race links, phone width, height.
- Isolation: a script in a stored file cannot reach the site.
- The checks accept the three Sailwave templates and reject non-Sailwave files.
- Post, replace and restore as a non-administrator account.
- Pickup: a sent file is found once, checked, and an email goes out; an identical re-send is ignored; a file still being written is skipped.
- The upload form works behind a CDN or bot check.
- FTP setup on a second PC from the checklist alone.

## Open points

1. Who gets the emails, who may switch to automatic posting, and how long unconfirmed or rejected files stay in the inbox.
2. Joomla scheduler or server cron for the pickup.
3. How many old versions to keep and where.
4. Second pages per regatta (pending).
