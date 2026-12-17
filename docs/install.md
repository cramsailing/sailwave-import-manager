# Install and set up

For the person who looks after the website. Needs Joomla 6 and PHP 8.3 or newer. Try it on a development copy of the site first.

## 1. Install

1. Download `pkg_sailwaveimport-<version>.zip` from the release page.
2. In Joomla: **System → Install → Extensions**, upload the zip. One package installs the component and the pickup plugin.
3. A first install switches the plugin on and adds one scheduled task, "Sailwave inbox pickup", every five minutes (**System → Scheduled Tasks**). An upgrade leaves both as you had them.

## 2. Make the inbox

The inbox is a folder **outside the website's public folder** that the web server can read and write and the FTP accounts can write to. Inside it, make one sub-folder per sender (for example `scoring`). The sub-folder name appears in the waiting list and in emails.

- Make one FTP account per sender, with its home folder set to its own sub-folder, so it can see nothing else.
- **Check the account's Directory before you save it.** Some control panels pre-fill the new account's folder with the website's public folder. A file sent to such an account lands inside the web root, where anyone can fetch it by address, and the pickup never sees it. The Directory must be the sender's sub-folder of the inbox, outside the public folder. On cPanel the Directory of an existing account cannot be edited on screen; from a shell as the cPanel user run `uapi Ftp set_homedir user='<ftp account>' homedir=<path relative to your home>/`.
- Use explicit FTPS if your host offers it. See [Send results from Sailwave to the website](ftp-setup.md).
- The pickup keeps files it has taken in a hidden `.taken` folder in the inbox root, which no sender can see.

## 3. Options

**Components → Sailwave Import Manager → Options**.

| Option | What it does | Default |
|---|---|---|
| Inbox folder | Full path of the inbox. Refused if it is inside the website folder. Empty means the pickup does nothing. | empty |
| Wait before pickup | A file changed this recently is left for the next run, because it may still be arriving. | 60 s |
| Wait between checks by hand | How often anyone on the site may press **Check for new files now** on Post Results. | 30 s |
| Largest file | Bigger files are rejected. A typical results file is under 200 KB. | 2048 KB |
| Keep unconfirmed and rejected files | Waiting and rejected files, and files in `.taken`, are deleted after this long. Live and replaced versions are never deleted by this. | 30 days |
| Post automatically | **No**: every file waits for a person. **Yes**: an FTP file goes live by itself only if every check passes and it matches a regatta. Only users who may change options can change this. | No |
| Versions kept per regatta | Older versions beyond this are removed. | 5 |
| Recent on Post Results | Under **On the site**, regattas held or posted within this many days are listed under **Recent**. Older ones are folded under **Earlier this season**. | 21 days |
| Keep a replaced regatta in view | After results are replaced, the regatta stays under **Needs a look** this long, while the old version may still need putting back. Taken-down and provisional results stay there until final results are posted. | 7 days |
| Upload form limit | Files one person may send through the form per hour. | 10 |
| Send to user groups / Also send to | Who gets the emails. Addresses are de-duplicated. | nobody |
| Current season | Leave at 0 to follow the newest published season. | 0 |
| Access for earlier seasons | Joomla access level needed to see seasons before the current one. | Registered |
| Who may search | Joomla access level needed to search. Visitors who are not signed in can never search. | Registered |
| Use the full screen width below | On screens narrower than this many pixels, results fill the screen width instead of the template's content column. 0 turns this off. | 1200 |
| Keep rank and skipper in view | These columns stay on screen when a wide table is scrolled sideways (Results and Results V2). | Yes |
| Accent colour | Colour of buttons and highlights on the component's own pages. | `#1d5fa8` |
| Permissions tab | **Post** lets a group confirm, publish, use the upload form, put the last version back and take live results down. **Manage** also restores older versions and deletes stored files for good. Give these to the officers who confirm results. | nobody |

Nothing is sent and nothing is public until you set recipients and permissions.

## 4. Regattas

**Components → Sailwave Import Manager → Regattas**. For each regatta set the season, name, date and a short address word. The address becomes fixed once a file has been posted, so links never change. **Type the address word yourself, without the year** (`tawas`, not `tawas-2026`): the season is already part of the address, and a word left empty is built from the name, year and all. The same word can be used again each season. Fill **match text** with a word from the event or venue name that appears in the Sailwave file. A file matches when its event or venue contains that text. If two regattas could match, the file waits unassigned and the person confirming chooses.

## 5. Menu items

Create these menu items (any menu) so the pages have friendly addresses and the right access:

- **Results**: the list of seasons and regattas. Public.
- **Post Results**: the waiting list and publish screen. Set its access to the groups that may post.
- **Upload results file**: the upload form. Same access.
- **Search results** (optional): the search page on its own. Set its access to match **Who may search**. The results pages show a search box without it.

**Show the site's main menu on these pages.** Many templates show a menu module only on the pages it is assigned to. A new menu item is not on that list, so its page appears without the main menu. In *Content > Site Modules*, open the main menu module, go to *Menu Assignment*, and add the new menu items (or choose "On all pages"). Check each new page afterwards.

## 6. Make the pickup prompt

The Joomla scheduler runs when pages are visited, so on a quiet site an arrival email can be late. Where the host allows cron (most do), add a cron job as well. In the task list note the task's ID, then:

```
*/5 * * * *  php /path/to/joomla/cli/joomla.php scheduler:run --id=<task id> --live-site=https://www.example.org
```

**`--live-site` is needed.** From the command line Joomla does not know the site's address, so without it the links in emails are wrong. If the host's cron uses a different PHP, give the full path to PHP 8.3 or newer.

## 7. Check it works

1. Put a Sailwave file in a sender folder. Within a few minutes it appears under **Post Results** and an email goes out.
2. Open it, check the summary and preview, publish. The regatta's page now shows it.
3. Send the same file again: nothing new appears.
4. Only then consider turning on **Post automatically**.

## Upgrading

Back up first. Options, regattas and stored files are kept.

From 0.6.0, Joomla offers new versions under **System → Update → Extensions** (press **Check for Updates** to look at once). Nothing is installed until you choose it. The site reads the list of versions from this project on `raw.githubusercontent.com` and downloads the zip from its release page on GitHub.

From 0.5.0 or earlier, or on a site that cannot reach GitHub, download the new zip from the release page and install it over the old one, the same way as in step 1.

## Seasons

The current season is public. When a later season is published, the older one becomes visible only to the access level in the options, with no action needed. Set **Current season** only to override that.

To post results for an earlier season, add its regattas with that season, then upload or send the file as usual; **Current season** can stay as it is. A file with a year in its event or venue name is matched only to a regatta of that year. A file without one is matched only to the current season and later, so choose the regatta when you check it. An earlier regatta stays listed on Post Results for a few weeks after it is posted or taken down.

## Importing older results

**Components → Sailwave Import Manager → Import older results** posts many earlier results at once. Make a zip holding one `.csv` list and the results files. The list needs these columns (others are ignored):

```
season,name,date,file
2019,Harbour Cup,2019-07-12,2019-harbour-cup.html
```

Press **Check only** first, then **Import**. A line is left out when its file is already stored or its regatta already has results, and nothing is imported while any line has an error. **Undo this import** removes the files it posted and the regattas it created. It needs the **Manage** permission (see Options), and sends no email.

## Search

Signed-in members (see **Who may search**) get a search box on the results pages. It looks at regatta names and at the text of the live results, such as boat names, sail numbers and sailors, and only in seasons the person may view. Waiting, replaced, rejected and taken-down files are never searched. Files posted before 0.5.0 are prepared for searching 200 at a time, on the first searches after the upgrade.

## Security notes

- An uploaded file is never run and never placed in the website folder. It is stored in the database and shown only inside a sandboxed frame, so its scripts cannot touch the site or its cookies.
- A site that adds its own `Content-Security-Policy` header (for example through Joomla's HTTP Headers plugin) applies it to the results file as well. If Sailwave's highlight colours stop working, allow the CDN script host it uses, or leave the results address out of that policy.
