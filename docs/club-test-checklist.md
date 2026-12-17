# Test on the club's development site

Run it before relying on the extension, and again after a large change. Run it on a **development copy** of the club's site, never on the live site first. Tick each line and write what you saw in the Result column. Anything that fails is a bug to fix, or a line to add to the install notes.

Rules for this session:

- Real Sailwave files are private test input. Use them, but never copy them, their names or the club's details into the public repository, an issue or a commit. Write results here as "pass", "fail" and a short note without names.
- Any script that changes data checks the database name first, because development and live may share a database user and table prefix.
- Installing the component and giving the permissions to officers are the site owner's decisions.

## 0. Before you start

| | Item | Result |
|---|---|---|
| [ ] | Development site is a copy of the live site, on Joomla 6 and PHP 8.3 or newer | |
| [ ] | You have a Super User login and a second login in the group that will confirm results (not a Super User) | |
| [ ] | Release zip built with `scripts/release.sh` and its checksum matches | |
| [ ] | A real Sailwave series with at least three published files: Results V2, Results, and Results for a blog | |
| [ ] | An FTP account can be made on the host, with a home folder of its own | |

## 1. Install and set up (follow [install.md](install.md) exactly)

| | Item | Result |
|---|---|---|
| [ ] | Zip installs with no error | |
| [ ] | Plugin is enabled and the "Sailwave inbox pickup" task exists, every 5 minutes | |
| [ ] | Inbox folder created outside the public folder; options refuse a folder inside it | |
| [ ] | One FTP account made, locked to its own sub-folder of the inbox | |
| [ ] | Recipients, groups and permissions set; **Post automatically is off** | |
| [ ] | Two regattas created with match text; the three menu items created | |
| [ ] | Menu items give the friendly addresses (results list, a regatta page, Post Results, upload form) | |
| [ ] | The install guide was enough on its own. Note anything you had to guess | |

## 2. Display of the three templates

Upload each with the form, review, publish, then open the public page.

| | Item | Result |
|---|---|---|
| [ ] | Results V2 file: layout, colours and highlight script as in Sailwave | |
| [ ] | Results file: same | |
| [ ] | Blog file: shows, wrapped in a plain page, and the review warns the event cannot be confirmed | |
| [ ] | Frame height fits the content, with no inner scroll bar | |
| [ ] | Race links at the top of each class scroll to that race | |
| [ ] | A phone (or a narrow window): the wide table pans sideways and the page itself does not | |
| [ ] | Accented letters in names and venues show correctly | |
| [ ] | Page title and the site's template look right around the frame | |

## 3. The site's own headers

| | Item | Result |
|---|---|---|
| [ ] | Note whether the site sends its own Content-Security-Policy (look at the response headers of the results file address) | |
| [ ] | If it does: do Sailwave's highlight colours still work? If not, what must be allowed | |
| [ ] | The results file response still has `Content-Security-Policy: sandbox allow-scripts` | |
| [ ] | A CDN or caching layer, if any, does not cache a waiting file and does not strip the header | |

## 4. Isolation

| | Item | Result |
|---|---|---|
| [ ] | Open the isolation test file (`tests/fixtures/isolation-probe.html`) through a regatta: every probe reports blocked | |
| [ ] | Logged in as Super User in the same browser, the probe still cannot read the admin session | |

## 5. Upload form

| | Item | Result |
|---|---|---|
| [ ] | Works as the confirming user; refused for an ordinary member and for a visitor | |
| [ ] | Works behind the site's CDN or bot check (or note what blocks it) | |
| [ ] | An eleventh upload within an hour is refused (default limit 10) | |

## 6. FTP, with the real host

| | Item | Result |
|---|---|---|
| [ ] | Sailwave publishes over **explicit FTPS** with the port written as the real port plus 10000 | |
| [ ] | Plain FTP also works as a fallback | |
| [ ] | The sender cannot see anything outside its own folder | |
| [ ] | The file appears under Post Results within about 5 minutes (scheduler) and the "waiting" email arrives | |
| [ ] | Sending the same file again produces no second entry and no second email | |
| [ ] | A changed file (one more race) produces a new entry | |
| [ ] | A file being uploaded slowly (or an interrupted one) is not taken half-written | |
| [ ] | A non-Sailwave file sent by FTP produces the "not accepted" email | |
| [ ] | Taken files appear in the hidden `.taken` folder and not in the sender's folder | |
| [ ] | Sailwave shows each error message from [ftp-setup.md](ftp-setup.md) when you make the mistake on purpose: wrong port, wrong server name, wrong password. Note the exact wording | |
| [x] | **Open question answered:** when the login works but the folder cannot be written, Sailwave shows "File upload failed - (The specified file name contains invalid characters or is too long)" and nothing arrives | Misleading text; added to the error table |

## 7. Cron

| | Item | Result |
|---|---|---|
| [ ] | The host's cron runs `scheduler:run --id=<id> --live-site=...` from a shell | |
| [ ] | Links in the emails sent from cron use the site's real address (and only that) | |
| [ ] | Which is steadier here: the scheduler alone, or cron? Write down the longest delay seen | |

## 8. Post, replace, restore, as the confirming user

| | Item | Result |
|---|---|---|
| [ ] | Review shows the summary and plain-words warnings correctly for the real file | |
| [ ] | Choosing the wrong regatta gives "This file says X, but you chose Y" and needs the tick box | |
| [ ] | Publish makes it live; the "posted" email arrives with the Post Results link | |
| [ ] | A later file replaces it; **Put the old one back** restores the earlier one at once | |
| [ ] | An older file than the live one (fewer races) is flagged | |
| [ ] | Versions beyond the limit are removed | |
| [ ] | **Take down** on a regatta's first version empties the public page; the "taken down" email arrives | |
| [ ] | Sending the same file again after a take-down does not post it | |
| [ ] | The taken-down file can be put back from **Post Results** | |
| [ ] | Only a user with **Manage** sees **Delete for good**, and the live version cannot be deleted | |

## 9. Seasons

| | Item | Result |
|---|---|---|
| [ ] | Current season is public to a visitor | |
| [ ] | After a later season is published, the earlier season asks a visitor to log in and opens for a member | |

## 10. Search

| | Item | Result |
|---|---|---|
| [ ] | A member sees the search box and finds a sailor, a sail number and a regatta name, with the matching line | |
| [ ] | A visitor sees no search box and is asked to log in at the search address | |
| [ ] | A taken-down or waiting file is not found | |
| [ ] | On a phone the box, button and results fit the screen | |

## 11. Automatic posting (only after everything above passes)

| | Item | Result |
|---|---|---|
| [ ] | Turn it on. A clean FTP file for a matched regatta goes live by itself and the "posted automatically" email arrives | |
| [ ] | Final to provisional and fewer races both wait, and the email says why | |
| [ ] | A confirming user who is not a Super User cannot change the option | |
| [ ] | Turn it back off unless the club has decided to keep it on | |

## 12. Second PC, from the checklist alone

| | Item | Result |
|---|---|---|
| [ ] | Someone who has not done it follows [ftp-setup.md](ftp-setup.md) and [scorer-checklist.md](scorer-checklist.md), with no help, on another PC | |
| [ ] | Note every point where they hesitated or asked a question, and fix the document | |

## 13. Clean up

| | Item | Result |
|---|---|---|
| [ ] | Remove the test FTP account and inbox if they are not wanted | |
| [ ] | Delete test regattas and uploads from the development site | |
| [ ] | Nothing from this session (names, paths, files, passwords) is in the repository | |
| [ ] | Failures turned into issues or fixes; the install notes updated for anything guessed | |

## Done when

Every line is ticked or has a note that says why it does not apply, and the open question in section 6 has an answer.

---

## Results: first session on a development copy (3 December 2026)

Joomla 6.2 on PHP 8.5, behind Cloudflare, one shared host with the live site. Nothing in this section names a person, path or file.

| Area | Result |
|---|---|
| Install from the release zip over SSH (`extension:install`) and upgrade over it | Pass. Stored files, task and options survive an upgrade |
| Options: inbox outside the web root accepted | Pass |
| Regatta list, menu items for Results and Post Results, fixed regatta address | Pass. The Upload view also works from the Post Results page without its own menu item |
| Real FTPS publish from Sailwave to a per-sender folder | Pass, once the account's Directory was right (see below) |
| Pickup, run from the command line the way cron would | Pass: file found once, stored, moved to the hidden folder; two files in one run; a file under a minute old waits |
| Real files, three templates (Results, Results V2, blog) | Pass. Colours, highlights and race links work for the two full pages; the blog template shows as a plain page with a clear "event cannot be confirmed" warning |
| Frame height fits the content; race link scrolls the page | Pass |
| Headers on the served file | Pass: `sandbox allow-scripts`, `nosniff`, declared charset, `private` caching. No site policy mixed in. The CDN reports the page as dynamic and does not cache it |
| Upload form behind the CDN | Pass for the confirming user |
| Review, "This replaces", warnings, tick-box for a warning | Pass |
| Publish, replace, "Put the old one back" | Pass |
| Posted and "put back" emails | Pass once the host mail was switched on (see below) |
| Earlier season, visitor | Pass: redirected to log in with the right notice; the framed file is refused; not listed |
| Visitor refused the Post Results screen and previews | Pass |

Also passed since: automatic posting on the host (a clean file went live by itself; the same file made provisional was held, with the right emails), the three Sailwave error messages (no surprises) and the write-failure message.

Also passed since: a real cron job on the host (one line, every minute, calling `scheduler:run` with `--live-site`; a file sent from Sailwave was taken within the minute, with no page visit); a non-Sailwave page and a binary file sent by FTP were both rejected with the right reason; the isolation probe on the host (parent, top location, cookies, local storage, top navigation and an admin-page fetch all blocked inside the preview frame); the upload-form rate limit (the 11th upload in an hour is refused with the right message).

Also passed since, with throwaway accounts (an ordinary Member and an Officer, neither an administrator): the Member is refused the Post Results screen, upload form and review page (403); after the Officers group was given "Confirm and publish" on the options Permissions tab, the Officer could open them, publish a waiting file and assign and publish another to a different regatta; the Member sees the earlier season's page and file, the guest is sent to log in and refused the file, and everyone sees the current season. Note: a fresh site gives nobody the posting permission until the options are set.

Also passed: an interrupted upload on the host (a real file written in four chunks, 15 seconds apart: skipped while half written and while inside the wait, taken once at full size afterwards).

Phone and tablet, checked by hand on an iPhone 15 Pro and an M2 iPad Air, and on a laptop in Safari and Chrome:
- Two things were found and fixed in 0.1.1. The framed page scrolled sideways on its own (the frame was sized to the table's width, not its right edge), which made a swipe snap back; and the site template's fixed-width column left wide white bands on phones and tablets. The fix sizes the frame correctly, switches off scrolling inside it, and adds the option **Display: Use the full screen width below (pixels)**, default 1200, with 2.5% side margins.
- Result: smooth sideways scrolling and acceptable margins on phone and tablet, portrait and landscape.
- More testers (other devices and browsers) are asked to try it; their findings are future fine-tuning, not a blocker.

Not yet done: the second-PC Sailwave setup from the checklist alone (needs a person and a second PC).

### What the session found

1. **An FTP account created with a pre-filled web-root Directory** put the file inside the live web root, publicly reachable. Fixed in the control panel and cleaned up; now a warning in the install guide.
2. **A guest sent to log in for the posting screens saw the earlier-seasons notice.** Fixed (`Gate::enforce` takes the message).
3. **A failed email left no trace.** The component now logs warnings to its own file, and a mailer that returns false counts as a failure.
4. **Host mail**: the development site had Joomla's Send Mail switched off by design. Switching it on, with the PHP mailer, was enough for the host's mail to deliver.
5. **Suggestion, not built:** a file whose "as of" time is older than the live version's is not flagged unless it has fewer races. Worth a warning. (Added since.)
6. **Design note:** regattas in earlier seasons are not offered when assigning a file, so past seasons are not a posting target in this version. (Changed in 0.3.0.)
