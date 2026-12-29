# Publishing GudCal to wordpress.org

This file is for Tim. Do **not** submit the plugin until you have walked through Plugin Check on a current WordPress, added screenshots, and confirmed the wordpress.org username in `readme.txt`.

This repository must not be pushed to wordpress.org SVN by CI. There is no SVN publish job on purpose.

## Licence

Keep the MIT `LICENSE` file in git. For the directory:

- Plugin header: `License: GPLv2 or later`
- `readme.txt`: `License: GPLv2 or later` and `License URI: https://www.gnu.org/licenses/gpl-2.0.html`

MIT is GPL-compatible. wordpress.org needs the GPLv2-or-later header; the MIT file can stay in the GitHub repo. If the plugin review team asks you to ship a `license.txt` that is the GPL text, copy GPL-2.0 into the zip and leave MIT in git, or dual-ship both files.

## Before you submit

1. Set `Contributors:` in `readme.txt` to your wordpress.org username (replace `gudlab` if that is not the account).
2. Bump `Tested up to` to the current WordPress major.
3. Add PNG screenshots (`screenshot-1.png` …) matching the Screenshots section. Directory assets (banner, icons) go in SVN `/assets`, not in trunk.
4. Run Plugin Check on a WordPress 6.3+ site with the plugin folder named `gudcal`:

   ```sh
   wp plugin install plugin-check --activate
   wp plugin check gudcal
   ```

   Or rely on the GitHub Actions `plugin-check` job.
5. Build the zip: `./bin/build-zip`. Upload that zip in the directory submission form the first time.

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
