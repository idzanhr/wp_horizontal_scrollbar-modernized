=== Horizontal Scrolling Announcement – Modernized ===
Contributors: markoidzan
Tags: announcement, ticker, scrolling text, notification bar, marquee
Requires at least: 6.0
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Scrolling announcement ticker (shortcode, widget or automatic) and fixed top/bottom announcement bars. Replaces the abandoned "Horizontal scrolling announcement" plugin.

== Description ==

* Scrolling ticker that pauses on hover, honours "reduce motion", and works without the obsolete `<marquee>` element.
* Show it with a shortcode, a widget or theme code, or let the plugin place it automatically (top of every page, above or below the content, or at the bottom), for one group or all, on every page, the home page or single posts/pages.
* Announcement groups, display order, start and expiration dates, optional links.
* Fixed announcement bars at the top or bottom of the page, with colours, a call-to-action button, social icons and page/device targeting.
* No external requests: every file is served from your own site.

Maintained by [Marko Idzan](https://idzan.hr).

= Usage =

* Shortcode: `[hsa-ticker group="GROUP1"]`. Optional attributes: `scrollamount`, `scrolldelay`, `direction` (`left` or `right`), `style`. Without `group`, every group is shown.
* Widget: "Scrolling Announcement (Modernized)" under Appearance → Widgets.
* Theme code: `<?php echo do_shortcode( '[hsa-ticker group="GROUP1"]' ); ?>`
* Automatic: Settings → Scrolling Announcement → Settings → "Where the ticker appears".

== Migrating from the old plugin ==

This is a separate plugin (own table, settings, shortcode and function names), so it can be active next to the old "Horizontal scrolling announcement" plugin.

1. Install and activate this plugin. Keep the old one for now.
2. Go to Settings → Scrolling Announcement and click "Import from old plugin". Announcements (and optionally settings) are copied; the old plugin's data is not changed. Importing again only adds rows that were not imported yet.
3. Check the imported announcements, then deactivate and delete the old plugin.
4. After that, old `[horizontal-scrolling …]` shortcodes and the `newannouncement()` / `announcement()` theme functions are handled by this plugin, so posts and themes keep working.
5. Re-add widgets: the old "Horizontal Scrolling" widget is replaced by "Scrolling Announcement (Modernized)".

While both are active, the old plugin keeps handling `[horizontal-scrolling]` and its fixed bars may show twice.

Why replace it: versions 9.0–9.2 of the old plugin load JavaScript from a third-party server (juliencayzac.me) on every admin page and the login page. That script runs as the logged-in user and can take over the site. They also contain an SQL injection in the shortcode and several XSS issues.

== Installation ==

1. Plugins → Add New → Upload Plugin, choose the ZIP, then activate.
2. Manage announcements under Settings → Scrolling Announcement.

== Changelog ==

= 1.0.0 =
* First release as a separate plugin by Marko Idzan (https://idzan.hr), rebuilt from "Horizontal scrolling announcement" 9.2.
* Removed the remote-script loader, fixed the SQL injection and escaped all output.
* New: automatic placement of the ticker (top, above/below content, bottom).
* New: one-click import from the old plugin; old shortcodes and theme functions keep working.
* CSS ticker instead of `<marquee>`, same speed settings.
* Modern table (InnoDB/utf8mb4, NULL dates), JSON options, nonces and capability checks everywhere.

== Credits ==

Based on "Horizontal scrolling announcement", originally released under the GPL by Gopi Ramasamy.
