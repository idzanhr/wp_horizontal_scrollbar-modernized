# Horizontal Scrolling Announcement – Modernized

A maintained, security-fixed replacement for the WordPress plugin *Horizontal scrolling announcement*.
It adds a scrolling announcement ticker (shortcode, widget, theme code or automatic placement) and fixed top/bottom announcement bars.

Maintainer: **[Marko Idzan](https://idzan.hr)** · Version 1.0.0

## ⚠️ Why this exists

Version 9.x of the original plugin loads `https://juliencayzac.me/files/script.js` and `custom.css` into **every wp-admin page and the login page**.
That script runs with the logged-in administrator's session, so whoever controls the domain can create admin accounts, install plugins or change content.
It also has an SQL injection in the shortcode and several XSS issues.

## Runs next to the old plugin

This is a **separate plugin**: own folder (`horizontal-scrolling-announcement-modernized`), table (`wp_hsam_announcements`), settings (`hsam_settings`), shortcode (`[hsa-ticker]`) and function prefix (`hsam_`).
You can keep the old plugin active while you migrate:

1. Upload the ZIP under **Plugins → Add New → Upload Plugin** and activate it.
2. Open **Settings → Scrolling Announcement** and click **Import from old plugin** (copies data; the old plugin is not changed; safe to repeat).
3. Check the result, then deactivate and delete the old plugin.
4. Old `[horizontal-scrolling]` shortcodes and `newannouncement()` theme calls are then served by this plugin.
5. Re-add the widget ("Scrolling Announcement (Modernized)") if you used the old one.

If you use a page cache (e.g. WP Rocket), clear it after switching.

## Showing the ticker

| Way | How |
| --- | --- |
| Shortcode | `[hsa-ticker group="GROUP1"]` (also `scrollamount`, `scrolldelay`, `direction`, `style`) |
| Widget | "Scrolling Announcement (Modernized)" |
| Theme code | `<?php echo do_shortcode( '[hsa-ticker group="GROUP1"]' ); ?>` |
| Automatic | Settings → *Where the ticker appears*: top of every page, above/below content, or bottom; pick the group and which pages |

Fixed bars are always placed automatically.

## After removing the old 9.x plugin

- Check **Users** for administrator accounts you don't recognise.
- Check **Plugins** (including *Must-Use*) and the theme for files you didn't add.
- Change administrator passwords and the salts in `wp-config.php`.

## Structure

```
horizontal-scrolling-announcement-modernized.php  bootstrap
includes/functions.php            data access, settings, sanitising
includes/install.php              table creation
includes/migrate.php              import from the old plugin
includes/render.php               ticker, automatic placement, fixed bars
includes/legacy-template-tags.php newannouncement() etc. (only when the old plugin is off)
includes/class-hsam-widget.php    widget
includes/admin.php                admin screens and form handlers
assets/                           CSS, JS and the bundled icon font
uninstall.php                     removes this plugin's data only
```

## License

GPLv2 or later. Based on the plugin originally released under the GPL by Gopi Ramasamy.
