# Test on the club's development site

The last step before the first release. Run it on a **development copy** of the club's site, never on the live site first. Tick each line and write what you saw in the Result column. Anything that fails is a bug to fix, or a line to add to the install notes.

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
| [ ] | **Open question:** when the login works but the folder cannot be written, does Sailwave show anything? | |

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

## 9. Seasons

| | Item | Result |
|---|---|---|
| [ ] | Current season is public to a visitor | |
| [ ] | After a later season is published, the earlier season asks a visitor to log in and opens for a member | |

## 10. Automatic posting (only after everything above passes)

| | Item | Result |
|---|---|---|
| [ ] | Turn it on. A clean FTP file for a matched regatta goes live by itself and the "posted automatically" email arrives | |
| [ ] | Final to provisional and fewer races both wait, and the email says why | |
| [ ] | A confirming user who is not a Super User cannot change the option | |
| [ ] | Turn it back off unless the club has decided to keep it on | |

## 11. Second PC, from the checklist alone

| | Item | Result |
|---|---|---|
| [ ] | Someone who has not done it follows [ftp-setup.md](ftp-setup.md) and [scorer-checklist.md](scorer-checklist.md), with no help, on another PC | |
| [ ] | Note every point where they hesitated or asked a question, and fix the document | |

## 12. Clean up

| | Item | Result |
|---|---|---|
| [ ] | Remove the test FTP account and inbox if they are not wanted | |
| [ ] | Delete test regattas and uploads from the development site | |
| [ ] | Nothing from this session (names, paths, files, passwords) is in the repository | |
| [ ] | Failures turned into issues or fixes; the install notes updated for anything guessed | |

## Done when

Every line is ticked or has a note that says why it does not apply, and the open question in section 6 has an answer.
