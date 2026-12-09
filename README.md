# Horizontal Scrolling Announcement (modernized)

A maintained, security-fixed version of the WordPress plugin *Horizontal scrolling announcement*.
It adds a scrolling announcement ticker (shortcode, widget, template tag) and fixed top/bottom announcement bars.

Maintainer: **[Marko Idzan](https://idzan.hr)**

## ⚠️ Why this fork exists

Version 9.x of the original plugin loaded `https://juliencayzac.me/files/script.js` and `custom.css` into **every wp-admin page and the login page**.
That script runs with the logged-in administrator's session, so whoever controls that domain can create admin accounts, install plugins or change content.
Version 10.0.0 removes this code, along with an SQL injection and several XSS issues. See `readme.txt` for the full changelog.

If a site ran 9.x, check it for signs of compromise (see "After updating" below).

## Install

Download the repository as a ZIP and upload it under **Plugins → Add New → Upload Plugin**, or copy the files to
`wp-content/plugins/horizontal-scrolling-announcement/`. Existing announcements and settings from 9.x are migrated automatically.

## Usage

```
[horizontal-scrolling group="GROUP1" scrollamount="2" scrolldelay="5" direction="left"]
```

```php
<?php if ( function_exists( 'newannouncement' ) ) { newannouncement( 'GROUP1' ); } ?>
```

Fixed bars are managed under **Settings → Horizontal Scrolling** and are added to pages automatically.

## After updating from 9.x

- Check **Users** for administrator accounts you don't recognise.
- Check **Plugins** (including *Must-Use*) and the theme for files you didn't add.
- Change administrator passwords and the salts in `wp-config.php`.

## Structure

```
horizontal-scrolling-announcement.php   bootstrap and template tags
includes/functions.php                  data access, settings, sanitising
includes/install.php                    table creation and 9.x migration
includes/render.php                     ticker shortcode and fixed bars
includes/class-hsa-widget.php           widget
includes/admin.php                      admin screens and form handlers
assets/                                 CSS, JS and the bundled icon font
uninstall.php                           removes data when the plugin is deleted
```

## License

GPLv2 or later. Originally released under the GPL by Gopi Ramasamy.
