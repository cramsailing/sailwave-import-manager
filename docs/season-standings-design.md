# Season standings (design, built in 0.7.0)

Show a season's overall standings on that season's results page.

## Summary

A season standings page is a new kind of entry beside regattas. It has the same address, upload, preview, publish, undo and access rules. It is listed in its own block and is not treated as a regatta.

The component shows the standings it is given. It does not calculate them: clubs differ on scoring, discards and credit for race committee work, and competitors' names vary between files.

## Yearly workflow

Standings change about once a year, when the season ends. The person who keeps the scores can post them with no conversion tool:

1. In the spreadsheet, put the final standings on their own sheet and save that sheet as CSV.
2. On the site, open the upload form, choose "Season standings" for that year, and choose the CSV file.
3. Check the preview and publish. To correct a mistake, upload a new file; "Put the old one back" also works.

Once a year, before step 2, someone with manage permission adds the standings entry for the season.

## CSV files

Accepted for standings entries only. The file is stored as uploaded, and the page is built from it when served, in the same sandboxed frame.

- A blank line starts a new table (for example, one per fleet).
- A line with only one filled cell is a heading for the table that follows.
- The first other line of a table holds the column titles.
- Columns that are empty in a whole table are dropped.
- Every cell is shown as text. Nothing in it is treated as HTML or a formula.
- UTF-8 or Windows-1252, comma or semicolon, as for the bulk import list.

The preview is the check that the right sheet was saved: only what is in the file is published.

## Data

One new column on `#__sailwaveimport_regattas`, added by `updates/mysql/0.7.0.sql` and to the install script:

```sql
ALTER TABLE `#__sailwaveimport_regattas` ADD COLUMN `kind` varchar(12) NOT NULL DEFAULT 'regatta' AFTER `season`;
```

Values are `regatta` and `standings`. Existing rows become `regatta`. Uploads are unchanged.

A season may have several standings entries (for example one per fleet, or one combined). The date is required, as now, and means "standings as of". The address is `<menu item>/<season>/<address word>` as for a regatta, so the router does not change.

## Admin

- Regatta edit form: a **Type** list, "Regatta" (default) or "Season standings". Like the season and address word, it is fixed once a file has been posted.
- Match text is hidden for standings.
- Regattas list: a Type column and filter.

## Public pages

On the current and earlier season pages:

- A **Season standings** block above the regatta list: name, "as of" date, link. Omitted when the season has none. An entry with nothing posted shows the usual "Nothing posted" label.
- The "results posted for N of M regattas" line counts regattas only.
- The entry's own page is the regatta page as it is, with "as of" before the date.

Two season lists need different rules:

| Use | Counts |
|---|---|
| Working out the current season | regattas only, so that adding standings cannot roll the season over |
| Past season links | any published entry, so that a season with only standings is still reachable |

## Checks

Today a file that does not look like Sailwave output is rejected. Standings usually come from a spreadsheet, so for a standings entry:

| Check | Standings |
|---|---|
| Empty, too large | Rejected, as now |
| Neither HTML nor readable CSV with at least one table | Rejected |
| Looks like Sailwave output | Not required |
| CSV | Only the size and table checks apply |
| Unusual content or script hosts, saved web page | Warning, as now |
| Event name, year, "final or provisional", race count | Skipped |
| File is a Sailwave regatta results file (has race tables) | Warning: probably the wrong entry |

The Sailwave test catches wrong files; it is not what protects the site. Standings are served in the same sandboxed frame as results, and only people who may publish can post them.

## How standings arrive

| Route | Behaviour |
|---|---|
| Upload form | Choose the standings entry, then a CSV or HTML file. Preview and publish as now. This is the normal route. |
| Bulk import | An optional `type` column in the list, `regatta` or `standings`. Blank or missing means `regatta`. |
| FTP inbox | No change. A file is never matched to a standings entry and never posted to one automatically. A Sailwave series file can be moved to one by hand on Post Results. |

An HTML file must be a single, self-contained page. It is meant for bringing in older years in bulk; converting a club's old records into such pages is site-specific and stays outside this repository.

## Code to change

| Area | Change |
|---|---|
| `forms/regatta.xml`, `filter_regattas.xml`, `RegattaTable`, `RegattasModel`, list template | Type field, lock and filter |
| `UploadStore` | Return `kind`; the two season lists above |
| `UploadService` | Leave standings out of match candidates; pass the kind to the checks; no automatic posting; check a chosen standings entry even when the file is not Sailwave |
| `CheckRunner`, `CheckOptions` | A standings mode, as in the table above |
| New CSV table reader and page builder; upload form, file serving and preview | Accept, check and show CSV for standings |
| `BulkList`, `BulkImport` | Optional `type` column |
| Season, results, regatta, post and review templates | Separate block and wording; group standings apart in the "where does this go" list |
| Language files, README, scorer checklist, changelog | Wording |

`BulkImport` currently names no type on insert or match. It must set it, and must not attach a regatta file to a standings entry with the same address word.

## Tests

- Checks: a plain HTML table is accepted for standings and rejected for a regatta; a Sailwave regatta file on a standings entry warns.
- CSV: several tables, headings, empty columns, quoted commas, both encodings, and markup in a cell shown as text.
- Bulk list: with and without the `type` column.
- Season rule: a standings entry in a later season does not change the current season.
- On a development site: upgrade from 0.6.0; post, replace and undo standings; signed-out view of an earlier season; a season with no standings looks as before.

## Not included

- Calculating points from the stored results.
- Sorting or filtering standings on the site.
- Reading Excel files directly.
