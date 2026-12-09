<?php
/**
 * Dependency-free test runner for Only One Device Login Limit.
 *
 * Stubs the WordPress functions the plugin files need, promotes every
 * PHP warning/notice/deprecation to a failure, and exercises the
 * sanitizer, session-destroy guard, AJAX handler, init normalization,
 * activity stamping, users column, and release metadata.
 *
 * Run: php tests/run.php
 *
 * @package Only_One_Device_Login_Limit
 */

error_reporting( E_ALL );
date_default_timezone_set( 'UTC' );
set_error_handler(
	function ( $severity, $message, $file, $line ) {
		throw new ErrorException( $message, 0, $severity, $file, $line );
	}
);

define( 'ABSPATH', '/tmp/' );

$GLOBALS['hooks']            = array();
$GLOBALS['filters_applied']  = array();
$GLOBALS['options_store']    = array();
$GLOBALS['usermeta_store']   = array();
$GLOBALS['users_by_login']   = array();
$GLOBALS['now']              = 1700000000;
$GLOBALS['current_user']     = null;
$GLOBALS['session_token']    = '';
$GLOBALS['nonce_valid']      = true;
$GLOBALS['can_manage']       = false;
$GLOBALS['can_edit_target']  = false;

class WP_Session_Tokens {
	public static $calls = array();
	public static $count = 1;
	private $uid;
	private function __construct( $uid ) {
		$this->uid = $uid;
	}
	public static function get_instance( $uid ) {
		return new self( (int) $uid );
	}
	public function destroy_others( $token ) {
		self::$calls[] = array( 'others', $this->uid, $token );
	}
	public function destroy_all() {
		self::$calls[] = array( 'all', $this->uid, null );
	}
	public function get_all() {
		return array_fill( 0, self::$count, array() );
	}
	public static function reset() {
		self::$calls = array();
		self::$count = 1;
	}
}

function __( $s, $d = null ) {
	return $s;
}
function _e( $s, $d = null ) {
	echo $s;
}
function esc_html__( $s, $d = null ) {
	return $s;
}
function esc_html_e( $s, $d = null ) {
	echo $s;
}
function esc_html( $s ) {
	return htmlspecialchars( is_scalar( $s ) ? (string) $s : '', ENT_QUOTES, 'UTF-8' );
}
function esc_attr( $s ) {
	return htmlspecialchars( is_scalar( $s ) ? (string) $s : '', ENT_QUOTES, 'UTF-8' );
}
function esc_textarea( $s ) {
	return htmlspecialchars( is_scalar( $s ) ? (string) $s : '', ENT_QUOTES, 'UTF-8' );
}
function esc_js( $s ) {
	return (string) $s;
}
function wp_kses_post( $s ) {
	$s = preg_replace( '#<(script|style)[^>]*>.*?</\1>#is', '', (string) $s );
	return strip_tags( $s, '<h1><h2><h3><br><p><a><strong><em><ul><ol><li><blockquote>' );
}
function sanitize_text_field( $s ) {
	return is_scalar( $s ) ? trim( strip_tags( (string) $s ) ) : '';
}
function sanitize_key( $k ) {
	return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $k ) );
}
function wp_unslash( $v ) {
	return $v;
}
function absint( $i ) {
	return abs( (int) $i );
}
function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
	$GLOBALS['hooks'][ $hook ][] = $callback;
	return true;
}
function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
	return true;
}
function do_action( $hook, ...$args ) {
	if ( ! empty( $GLOBALS['hooks'][ $hook ] ) ) {
		foreach ( $GLOBALS['hooks'][ $hook ] as $cb ) {
			call_user_func_array( $cb, $args );
		}
	}
	return true;
}
function apply_filters( $tag, $value = null ) {
	$GLOBALS['filters_applied'][] = $tag;
	return $value;
}
function register_activation_hook() {
	return true;
}
function register_deactivation_hook() {
	return true;
}
function plugin_dir_path( $file ) {
	return rtrim( dirname( $file ), '/' ) . '/';
}
function plugin_dir_url( $file ) {
	return 'https://example.test/wp-content/plugins/only-one-device-login-limit/';
}
function trailingslashit( $s ) {
	return rtrim( $s, '/' ) . '/';
}
function admin_url( $path = '' ) {
	return 'https://example.test/wp-admin/' . $path;
}
function get_option( $key, $default = false ) {
	return array_key_exists( $key, $GLOBALS['options_store'] ) ? $GLOBALS['options_store'][ $key ] : $default;
}
function add_option( $key, $value ) {
	$GLOBALS['options_store'][ $key ] = $value;
	return true;
}
function update_option( $key, $value ) {
	$GLOBALS['options_store'][ $key ] = $value;
	return true;
}
function delete_option( $key ) {
	unset( $GLOBALS['options_store'][ $key ] );
	return true;
}
function register_setting() {
	return true;
}
function add_settings_section() {
	return true;
}
function add_settings_field() {
	return true;
}
function add_submenu_page() {
	return true;
}
function current_time( $type ) {
	return $GLOBALS['now'];
}
function get_user_meta( $uid, $key, $single = false ) {
	$v = $GLOBALS['usermeta_store'][ $uid ][ $key ] ?? '';
	return $single ? $v : ( '' === $v && ! isset( $GLOBALS['usermeta_store'][ $uid ][ $key ] ) ? array() : array( $v ) );
}
function update_user_meta( $uid, $key, $value ) {
	$GLOBALS['usermeta_store'][ $uid ][ $key ] = $value;
	return true;
}
function delete_user_meta( $uid, $key ) {
	unset( $GLOBALS['usermeta_store'][ $uid ][ $key ] );
	return true;
}
function get_user_by( $field, $value ) {
	return $GLOBALS['users_by_login'][ $value ] ?? false;
}
function get_userdata( $uid ) {
	if ( ! isset( $GLOBALS['users_by_id'][ $uid ] ) ) {
		return false;
	}
	$u = clone $GLOBALS['users_by_id'][ $uid ];
	foreach ( array( 'coder_is_logout', 'coder_last_active_time' ) as $k ) {
		if ( isset( $GLOBALS['usermeta_store'][ $uid ][ $k ] ) ) {
			$u->$k = $GLOBALS['usermeta_store'][ $uid ][ $k ];
		}
	}
	return $u;
}
function wp_get_current_user() {
	return $GLOBALS['current_user'] ?? (object) array( 'ID' => 0, 'roles' => array() );
}
function get_current_user_id() {
	$u = wp_get_current_user();
	return isset( $u->ID ) ? (int) $u->ID : 0;
}
function is_user_logged_in() {
	return get_current_user_id() > 0;
}
function is_admin() {
	return ! empty( $GLOBALS['test_is_admin'] );
}
function wp_get_session_token() {
	return $GLOBALS['session_token'];
}
function current_user_can( $cap, ...$args ) {
	if ( 'edit_user' === $cap ) {
		return ! empty( $GLOBALS['can_edit_target'] );
	}
	return ! empty( $GLOBALS['can_manage'] );
}
function check_ajax_referer( $action ) {
	if ( empty( $GLOBALS['nonce_valid'] ) ) {
		throw new Exception( 'NONCE_DIE' );
	}
	return true;
}
function wp_create_nonce( $action ) {
	return 'nonce-' . $action;
}
function wp_send_json_error( $data = null, $code = null ) {
	throw new Exception( 'JSON_ERROR:' . ( is_string( $data ) ? $data : json_encode( $data ) ) );
}
function wp_send_json_success( $data = null ) {
	throw new Exception( 'JSON_SUCCESS:' . ( is_string( $data ) ? $data : json_encode( $data ) ) );
}
function nocache_headers() {
	return true;
}
function wp_clear_auth_cookie() {
	$GLOBALS['auth_cookie_cleared'] = true;
	return true;
}
function wp_die( $message = '' ) {
	throw new Exception( 'WP_DIE:' . $message );
}
function checked( $checked, $current = true, $display = true ) {
	$out = ( $checked == $current ) ? ' checked="checked"' : '';
	return $display ? $out : $out;
}

$GLOBALS['users_by_id'] = array();

$root = dirname( __DIR__ );
require $root . '/only-one-device-login-limit.php';
require $root . '/inc/coder-admin-menu.php';

$failures = array();
$checks   = 0;

function check( $condition, $label ) {
	global $failures, $checks;
	$checks++;
	if ( ! $condition ) {
		$failures[] = $label;
		echo "FAIL: $label\n";
	}
}
function run_case( $label, $fn ) {
	try {
		$fn();
	} catch ( Throwable $e ) {
		check( false, "$label threw " . get_class( $e ) . ': ' . $e->getMessage() );
	}
}
function make_user( $id, $login, $roles ) {
	$u = (object) array( 'ID' => $id, 'user_login' => $login, 'roles' => $roles );
	$GLOBALS['users_by_login'][ $login ] = $u;
	$GLOBALS['users_by_id'][ $id ]       = $u;
	return $u;
}

$admin    = make_user( 1, 'admin', array( 'administrator' ) );
$victim   = make_user( 7, 'victim', array( 'subscriber' ) );
$coder    = Coder_Limit_Login::coder_get_instance();
$menu     = new Coder_Limit_Login_Admin_Menu_Setting();

// --- Metadata parity ---
run_case(
	'metadata',
	function () use ( $root ) {
		$main    = file_get_contents( $root . '/only-one-device-login-limit.php' );
		$readme  = file_get_contents( $root . '/readme.txt' );
		$header  = preg_match( '/^Version: (.+)$/m', $main, $m ) ? trim( $m[1] ) : '';
		$const   = preg_match( "/define\( 'CODER_LIMIT_LOGIN_VERSION', '([^']+)' \)/", $main, $m ) ? $m[1] : '';
		$prop    = preg_match( "/\\\$coder_limit_login_version = '([^']+)'/", $main, $m ) ? $m[1] : '';
		$stable  = preg_match( '/^Stable tag: (.+)$/m', $readme, $m ) ? trim( $m[1] ) : '';
		$section = substr( $readme, strpos( $readme, '== Changelog ==' ) );
		$latest  = preg_match( '/^= ([0-9]+\.[0-9]+\.[0-9]+)[^\n]*=$/m', $section, $m ) ? $m[1] : '';

		check( $header === '1.2.7', "header Version 1.2.7 (got $header)" );
		check( $const === $header, 'constant matches header' );
		check( $prop === $header, 'property default matches header' );
		check( $stable === $header, 'readme Stable tag matches header' );
		check( $latest === $header, 'newest changelog entry matches header' );
		check( strpos( $main, 'Tested up to' ) === false, 'no Tested up to in plugin header' );
		check( preg_match( '/^Requires at least: 5\.0$/m', $main ) === 1, 'header Requires at least 5.0' );
		check( preg_match( '/^Requires PHP: 7\.2$/m', $main ) === 1, 'header Requires PHP 7.2' );
		check( preg_match( '/^Tested up to: 7\.2$/m', $readme ) === 1, 'readme Tested up to 7.2' );
		check( defined( 'CODER_LIMIT_LOGIN_VERSION' ) && CODER_LIMIT_LOGIN_VERSION === '1.2.7', 'constant defined at load' );
		$ref      = new ReflectionClass( 'Coder_Limit_Login' );
		$defaults = $ref->getDefaultProperties();
		check( ( $defaults['coder_limit_login_version'] ?? '' ) === '1.2.7', 'property default value is current version' );
	}
);

// --- Sanitizer ---
run_case(
	'sanitizer',
	function () use ( $menu ) {
		$out = $menu->coder_sanitize_callback( 'junk-string' );
		check( is_array( $out ) && $out['coder_logout_duration'] === 30, 'sanitize non-array -> defaults' );

		$out = $menu->coder_sanitize_callback(
			array(
				'coder_logout_duration'       => 'abc',
				'coder_enable_admin'          => 'on',
				'coder_already_login_message' => '<h1>Hi</h1><script>alert(1)</script>',
				'coder_force_logout_message'  => '<p>Bye</p>',
				'evil_key'                    => 'x',
			)
		);
		check( $out['coder_logout_duration'] === 1, 'sanitize garbage duration -> clamp 1' );
		check( $out['coder_enable_admin'] === true, "sanitize enable_admin 'on' -> true" );
		check( strpos( $out['coder_already_login_message'], '<script' ) === false, 'sanitize strips script tag from message' );
		check( strpos( $out['coder_already_login_message'], '<h1>Hi</h1>' ) !== false, 'sanitize keeps allowed h1' );
		check( ! isset( $out['evil_key'] ), 'sanitize drops unknown keys' );

		$out2 = $menu->coder_sanitize_callback( $out );
		check( $out2 === $out, 'sanitize idempotent (second pass identical)' );

		$out = $menu->coder_sanitize_callback( array( 'coder_logout_duration' => '0', 'coder_enable_admin' => false ) );
		check( $out['coder_logout_duration'] === 1, 'sanitize duration 0 -> clamp 1' );
		check( $out['coder_enable_admin'] === false, 'sanitize explicit false stays false' );

		$out = $menu->coder_sanitize_callback( array() );
		check( $out['coder_logout_duration'] === 30, 'sanitize empty array -> default duration' );
	}
);

// --- Destroy sessions guard ---
run_case(
	'destroy-guard',
	function () use ( $coder, $victim ) {
		$GLOBALS['current_user'] = $victim;

		WP_Session_Tokens::reset();
		$GLOBALS['session_token'] = '';
		$coder->coder_destroy_sessions( 7 );
		check( WP_Session_Tokens::$calls === array(), 'destroy: empty token self -> no-op (never destroy_others("")' );

		WP_Session_Tokens::reset();
		$coder->coder_destroy_sessions( '7' );
		check( WP_Session_Tokens::$calls === array(), 'destroy: string ID cast, empty token -> no-op' );

		WP_Session_Tokens::reset();
		$GLOBALS['session_token'] = 'tok123';
		$coder->coder_destroy_sessions( '7' );
		check(
			WP_Session_Tokens::$calls === array( array( 'others', 7, 'tok123' ) ),
			'destroy: self with token -> destroy_others(token)'
		);

		WP_Session_Tokens::reset();
		$coder->coder_destroy_sessions( 0 );
		$coder->coder_destroy_sessions( -3 );
		check( WP_Session_Tokens::$calls === array(), 'destroy: user 0/negative -> no-op' );

		WP_Session_Tokens::reset();
		$coder->coder_destroy_sessions( 9 );
		check(
			WP_Session_Tokens::$calls === array( array( 'all', 9, null ) ),
			'destroy: other user -> destroy_all'
		);
		$GLOBALS['session_token'] = '';
	}
);

// --- AJAX handler ---
run_case(
	'ajax',
	function () use ( $coder, $victim, $admin ) {
		// Subscriber (no edit_user on target), valid nonce: denied, no effect.
		$GLOBALS['current_user']     = $victim;
		$GLOBALS['can_edit_target']  = false;
		$GLOBALS['nonce_valid']      = true;
		$_POST['user_id']            = '1';
		WP_Session_Tokens::reset();
		$msg = '';
		try {
			$coder->coder_destroy_sessions_ajax_callback();
		} catch ( Exception $e ) {
			$msg = $e->getMessage();
		}
		check( strpos( $msg, 'JSON_ERROR' ) !== false, 'ajax: unauthorized target -> JSON error' );
		check( WP_Session_Tokens::$calls === array(), 'ajax: unauthorized -> no sessions destroyed' );

		// Bad nonce: dies.
		$GLOBALS['nonce_valid'] = false;
		$msg = '';
		try {
			$coder->coder_destroy_sessions_ajax_callback();
		} catch ( Exception $e ) {
			$msg = $e->getMessage();
		}
		check( strpos( $msg, 'NONCE_DIE' ) !== false, 'ajax: bad nonce dies' );
		$GLOBALS['nonce_valid'] = true;

		// Admin with capability + valid nonce: destroys target sessions.
		$GLOBALS['current_user']    = $admin;
		$GLOBALS['can_edit_target'] = true;
		$_POST['user_id']           = '7';
		WP_Session_Tokens::reset();
		$msg = '';
		try {
			$coder->coder_destroy_sessions_ajax_callback();
		} catch ( Exception $e ) {
			$msg = $e->getMessage();
		}
		check( strpos( $msg, 'JSON_SUCCESS' ) !== false, 'ajax: authorized -> JSON success' );
		check(
			WP_Session_Tokens::$calls === array( array( 'all', 7, null ) ),
			'ajax: target sessions destroyed'
		);

		// Missing user_id: JSON error, no effect.
		unset( $_POST['user_id'] );
		WP_Session_Tokens::reset();
		$msg = '';
		try {
			$coder->coder_destroy_sessions_ajax_callback();
		} catch ( Exception $e ) {
			$msg = $e->getMessage();
		}
		check( strpos( $msg, 'JSON_ERROR' ) !== false && WP_Session_Tokens::$calls === array(), 'ajax: missing user_id -> error, no effect' );
		unset( $_POST['user_id'] );
	}
);

// --- Init normalization (legacy stored values + filter names) ---
run_case(
	'init-normalize',
	function () use ( $coder ) {
		$GLOBALS['options_store']['coder-limit-login-options'] = array(
			'coder_logout_duration'       => 0,
			'coder_enable_admin'          => 'on',
			'coder_already_login_message' => '<h1>Already</h1>',
			'coder_force_logout_message'  => '<h1>Forced</h1>',
		);
		$GLOBALS['filters_applied'] = array();
		$coder->coder_limit_login_init();

		$ref = new ReflectionClass( $coder );
		$get = function ( $name ) use ( $ref, $coder ) {
			$p = $ref->getProperty( $name );
			$p->setAccessible( true );
			return $p->getValue( $coder );
		};
		check( $get( 'coder_logout_duration' ) === 1, 'init: stored 0 clamped to 1 after filter' );
		check( $get( 'coder_logout_duration_seconds' ) === 60, 'init: seconds derived from clamped duration' );
		check( $get( 'coder_enable_admin' ) === true, "init: legacy 'on' normalized to bool true" );
		check( $get( 'coder_already_login_message' ) === '<h1>Already</h1>', 'init: already message from option' );
		check( $get( 'coder_force_logout_message' ) === '<h1>Forced</h1>', 'init: force message from option' );
		check( in_array( 'coder_already_login_message', $GLOBALS['filters_applied'], true ), 'init: already-message filter name correct' );
		check( in_array( 'coder_force_logout_message', $GLOBALS['filters_applied'], true ), 'init: force-message filter name correct' );
		check( count( array_keys( $GLOBALS['filters_applied'], 'coder_logout_duration', true ) ) === 1, 'init: duration filter applied exactly once' );

		$GLOBALS['options_store']['coder-limit-login-options'] = array( 'coder_logout_duration' => 'garbage' );
		$coder->coder_limit_login_init();
		check( $get( 'coder_logout_duration' ) === 1, 'init: garbage duration clamped to 1' );
		unset( $GLOBALS['options_store']['coder-limit-login-options'] );
	}
);

// --- Activity stamping with missing meta (B1 regression) ---
run_case(
	'activity-missing-meta',
	function () use ( $coder, $victim ) {
		$GLOBALS['current_user']  = $victim;
		$GLOBALS['session_token'] = '';
		unset( $GLOBALS['usermeta_store'][7] );
		$coder->coder_set_current_user_active_time();
		check( ( $GLOBALS['usermeta_store'][7]['coder_last_active_time'] ?? 0 ) === $GLOBALS['now'], 'activity: missing meta stamped, no TypeError' );
		check( ( $GLOBALS['usermeta_store'][7]['coder_first_time_login'] ?? '' ) === 'no', 'activity: first_time_login set no' );
	}
);

// --- Force logout suppression ---
run_case(
	'force-logout-suppress',
	function () use ( $coder, $victim ) {
		$GLOBALS['current_user'] = $victim;
		unset( $GLOBALS['usermeta_store'][7]['coder_is_logout'] );

		$msg = '';
		try {
			$coder->coder_force_logout( '<h1>Already</h1><script>alert(1)</script>', true );
		} catch ( Exception $e ) {
			$msg = $e->getMessage();
		}
		check( strpos( $msg, '<script' ) === false, 'force_logout: wp_die message kses-stripped' );
		check( strpos( $msg, '<h1>Already</h1>' ) !== false, 'force_logout: allowed h1 kept' );
		check( ! isset( $GLOBALS['usermeta_store'][7]['coder_is_logout'] ), 'force_logout(suppressed): logout meta NOT stamped' );

		$msg = '';
		try {
			$coder->coder_force_logout( '<h1>Forced</h1>' );
		} catch ( Exception $e ) {
			$msg = $e->getMessage();
		}
		check( ( $GLOBALS['usermeta_store'][7]['coder_is_logout'] ?? '' ) === 'yes', 'force_logout(default): logout meta stamped yes via wp_logout' );

		// Core wp_logout() zeroes the current user before firing the action
		// and passes the ID as an argument: stamping must use the argument.
		unset( $GLOBALS['usermeta_store'][7]['coder_is_logout'] );
		$GLOBALS['current_user'] = (object) array( 'ID' => 0, 'roles' => array() );
		$coder->coder_set_logout( 7 );
		check( ( $GLOBALS['usermeta_store'][7]['coder_is_logout'] ?? '' ) === 'yes', 'coder_set_logout(user_id arg): stamps argument user even when current user is 0' );

		unset( $GLOBALS['usermeta_store'][7]['coder_is_logout'] );
		$GLOBALS['current_user'] = $victim;
		$coder->coder_set_logout();
		check( ( $GLOBALS['usermeta_store'][7]['coder_is_logout'] ?? '' ) === 'yes', 'coder_set_logout(no arg): stamps current user (pre-5.5 compat)' );
		unset( $GLOBALS['usermeta_store'][7]['coder_is_logout'] );
	}
);

// --- check_if_already false-user guard ---
run_case(
	'check-false-user',
	function () use ( $coder ) {
		$result = $coder->coder_check_if_already_user_active( 'ghost-user' );
		check( $result === 'ghost-user', 'check: unknown user returns argument unchanged, no warning' );
	}
);

// --- Users column matrix ---
run_case(
	'users-column',
	function () use ( $coder, $victim ) {
		$ts = 1700000000;
		$fmt = date( 'Y-m-d, H:i:s', $ts );
		$cases = array(
			array( 'no', $ts, 'Currently Login', $fmt ),
			array( 'no', 0, 'Currently Login', 'Unavailable' ),
			array( 'yes', $ts, 'User Currently Inactive', $fmt ),
			array( 'yes', 0, 'User Currently Inactive', 'Unavailable' ),
			array( null, $ts, 'User Currently Inactive', $fmt ),
			array( null, 0, 'User Currently Inactive', 'Unavailable' ),
		);
		foreach ( $cases as $i => $c ) {
			unset( $GLOBALS['usermeta_store'][7] );
			if ( null !== $c[0] ) {
				$GLOBALS['usermeta_store'][7]['coder_is_logout'] = $c[0];
			}
			if ( $c[1] > 0 ) {
				$GLOBALS['usermeta_store'][7]['coder_last_active_time'] = $c[1];
			}
			$out = $coder->coder_modify_user_column_content( 'ORIGINAL', 'coder_is_logout', 7 );
			check( strpos( $out, $c[2] ) !== false, "column case $i: label {$c[2]}" );
			check( strpos( $out, $c[3] ) !== false, "column case $i: value {$c[3]}" );
		}
		$out = $coder->coder_modify_user_column_content( 'ORIGINAL', 'coder_is_logout', 999 );
		check( $out === 'ORIGINAL', 'column: unknown user returns original value' );
		$out = $coder->coder_modify_user_column_content( 'ORIGINAL', 'other_column', 7 );
		check( $out === 'ORIGINAL', 'column: other column untouched' );
		unset( $GLOBALS['usermeta_store'][7] );
	}
);

// --- Sortable column guards ---
run_case(
	'sortable',
	function () use ( $coder ) {
		$GLOBALS['test_is_admin'] = true;
		$GLOBALS['wpdb']          = (object) array( 'users' => 'wp_users', 'usermeta' => 'wp_usermeta' );

		$q = (object) array(
			'query_vars'   => array( 'orderby' => array( 'x' ), 'order' => 'ASC' ),
			'query_from'   => '',
			'query_where'  => '',
			'query_orderby'=> '',
		);
		$coder->coder_sortable_column_query( $q );
		check( $q->query_orderby === '', 'sortable: array orderby ignored, no warning' );

		$q->query_vars = array( 'orderby' => 'coder_is_logout', 'order' => 'asc' );
		$coder->coder_sortable_column_query( $q );
		check( strpos( $q->query_orderby, 'asc' ) !== false, 'sortable: ASC honored' );

		$q->query_vars = array( 'orderby' => 'coder_is_logout', 'order' => 'HACK; DROP' );
		$q->query_orderby = '';
		$coder->coder_sortable_column_query( $q );
		check( strpos( $q->query_orderby, 'desc' ) !== false && strpos( $q->query_orderby, 'HACK' ) === false, 'sortable: garbage order coerced to desc' );
		$GLOBALS['test_is_admin'] = false;
	}
);

// --- Activation does not overwrite ---
run_case(
	'activation',
	function () {
		$GLOBALS['options_store']['coder-limit-login-options'] = array( 'coder_logout_duration' => 99 );
		Coder_Limit_Login::plugin_activation();
		check( $GLOBALS['options_store']['coder-limit-login-options']['coder_logout_duration'] === 99, 'activation: existing option preserved' );
		unset( $GLOBALS['options_store']['coder-limit-login-options'] );
		Coder_Limit_Login::plugin_activation();
		check( ( $GLOBALS['options_store']['coder-limit-login-options']['coder_logout_duration'] ?? 0 ) === 30, 'activation: defaults added when absent' );
		unset( $GLOBALS['options_store']['coder-limit-login-options'] );
	}
);

// --- Profile save semantics ---
run_case(
	'profile-save',
	function () use ( $coder, $victim, $admin ) {
		$GLOBALS['current_user']    = $admin;
		$GLOBALS['can_edit_target'] = true;
		unset( $GLOBALS['usermeta_store'][7]['coder_is_logout'] );

		// Absent key -> no change, no session destruction.
		unset( $_POST['coder_is_logout'] );
		WP_Session_Tokens::reset();
		$GLOBALS['session_token'] = '';
		$coder->coder_save_custom_user_profile_fields( 7 );
		check( ! isset( $GLOBALS['usermeta_store'][7]['coder_is_logout'] ), 'profile save: absent key = no change' );
		check( WP_Session_Tokens::$calls === array(), 'profile save: absent key destroys nothing' );

		// Crafted 'no' -> stored 'no', sessions NOT destroyed.
		$_POST['coder_is_logout'] = 'no';
		WP_Session_Tokens::reset();
		$coder->coder_save_custom_user_profile_fields( 7 );
		check( ( $GLOBALS['usermeta_store'][7]['coder_is_logout'] ?? '' ) === 'no', "profile save: 'no' normalized and stored" );
		check( WP_Session_Tokens::$calls === array(), "profile save: 'no' does not destroy sessions" );

		// 'yes' -> stored + sessions destroyed.
		$_POST['coder_is_logout'] = 'yes';
		WP_Session_Tokens::reset();
		$coder->coder_save_custom_user_profile_fields( 7 );
		check( ( $GLOBALS['usermeta_store'][7]['coder_is_logout'] ?? '' ) === 'yes', "profile save: 'yes' stored" );
		check( WP_Session_Tokens::$calls === array( array( 'all', 7, null ) ), "profile save: 'yes' destroys target sessions" );

		// Array payload -> normalized 'no', no warnings-as-failures.
		$_POST['coder_is_logout'] = array( 'yes' );
		WP_Session_Tokens::reset();
		$coder->coder_save_custom_user_profile_fields( 7 );
		check( ( $GLOBALS['usermeta_store'][7]['coder_is_logout'] ?? '' ) === 'no', 'profile save: array payload normalized to no' );
		unset( $_POST['coder_is_logout'] );
		unset( $GLOBALS['usermeta_store'][7] );
	}
);

// --- Profile UI element IDs must not collide with core profile ids ---
run_case(
	'profile-ui-ids',
	function () use ( $root ) {
		$main = file_get_contents( $root . '/only-one-device-login-limit.php' );
		$js   = file_get_contents( $root . '/assets/js/coder-limit-login.js' );
		check( strpos( $main, 'id="coder-destroy-sessions"' ) !== false, 'profile: button uses unique coder-destroy-sessions id' );
		check( strpos( $main, 'id="destroy-sessions"' ) === false, 'profile: no legacy destroy-sessions id (collides with core Log Out Everywhere button)' );
		check( strpos( $main, 'id="coder-user-id"' ) !== false, 'profile: hidden input uses unique coder-user-id id' );
		check( strpos( $js, "$('#coder-destroy-sessions')" ) !== false, 'js: binds coder-destroy-sessions' );
		check( strpos( $js, "$('#coder-user-id')" ) !== false, 'js: reads coder-user-id' );
	}
);

echo "\n$checks checks, " . count( $failures ) . " failures\n";
if ( $failures ) {
	echo "FAILED:\n - " . implode( "\n - ", $failures ) . "\n";
	exit( 1 );
}
echo "ALL TESTS PASSED\n";
