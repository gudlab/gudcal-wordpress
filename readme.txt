=== GudCal ===
Contributors: gudlab
Donate link: https://www.gudcal.com
Tags: booking, calendar, scheduling, appointments, embed
Requires at least: 6.3
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Embed GudCal booking pages with a block or shortcode. Optional API key for event types and upcoming bookings.

== Description ==

GudCal is a scheduling product (a Calendly-style booking page). This plugin is a thin WordPress connector. Calendars, availability, and bookings stay on hosted GudCal at [gudcal.com](https://www.gudcal.com). The plugin only prints embed markup and, if you choose, reads your account from PHP.

= Embeds (no API key) =

* Gutenberg block `GudCal Booking` (`gudcal/booking`)
* Shortcode `[gudcal]`
* Modes: inline calendar, popup button, floating button
* Theme: auto, light, or dark
* Optional brand colour and “hide details” for the inline calendar

The plugin loads `https://www.gudcal.com/embed.js` only on pages that use the block or shortcode.

= Optional API key =

If you store a GudCal API key (Settings → GudCal):

* The block editor can list your event types in a dropdown
* A dashboard widget lists upcoming bookings (read-only)

Keys are unscoped full-access credentials. This plugin only sends GET requests (`/me`, `/event-types`, `/bookings`). The key is stored with autoload off, masked in the admin UI, and never printed in HTML or editor JavaScript.

= Shortcode =

`[gudcal username="jane" event="intro-call" mode="inline" theme="auto" brand_color="#0069FF" hide_details="0" button_text="Book a meeting"]`

Modes: `inline`, `popup`, `floating`.

== Installation ==

1. Upload the `gudcal` folder to `/wp-content/plugins/`, or install the zip from Plugins → Add New → Upload Plugin.
2. Activate GudCal.
3. Open Settings → GudCal and set your GudCal username (for example `jane`).
4. Add the GudCal Booking block to a page, or the `[gudcal]` shortcode.
5. Optional: paste an API key from GudCal Dashboard → Settings → API Keys, then use Test connection.

Building from git: `npm install && npm run build`. Built block assets live in `build/`. `bin/build-zip` writes an installable zip.

== Frequently Asked Questions ==

= Do I need an API key? =

No. Embeds work with only a username and event slug. The key is for the event-type dropdown in the editor and the upcoming-bookings dashboard widget.

= Why does the settings page warn that keys are full-access? =

GudCal v1 keys are unscoped. This plugin only reads data, but the same key could change your GudCal account if it leaked. Store a key only on a WordPress site you trust.

= Does the plugin track visitors? =

No. The plugin does not add analytics, pixels, or telemetry. The hosted embed script and booking iframe run on GudCal, which processes booking form fields when a guest books.

= Which host does the plugin call? =

Always `www.gudcal.com`. The apex host (`gudcal.com`) 307-redirects; following that redirect would drop `Authorization` on API calls.

= Can I pre-fill guest name and email? =

Yes, on the shortcode: `name`, `email`, and `notes` attributes. The embed script passes them to GudCal as `prefill`.

= Are webhooks or write APIs included? =

No. v1 does not create, update, or cancel bookings from WordPress, and it does not register webhooks.

== External services ==

This plugin connects to GudCal (`https://www.gudcal.com`) to show booking calendars and, if you save an API key, to read your profile, event types, and bookings.

= Embed script =

Pages that include a GudCal block or shortcode enqueue `https://www.gudcal.com/embed.js`. That script draws the booking UI in an iframe on `www.gudcal.com`. Names, emails, notes, and other booking fields entered in that UI are sent to GudCal, not stored in WordPress.

= REST API =

If you store an API key, WordPress PHP calls `https://www.gudcal.com/api/v1` with `Authorization: Bearer <key>` (GET `/me`, `/event-types`, `/bookings`). Those requests run when an editor loads event types, when you test the connection, and when the dashboard widget loads. The key never leaves the server.

Terms of Service: https://www.gudcal.com/terms
Privacy Policy: https://www.gudcal.com/privacy
Embedding docs: https://www.gudcal.com/docs/embedding
API docs: https://www.gudcal.com/docs/api

== Screenshots ==

1. Settings → GudCal: default username, optional API key, test connection.
2. Gutenberg block: sidebar controls and editor placeholder (the live iframe is not loaded in the editor).
3. Dashboard widget: upcoming bookings when an API key is stored.

== Changelog ==

= 1.0.0 =
* First release: block, shortcode, settings, optional read-only API, dashboard widget.

== Upgrade Notice ==

= 1.0.0 =
First release.
