# GudCal for WordPress

WordPress plugin that embeds [GudCal](https://www.gudcal.com) booking pages. Calendars and bookings stay on hosted GudCal; this plugin prints markup and optionally reads your account from PHP.

Requires WordPress 6.3+ and PHP 7.4+.

## Licence

The plugin is **GPLv2 or later**. That is what the plugin header, `readme.txt`, and `license.txt` say.

This GitHub repository also keeps an **MIT** `LICENSE` file (MIT is GPL-compatible). `./bin/build-zip` puts `license.txt` (GPL) in the installable zip and leaves the MIT file out, so wordpress.org review sees one licence.

## Features

- Settings → GudCal: default username, optional API key (masked, autoload off), Test connection
- Gutenberg block `gudcal/booking` (inline, popup, or floating)
- Shortcode `[gudcal]`
- Optional dashboard widget: upcoming bookings (read-only, `manage_options`)
- Uninstall removes options and `gudcal_*` transients

The hosted script `https://www.gudcal.com/embed.js` is enqueued only on pages that use the block or shortcode.

## Local development

```sh
npm install
npm run build
composer install
composer test
composer phpcs
```

[wp-env](https://developer.wordpress.org/block-editor/reference-guides/packages/packages-env/) (Docker):

```sh
npm install
npx wp-env start
```

WP admin: `http://localhost:8888/wp-admin` (user `admin`, password `password`). Copy this directory into the env as a plugin, or rely on `.wp-env.json` which maps `.` as a plugin.

```sh
npx wp-env run cli wp plugin activate gudcal
```

Build an installable zip:

```sh
chmod +x bin/build-zip
./bin/build-zip
# dist/gudcal-1.0.0.zip
```

## Shortcode

```
[gudcal username="jane" event="intro-call" mode="inline" theme="auto" brand_color="#0069FF"]
```

`mode` is `inline`, `popup`, or `floating`.

## API (optional)

Server-side only, always `https://www.gudcal.com/api/v1` (never the apex host). Bearer token. v1 usage in this plugin is GET-only: `/me`, `/event-types`, `/bookings`. Keys are unscoped; the settings screen warns about that.

## Out of scope (v1)

Webhooks, creating or cancelling bookings from WordPress, self-hosted GudCal URL settings in the UI.
