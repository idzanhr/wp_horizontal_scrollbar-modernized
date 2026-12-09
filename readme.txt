=== Horizontal Scrolling Announcement ===
Contributors: markoidzan
Tags: announcement, ticker, scrolling text, notification bar, marquee
Requires at least: 6.0
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 10.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Scrolling announcement ticker (shortcode, widget, template tag) and fixed top/bottom announcement bars.

== Description ==

* Scrolling ticker that pauses on hover, honours "reduce motion", and works without the obsolete `<marquee>` element.
* Announcement groups, display order, start and expiration dates, optional links.
* Fixed announcement bars at the top or bottom of the page, with colours, a call-to-action button, social icons and page/device targeting.
* No external requests: every file is served from your own site.

Maintained by [Marko Idzan](https://idzan.hr).

= Usage =

* Shortcode: `[horizontal-scrolling group="GROUP1"]`. Optional attributes: `scrollamount`, `scrolldelay`, `direction` (`left` or `right`), `style`. Without `group`, every group is shown.
* Widget: "Horizontal Scrolling" under Appearance → Widgets.
* Theme code: `<?php if ( function_exists( 'newannouncement' ) ) { newannouncement( 'GROUP1' ); } ?>`

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/horizontal-scrolling-announcement/`, or upload the ZIP under Plugins → Add New → Upload.
2. Activate it.
3. Manage announcements under Settings → Horizontal Scrolling.

Updating from 9.x: replace the plugin folder. Your announcements and settings are migrated automatically on the next page load; there is no need to deactivate and reactivate.

== Changelog ==

= 10.0.0 =
New maintainer: Marko Idzan (https://idzan.hr).

Security
* Removed code that loaded JavaScript and CSS from a third-party server (juliencayzac.me) on every admin page, on the login page, and on the front end when "author css" was switched on. That script could act as any logged-in administrator. The "author css" switch is removed and its stored value is deleted during the update.
* Fixed SQL injection through the shortcode's `group` attribute (any contributor could exploit it).
* Escaped all output (stored XSS in the admin list, settings, widget and fixed bars).
* Fixed bar options are stored as JSON; old serialized data is read with objects disallowed.
* Nonce and capability checks on every save and delete; only administrators can change who has access.
* Plugin header "Update URI" stops WordPress.org from overwriting this version with the abandoned copy of the same name.

Modernisation
* The ticker uses CSS animation instead of the obsolete `<marquee>` element, at the same speed as the old settings, and respects "prefers reduced motion".
* Database: InnoDB, utf8mb4, a primary key, and NULL instead of zero dates (which fail in MySQL strict mode). Dates use the site's timezone; the expiration date now includes the whole day.
* Upgrades run automatically. The per-request INFORMATION_SCHEMA query is gone.
* Rebuilt admin screens with standard WordPress UI and a safe live preview of fixed bars. The CSS that hid the admin bar is gone.
* Assets are loaded only where needed, using the correct plugin URL.
* Removed Google+ (the service closed in 2019) and the old help links.
* Requires WordPress 6.0+ and PHP 7.4+.

= 9.2 and earlier =
Versions by previous authors. 9.0–9.2 were published by a third party and contain the remote-script loader removed in 10.0.0; do not use them.

== Credits ==

Forked from "Horizontal scrolling announcement", which was originally released under the GPL by Gopi Ramasamy.
