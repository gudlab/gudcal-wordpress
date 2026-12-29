# Publishing GudCal to wordpress.org

This file is for Tim. Do **not** submit the plugin until the checklist below is done.

This repository must not be pushed to wordpress.org SVN by CI. There is no SVN publish job on purpose.

## Licence

- Plugin header and `readme.txt`: `License: GPLv2 or later`
- Directory zip: `license.txt` (GNU GPL v2 text). Built by `./bin/build-zip`.
- GitHub only: MIT `LICENSE` (GPL-compatible). `.distignore` keeps it out of the zip so the uploaded plugin has one licence file.

## Pre-submit checklist

Do these on the **zip**, not on a git checkout of this repo.

1. Set `Contributors:` in `readme.txt` to Tim's wordpress.org username (replace `gudlab` if that is not the account). Confirm the profile exists at `https://profiles.wordpress.org/<username>/`.
2. Add three PNGs that match the Screenshots section: `screenshot-1.png`, `screenshot-2.png`, `screenshot-3.png` in the plugin root (they must be in the zip; `.distignore` currently excludes the `screenshots/` folder).
3. Bump `Tested up to` in `readme.txt` to the current WordPress major you have actually run.
4. Build the zip, then run Plugin Check on **that zip's contents**, not the GitHub folder:

   ```sh
   ./bin/build-zip
   # unzip dist/gudcal-1.0.0.zip into a folder named gudcal under wp-content/plugins/
   wp plugin install plugin-check --activate
   wp plugin check gudcal --slug=gudcal
   ```

   A raw git checkout includes `.gitignore`, tests, `phpcs.xml.dist`, and other hidden/dev files. Plugin Check will fail on those. CI uses the same excludes as the zip; still upload `dist/gudcal-1.0.0.zip`, never the repo tree.

5. Confirm `license.txt` is in the zip and `LICENSE` (MIT) is not.

## First submission (web, not SVN)

1. Log in at [wordpress.org](https://wordpress.org).
2. Open [Add your plugin](https://wordpress.org/plugins/developers/add/).
3. Upload `dist/gudcal-1.0.0.zip`.
4. Wait for the manual review. Reply to emails from `plugins@wordpress.org`.
5. Do not open an SVN commit until they approve the slug.

## After approval (SVN)

The host is `https://plugins.svn.wordpress.org/gudcal/` (slug may differ if `gudcal` is taken).

```sh
svn checkout https://plugins.svn.wordpress.org/gudcal/ gudcal-svn
# Copy zip contents into trunk/
cd gudcal-svn
svn add trunk --force
svn ci -m "Initial 1.0.0"
svn cp trunk tags/1.0.0
svn ci -m "Tag 1.0.0"
```

Put `banner-772x250.png`, `banner-1544x500.png`, `icon-128x128.png`, `icon-256x256.png`, and screenshots in `/assets`.

Later releases: bump `Version` in `gudcal.php` and `Stable tag` in `readme.txt`, copy trunk to `tags/x.y.z`, commit. Never point `Stable tag` at `trunk` for a directory listing.

## What this plugin already discloses

`readme.txt` has an **External services** section for `embed.js` and `https://www.gudcal.com/api/v1`, with links to:

- https://www.gudcal.com/terms
- https://www.gudcal.com/privacy

Those URLs were live when v1 was written (December 2026).

## Do not

- Do not grant CI an SVN password.
- Do not commit the wordpress.org password anywhere.
- Do not mark the plugin as tested against a WordPress version you have not run.
