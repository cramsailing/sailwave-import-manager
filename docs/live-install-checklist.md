# Live site install checklist

A tick-box order of work for putting Sailwave Import Manager on a live Joomla site for the first time. Details of each step are in [Install and set up](install.md). Do the whole list on a development copy first, and keep your own site's names, paths and passwords in a private note, not here.

**Needs:** Joomla 6, PHP 8.3 or newer, a Super User login, a way to make the inbox folder outside the public folder, and the release zip `pkg_sailwaveimport-<version>.zip` (check its `.sha256` file).

## Before the day

- [ ] The same steps have been done on a development copy and the [test checklist](club-test-checklist.md) has passed there.
- [ ] Decide who may **post** (confirm, publish, use the upload form) and who may **manage** (also restore older versions).
- [ ] Decide who gets the "results are waiting" emails (user groups, extra addresses).
- [ ] List the season's regattas: name, last day of the event, a short address word, and a word from the event name that Sailwave puts in its file (for example `Tawas` for "CRAM Tawas 2026").
- [ ] Tell the scorers the date, and that their Sailwave FTP settings and publish steps change. Send them [Send results from Sailwave to the website](ftp-setup.md).
- [ ] Choose a quiet time, not a race weekend.

## Back up

- [ ] Full backup of the site files and the database. Know how to restore it.
- [ ] Note what the old results importer leaves behind: its menu items, articles or pages that hold past results, and any scheduled jobs. Do not delete past results.

## Install

- [ ] If an earlier results importer is installed, switch it off first so the two cannot both act on a file. Uninstall it only once the new one is working and past results are safe.
- [ ] **System → Install → Extensions**: upload the zip. It installs the component and the pickup plugin.
- [ ] **System → Scheduled Tasks**: "Sailwave inbox pickup" exists and is enabled. Note its **ID**.
- [ ] **System → Plugins**: the Sailwave task plugin is enabled.

## Inbox and FTP

- [ ] Make the inbox folder **outside** the public folder, writable by the web server. Make one sub-folder per sender.
- [ ] Make one FTP account per sender with its home folder set to that sender's sub-folder. **Check the account's Directory before saving**: it must not be the public folder.
- [ ] Use explicit FTPS if the host offers it. Note the port Sailwave will need (the host's port plus 10000; scorers must not leave the Port box empty, which sends the password unencrypted).
- [ ] Test the account with an FTP client: it can write to its folder and sees nothing else.

## Options

**Components → Sailwave Import Manager → Options**

- [ ] **Inbox folder**: the full path. It is refused if inside the website folder.
- [ ] **Send to user groups / Also send to**: the arrival email recipients.
- [ ] **Permissions tab**: give **Post** and **Manage** to the right groups.
- [ ] **Each scorer** is in a group that has **Post**, and can log in and open Post Results.
- [ ] **Each scorer** gets the arrival email (a recipient group they are in, or an address that reaches them).
- [ ] **Post automatically**: leave on **No** for now.
- [ ] Other options as you like: size limit, retention, versions kept, current season, access to earlier seasons, who may search, display (accent colour, full width below, frozen columns).
- [ ] Mail: Send Mail is on in Global Configuration and the test email from there arrives.

## Regattas

**Components → Sailwave Import Manager → Regattas**

- [ ] Add each regatta of the season: season, name, date, address word (without the year), match text, published.
- [ ] Check that no two regattas' match texts could match the same file.

## Menu items

- [ ] **Results** (list of seasons and regattas): public.
- [ ] **Post Results**: access limited to the groups that may post.
- [ ] **Upload results file**: same access.
- [ ] Optional: **Search results**, with access matching **Who may search**.
- [ ] Open the main menu module, **Menu Assignment**, and add the new menu items, or the pages appear without the main menu.
- [ ] Point the schedule page's results buttons at each regatta's address.

## Make the pickup prompt

- [ ] Add the cron job (the task ID from above, full path to PHP 8.3 or newer, and **`--live-site`** with the real site address):

  ```
  */5 * * * *  php /path/to/joomla/cli/joomla.php scheduler:run --id=<task id> --live-site=https://www.example.org
  ```

## Smoke test

Use a real or sample Sailwave file, and the real FTP account.

- [ ] Publish from Sailwave to the FTP account. Sailwave says "Page uploaded".
- [ ] Within a few minutes the arrival email arrives and its links go to the live site.
- [ ] The file is under **Waiting for you** on Post Results, flagged and matched to the right regatta.
- [ ] Open it, read the summary and preview, publish. The regatta's results page shows it, with the main menu, on a phone as well as a computer.
- [ ] Send the same file again: nothing new appears.
- [ ] Log in as someone without posting rights: they cannot open Post Results.
- [ ] Put the old version back, then publish the right one again.
- [ ] As an ordinary member, search for a name from the file and find the regatta. Signed out, there is no search box.
- [ ] Remove any test versions, or leave only what you want public.

## After going live

- [ ] Upgrades are offered under **System → Update → Extensions**. Try each on the development copy first.
- [ ] Tell the scorers and officers it is on. Give them the Post Results address.
- [ ] Watch the first one or two regattas with **Post automatically** still off.
- [ ] Only when the club trusts the process, consider switching automatic posting on.
- [ ] Remove the old importer's menu items and extension once past results are safely kept.

## If something goes wrong

- Results not appearing: check that the cron line and the scheduled task are running, and the inbox path in Options.
- Wrong links in emails: the cron line is missing `--live-site`.
- Must undo it all: switch the scheduled task and plugin off, unpublish the menu items, and restore the backup if needed. Stored results stay in the database until you uninstall the component.
