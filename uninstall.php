<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * Removes plugin settings and per-user plugin metadata. Core session
 * tokens (usermeta `session_tokens`) are intentionally left untouched.
 *
 * Multisite: options and user meta are per-site, and WordPress runs
 * this file once per site being uninstalled (inside a switched-to-blog
 * context on network-wide uninstall), so per-site deletes are correct.
 *
 * @package Only One Device Login Limit
 * @since   1.2.6
 */

// If uninstall not called from WordPress, then exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'coder-limit-login-options' );

// delete_metadata with delete_all=true bypasses the object-id check and
// deletes by key across the whole user_meta table for the current site.
foreach ( array( 'coder_first_time_login', 'coder_is_logout', 'coder_last_active_time' ) as $coder_meta_key ) {
	delete_metadata( 'user', 0, $coder_meta_key, '', true );
}
