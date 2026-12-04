# Changelog

## 0.1.1 (unreleased)

- Phone: the framed results page no longer scrolls sideways on its own. The frame is sized to the table's right edge plus the page margin, and scrolling inside the frame is switched off, so one swipe moves the outer box.
- Phone: new option "Use the full screen width below (pixels)", default 1200, so results fill the screen (with a small margin) instead of the site template's narrow content column, on phones and tablets. 0 turns it off.
- Wide tables: the rank and skipper columns stay in view while the table scrolls sideways (option "Keep rank and skipper in view", on by default).
- Public pages restyled: the season list shows each regatta with its date, fleets, entries and Final or Provisional; a regatta page has a heading with status, posting time, a link back to the list and a "Full Screen" button.
- The results list links to past seasons, and a past season links back to the current one.
- Fixed: regatta dates showed a day early on sites west of UTC.

## 0.1.0 (unreleased)

First version.

- Upload form, FTP inbox pickup (Joomla scheduler task or cron) and the Post Results screen.
- Checks on every file: Sailwave output, size, regatta match, fewer races, final turning provisional.
- Files stored unchanged and shown in a sandboxed frame; fixed address per regatta.
- Publish, replace and put the old one back; versions kept per regatta.
- Emails for arrival, rejection and posting.
- Optional automatic posting of clean FTP files.
- Current season public; earlier seasons need a configured access level.
