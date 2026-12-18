# Changelog

## 0.7.0

- **Season standings.** A new type of entry, listed above a season's regattas. Upload the standings sheet saved as CSV (or a web page), check the preview and publish, as for results. A blank line in the CSV starts a new table, and a line with one filled cell is its heading. Tables sit side by side on a wide screen and stack on a narrow one.
- Standings do not count towards "results posted for N of M regattas", and adding them does not change the current season. A file from the FTP inbox is never matched or posted to them.
- **Import older results** takes an optional `type` column.
- The database gains one column; Joomla adds it on upgrade.

## 0.6.0

- Joomla now offers new versions under **System → Update → Extensions**. Install 0.6.0 by hand once; later versions are offered from then on.

## 0.5.0

- **Search** for signed-in members: regatta names and the text of the posted results, with the matching lines shown. New option **Who may search** (default Registered) and a **Search results** menu item type.
- Fixed: regatta names in the results list are left-aligned on phones.

## 0.4.1

- Results saved by Sailwave 1.x and 2.0 are now accepted.
- Fixed: **Import older results** showed a code instead of the reason when it rejected a file.

## 0.4.0

- **Import older results** (in the administrator): upload a zip of results files with a list of season, name and date. **Check only** shows what would happen; **Import** creates the regattas and posts the files; **Undo this import** removes them again.

## 0.3.0

- Results for earlier seasons can be posted without changing the **Current season** option: the regatta lists on the upload and check pages offer every season.
- A file with a year in its event or venue name is matched only to a regatta of that season. Choosing a regatta of another year gives a warning, and such a file is never posted automatically.
- The Regatta Results list shows the number of races sailed, after the date, fleets and entries.
- **Take down** live results from Post Results, for a wrong first post that has no earlier version to put back. The file is kept, can be put back, and is not posted again if the same file is sent again.
- **Delete for good** a stored version that is not live, for people with the manage permission.
- Both ask for a confirmation tick, send an email and are recorded in the component log.
- **Check for new files now** on Post Results runs the inbox pickup at once, for people who may post, instead of waiting for the next scheduled run. A file sent in the last minute is still left until it has finished arriving, and the page says when to check again. It never runs alongside a scheduled run, and it can be used once every 30 seconds for the whole site (option **Wait between checks by hand**).
- The Take down and Delete for good buttons have an outline so they are easy to find, their panels are evenly spaced, and the file's page now says what the file is (live, an earlier version, taken down or not posted).
- The Check for new files now and Upload a file buttons on Post Results have a light blue fill so they are easier to see.
- **On the site** on Post Results is grouped by what may need doing: **Needs a look** (taken down, provisional, or just replaced), **Recent**, and the next two regattas **Coming up**. The rest of the season is folded away, newest first, and earlier seasons are links. Each regatta lists its three newest earlier versions, with the rest behind **Show all**. Options **Recent on Post Results** (21 days) and **Keep a replaced regatta in view** (7 days).

## 0.2.0 (2026-12-04, pre-release)

First published version.

- Upload form, FTP inbox pickup (Joomla scheduler task or cron) and the Post Results screen.
- Checks on every file: Sailwave output, size, regatta match, fewer races, older than the live version, final turning provisional.
- Files stored unchanged and shown in a sandboxed frame; a fixed address per regatta.
- Publish, replace and put the old one back; versions kept per regatta.
- Emails for arrival, rejection and posting.
- Optional automatic posting of clean FTP files.
- Public season list with date, fleets, entries and Final or Provisional; links to past seasons.
- Current season public; earlier seasons need a configured access level.
- Phones and tablets: results use the screen width, and the rank and skipper columns stay in view while a wide table scrolls.
- Scorer's instructions in short, plain steps.

### Known limits

- A wide results table cannot be zoomed out to show every column at once on a phone.
- Results from before this system are not imported.
- There is no update server: upgrade by installing the new zip over the old one.
