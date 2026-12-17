# Local development

Needs Docker. Nothing here touches a real site.

```sh
./scripts/build.sh      # build build/pkg_sailwaveimport.zip
./dev/up.sh             # start Joomla 6, MariaDB, mail catcher (first run takes a minute)
./dev/install.sh        # install or upgrade the package into the local Joomla
./scripts/release.sh    # versioned zip, checksum and the entry in updates/ (see below)
./scripts/test.sh       # PHPUnit in Docker on PHP 8.3 (add 8.5 to try another version)
./dev/seed-fixtures.sh  # load the synthetic fixtures as posted results
./dev/smoke-step1.sh    # functional checks against the local site (creates test data there)
./dev/smoke-step3.sh    # public pages and the sandboxed file endpoint
./dev/smoke-step4.sh    # posting flow as non-administrator accounts
./dev/smoke-step5.sh    # inbox pickup and emails (uses dev/inbox and the mail catcher)
./dev/smoke-step6.sh    # automatic posting and holds
./dev/smoke-takedown.sh # take down, put back and delete (issue #4)
./dev/smoke-checknow.sh # Check for new files now on Post Results (issue #3)
./dev/smoke-search.sh   # member search: who may search, what is found
./dev/smoke-import.sh    # bulk import of older results: check, import, undo
./dev/down.sh           # stop and wipe the local site
```

- Site http://localhost:8080/ , admin http://localhost:8080/administrator/ (user `devadmin`; throwaway password set in `docker-compose.yml`, override with `DEV_ADMIN_PASSWORD`).
- Mail caught at http://localhost:8025/ .
- `dev/inbox/` is mounted in the container at `/var/sailwave-inbox`. Use that path as the inbox option and drop test files there.
- A first install switches the task plugin on and adds its scheduled task; an upgrade leaves both as they were.
- After installing a new plugin or namespace, delete `administrator/cache/autoload_psr4.php` in the container if a class is reported as not found.
- The SQL install script runs only on a fresh install. After changing it, run `./dev/down.sh`, `./dev/up.sh`, `./scripts/build.sh`, `./dev/install.sh`.
- `dev/set_option.py` saves the options screen the way a browser does; a hand-built POST without the permission fields fails with a generic error.
- The smoke scripts set the component's permission rules for what they test, so run one at a time and expect the last one run to leave its rules behind.
- **Some smoke scripts delete data they did not create** ([#24](https://github.com/cramsailing/sailwave-import-manager/issues/24)), including results imported by hand. Run them only on a site whose contents you can lose.

## Releasing

1. Set the version in the three manifests and `media/joomla.asset.json`, add to `CHANGELOG.md`, merge.
2. On `main`, run `./scripts/release.sh`.
3. Publish that zip and its `.sha256` as GitHub release `v<version>`. Do not rebuild: a new zip has a new checksum.
4. Merge the new entry in `updates/pkg_sailwaveimport.xml`. Sites are offered the version from then on.
