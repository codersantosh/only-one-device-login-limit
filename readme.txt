=== Only one device login limit ===
Contributors: addonspress, acmeit, codersantosh, yamchhetri
Donate link: https://www.addonspress.com/
Tags: limit login, one device, auto logout, idle time
Requires at least: 5.0
Tested up to: 7.2
Requires PHP: 7.2
Stable tag: 1.2.8
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Limit login to one device at a time for a user. Configured options from the admin

== Description ==

This plugin limits login to one device at a time for a user.
If the same user login from another device, that user won't be allowed to log in.
Admin can set up an 'Already login message' for that user.

If the user has been inactive for too long, then the user is automatically logged out and that user allows to log in again either from the same device or another device.
Admin can set up 'Auto Logout Duration' for users.

It tracks the user's activity like user status ( Active/Inactive ) and Last active time.
Admin can view user status from  WP Admin > Users > All users.  From the "User Status" column, the user current status can be viewed.

Admin can set up only one device login limit plugin from WP Admin > Settings > Limit login

Note: This plugin is compatible with most of the membership plugins.
If you find any issues, please use [support forum](https://wordpress.org/support/plugin/only-one-device-login-limit) to report.

== Installation ==

**Method 1: Automatic Plugin Installation**

1. log in to admin panel, Go to Plugins => Add New.
2. Search for "Only one device login limit" and install it.
3. Once you install it, activate it

**Method 2: Manual Plugin Installation**

1. Upload the plugin's folder to the `/wp-content/plugins/` directory
2. Activate the plugin through the 'Plugins' menu in WordPress
3. From WP-Admin go to Settings > Limit login and configure as you want.


== Frequently Asked Questions ==

= Why does the Users list still show a user as active after their cookie expired? =

Known limitation: the User Status column reflects the plugin's activity flag, which is updated on login, logout, and page requests. If a user's cookie simply expires without them visiting again, the column continues to show them as currently logged in until their next request or login.

= What if somehow I log out from this plugin? =

Go to the plugin's folder to the `/wp-content/plugins/` directory and rename "only-one-device-login-limit" folder.
After that, if you want to activate the plugin again, don't forget to rename again to "only-one-device-login-limit"

Need any help, please use [support forum](https://wordpress.org/support/plugin/only-one-device-login-limit) or visit [Only one device login limit](https://www.addonspress.com/wordpress-plugins/only-one-device-login-limit/)

== Screenshots ==

1. Already login message
2. Settings > Limit login
2. User status

== Changelog ==

= 1.2.8 – 2026-12-12 =

* Fixed: Aligned the plugin text domain with the plugin slug (`only-one-device-login-limit`) across the header, translation calls, and the POT filename.
* Fixed: Escaped settings and profile output, added missing translators comments, and hardened the last-active time formatting.

= 1.2.7 – 2026-12-09 =

* Fixed: The profile "Destroy Sessions" button did nothing when clicked because its element ID collided with WordPress core's own "Log Out Everywhere" button on the same screen. The plugin button and hidden user field now use unique `coder-` prefixed IDs.

= 1.2.6 – 2026-12-09 =

* Security: The destroy-sessions AJAX action now requires a nonce and the `edit_user` capability for the target user, and validates the user ID. Previously any authenticated user could destroy any user's sessions. The matching profile button has been restored.
* Fixed: Settings are now sanitized on save (duration clamped to a minimum of 1 minute, messages limited to safe HTML, admin toggle normalized); legacy stored values are clamped/sanitized on read and output, so a stored `0`/garbage duration or an old message payload can no longer cause instant logouts or unsafe output.
* Fixed: Rejecting a second-device login no longer stamps the account-wide logout flag, so the first device stays logged in. Sessions are also no longer destroyed in tokenless contexts (for example app-password authentication).
* Fixed: PHP 8 fatal error for logged-in users without activity metadata (existing sessions at activation/upgrade).
* Fixed: Activation no longer overwrites existing settings with defaults. (Deactivation still removes the settings option, as before; use uninstall to remove settings and per-user activity metadata.)
* Fixed: Corrected the filter names for the already-login and force-logout messages (`coder_already_login_message`, `coder_force_logout_message`).
* Added: `uninstall.php` removes the plugin settings and per-user activity metadata on uninstall.
* Updated: Tested up to WordPress 7.2. Added standard plugin headers (Requires PHP 7.2, Text Domain) and direct-access guards.

= 1.2.5 – 2024-11-12 =

* Updated: Latest version test

= 1.2.4 – 2024-04-07 =

* Updated: Latest version test

= 1.2.3 – 2022-02-04 =

* Updated: Latest version test

= 1.2.2 – 2022-01-05 =

* Updated: Latest version test

= 1.2.1 – 2021-04-21 =

* Updated: Latest version test

= 1.2 – 2020-05-03 =

* Updated: Latest version test
* Added: Contributor

= 1.1 =

* Make compatible with the "Log Out of All Sessions" button

* Check and fix compatibility issues with membership plugins

* Fixed issues

= 1.0 =

* Initial version
