# Local development

Needs Docker. Nothing here touches a real site.

```sh
./scripts/build.sh      # build build/pkg_sailwaveimport.zip
./dev/up.sh             # start Joomla 6, MariaDB, mail catcher (first run takes a minute)
./dev/install.sh        # install or upgrade the package into the local Joomla
./scripts/test.sh       # PHPUnit, run in Docker
./dev/smoke-step1.sh    # functional checks against the local site (creates test data there)
./dev/down.sh           # stop and wipe the local site
```

- Site http://localhost:8080/ , admin http://localhost:8080/administrator/ (user `devadmin`; throwaway password set in `docker-compose.yml`, override with `DEV_ADMIN_PASSWORD`).
- Mail caught at http://localhost:8025/ .
- `dev/inbox/` is mounted in the container at `/var/sailwave-inbox`. Use that path as the inbox option and drop test files there.
- The task plugin installs disabled. Enable it in Extensions > Plugins for testing the scheduler.
- After installing a new plugin or namespace, delete `administrator/cache/autoload_psr4.php` in the container if a class is reported as not found.
- The SQL install script runs only on a fresh install. After changing it, run `./dev/down.sh`, `./dev/up.sh`, `./scripts/build.sh`, `./dev/install.sh`.
- `dev/set_option.py` saves the options screen the way a browser does; a hand-built POST without the permission fields fails with a generic error.
