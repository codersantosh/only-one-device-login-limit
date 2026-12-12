<?php
/*
Plugin Name: Only one device login limit
Plugin URI: https://www.addonspress.com/
Description: Limit login to one device at a time for a user
Version: 1.2.8
Author: addonspress
Author URI: https://www.addonspress.com/
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Requires at least: 5.0
Requires PHP: 7.2
Text Domain: only-one-device-login-limit
Domain Path: /languages
*/

/*Make sure we don't expose any info if called directly*/
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'CODER_LIMIT_LOGIN_VERSION' ) ) {
	define( 'CODER_LIMIT_LOGIN_VERSION', '1.2.8' );
}

if ( ! class_exists( 'Coder_Limit_Login' ) ) {
	/**
	 * Class for Limit login to one device at a time for a user
	 *
	 * @package Coder Limit Framework
	 * @since 1.0
	 */
	class Coder_Limit_Login {
		/*Basic variables for class*/

		/**
		 * Variable to hold this plugin version
		 *
		 * @var string
		 * @access protected
		 * @since 1.0
		 */
		private $coder_limit_login_version = '1.2.8';

		/**
		 * Variable to hold this plugin minimum wp version
		 *
		 * @var string
		 * @access protected
		 * @since 1.0
		 */
		protected $coder_limit_login_minimum_wp_version = '5.0';

		/**
		 * Coder_Limit_Login Plugin instance.
		 *
		 * @see coder_get_instance()
		 * @var object
		 * @access protected
		 * @since 1.0
		 */
		protected static $coder_instance = null;

		/**
		 * Variable to hold this framework url
		 *
		 * @var string
		 * @access protected
		 * @since 1.0
		 */
		protected $coder_limit_login_url = '';

		/**
		 * Variable to hold this framework path
		 *
		 * @var string
		 * @access protected
		 * @since 1.0
		 */
		protected $coder_limit_login_path = '';

		/**
		 * Option saved value.
		 *
		 * @var array
		 * @access protected
		 * @since 1.0
		 */
		protected $coder_limit_login_options = array();

		/**
		 * Stored logout in minutes
		 *
		 * @var int
		 * @access protected
		 * @since 1.0
		 */
		protected $coder_logout_duration = 30;

		/**
		 * Stored logout in seconds
		 *
		 * @var int
		 * @access protected
		 * @since 1.0
		 */
		protected $coder_logout_duration_seconds = 1800;

		/**
		 * Stored already login message
		 *
		 * @var string
		 * @access protected
		 * @since 1.0
		 */
		protected $coder_already_login_message = '<h1>The User with this username already login! </h1>';

		/**
		 * Stored logout message
		 *
		 * @var string
		 * @access protected
		 * @since 1.0
		 */
		protected $coder_force_logout_message = '<h1>The User with this username already logout ! Please Login to Continue. </h1>';

		/**
		 * check if admin is enable
		 *
		 * @var boolean
		 * @access protected
		 * @since 1.0
		 */
		protected $coder_enable_admin = false;

		/**
		 * Whether the wp_logout meta stamp is suppressed for the current force-logout.
		 *
		 * Set only around the already-login rejection so rejecting a second
		 * device does not stamp the account-wide logout flag (other wp_logout
		 * handlers still run normally).
		 *
		 * @var boolean
		 * @since 1.2.6
		 */
		protected $coder_suppress_logout_meta = false;

		/**
		 * Access this plugin’s working coder_instance
		 *
		 * @access public
		 * @since 1.0
		 * @return object of this class
		 */
		public static function coder_get_instance() {
			null === self::$coder_instance and self::$coder_instance = new self();
			return self::$coder_instance;
		}

		/**
		 * Used for regular plugin work
		 *
		 * @access public
		 * @since 1.0
		 *
		 * @return void
		 */
		public function coder_limit_login_init() {

			/*Basic variables initialization with filter*/
			$this->coder_limit_login_url     = plugin_dir_url( __FILE__ );
			$this->coder_limit_login_path    = plugin_dir_path( __FILE__ );
			$this->coder_limit_login_url     = apply_filters( 'coder_limit_login_url', $this->coder_limit_login_url );
			$this->coder_limit_login_path    = apply_filters( 'coder_limit_login_path', $this->coder_limit_login_path );
			$this->coder_limit_login_options = apply_filters( 'coder_limit_login_options', get_option( 'coder-limit-login-options' ) );
			if ( ! is_array( $this->coder_limit_login_options ) ) {
				$this->coder_limit_login_options = array();
			}
			if ( isset( $this->coder_limit_login_options['coder_logout_duration'] ) ) {
				// Clamp after filtering so legacy stored values and filter
				// return values (0, garbage) can never mean instant logout.
				$this->coder_logout_duration = max( 1, absint( apply_filters( 'coder_logout_duration', $this->coder_limit_login_options['coder_logout_duration'] ) ) );
			}
			if ( isset( $this->coder_limit_login_options['coder_already_login_message'] ) ) {
				$this->coder_already_login_message = apply_filters( 'coder_already_login_message', $this->coder_limit_login_options['coder_already_login_message'] );
			}
			if ( isset( $this->coder_limit_login_options['coder_force_logout_message'] ) ) {
				$this->coder_force_logout_message = apply_filters( 'coder_force_logout_message', $this->coder_limit_login_options['coder_force_logout_message'] );
			}

			$this->coder_logout_duration_seconds = (int) $this->coder_logout_duration * 60;
			if ( isset( $this->coder_limit_login_options['coder_enable_admin'] ) ) {
				$this->coder_enable_admin = ! empty( apply_filters( 'coder_enable_admin', $this->coder_limit_login_options['coder_enable_admin'] ) );
			}
			// Translations are loaded automatically by WordPress from the
			// Text Domain header + /languages directory (since WP 4.6).

			/*Hook before any function of class start */
			do_action( 'coder_limit_login_before' );

			/*Enqueue necessary styles and scripts (admin profile screens only).*/
			add_action( 'admin_enqueue_scripts', array( $this, 'coder_limit_login_enqueue_scripts' ), 12 );

			/*check if user is already login*/
			add_action( 'wp_login', array( $this, 'coder_check_if_already_user_active' ), 0, 1 );

			/*set current user active time*/
			add_action( 'init', array( $this, 'coder_set_current_user_active_time' ), 0 );

			/*make sure user is logout*/
			add_action( 'wp_logout', array( $this, 'coder_set_logout' ), 0, 1 );

			/*user profile show/edit*/
			add_action( 'show_user_profile', array( $this, 'coder_add_custom_user_profile_fields' ), 12, 1 );
			add_action( 'edit_user_profile', array( $this, 'coder_add_custom_user_profile_fields' ), 12, 1 );

			/*user profile save*/
			add_action( 'personal_options_update', array( $this, 'coder_save_custom_user_profile_fields' ), 12 );
			add_action( 'edit_user_profile_update', array( $this, 'coder_save_custom_user_profile_fields' ), 12 );

			/*adding column to user listing*/
			add_filter( 'manage_users_columns', array( $this, 'coder_modify_user_columns' ), 12 );

			/*adding content to new custom column*/
			add_filter( 'manage_users_custom_column', array( $this, 'coder_modify_user_column_content' ), 12, 3 );

			/*make column sortable*/
			add_filter( 'manage_users_sortable_columns', array( $this, 'coder_make_sortable_column' ), 12 );

			/*Actual function to make column sortable*/
			add_filter( 'pre_user_query', array( $this, 'coder_sortable_column_query' ), 12 );

			/*wp ajax handling*/
			add_action( 'wp_ajax_coder_destroy_sessions_ajax', array( $this, 'coder_destroy_sessions_ajax_callback' ), 12 );

			/*Setting admin menu*/
			require_once trailingslashit( $this->coder_limit_login_path ) . 'inc/coder-admin-menu.php';

			/*Hook before any function of class end */
			do_action( 'coder_limit_login_after' );
		}

		/**
		 * Constructor. Intentionally left empty and public.
		 *
		 * @access public
		 * @since 1.0
		 */
		public function __construct() {
			$this->coder_limit_login_version = defined( 'CODER_LIMIT_LOGIN_VERSION' ) ? CODER_LIMIT_LOGIN_VERSION : '1.2.8';
		}

		/**
		 * Load_textdomain
		 *
		 * @access public
		 * @since 1.0
		 *
		 * @return void
		 */
		public function coder_load_textdomain() {
			// Deprecated no-op since 1.2.6: translations are loaded
			// automatically by WordPress from the Text Domain header and
			// the /languages directory. Kept for backward compatibility.
		}


		/**
		 * Enqueue style and scripts at Theme Limit
		 *
		 * @access public
		 * @since 1.0
		 *
		 * @return void
		 */
		public function coder_limit_login_enqueue_scripts( $hook_suffix = '' ) {
			// The script is only used on the user profile screens (destroy
			// sessions button). Never enqueue on the frontend.
			if ( ! in_array( $hook_suffix, array( 'profile.php', 'user-edit.php' ), true ) ) {
				return;
			}

			wp_register_style( 'coder-limit-login-style', $this->coder_limit_login_url . '/assets/css/coder-limit-login.css', false, $this->coder_limit_login_version );
			wp_enqueue_style( 'coder-limit-login-style' );
			wp_register_script( 'coder-limit-login', $this->coder_limit_login_url . '/assets/js/coder-limit-login.js', array( 'jquery' ), $this->coder_limit_login_version, true );
			$coder_customizer_localization_array = array(
				'coder_limit_login_url' => $this->coder_limit_login_url,
				'ajax_url'              => admin_url( 'admin-ajax.php' ),
				'nonce'                 => wp_create_nonce( 'coder_destroy_sessions' ),
			);
			wp_localize_script( 'coder-limit-login', 'only-one-device-login-limit', $coder_customizer_localization_array );
			wp_enqueue_script( 'coder-limit-login' );
		}

		/**
		 * Logout function
		 *
		 * @access public
		 * @since 1.0
		 *
		 * @return void
		 */
		public function coder_force_logout( $coder_logout_message, $coder_suppress_logout_meta = false ) {
			nocache_headers();
			wp_clear_auth_cookie();
			$coder_previous_suppress                    = $this->coder_suppress_logout_meta;
			$this->coder_suppress_logout_meta           = $coder_suppress_logout_meta;
			try {
				do_action( 'wp_logout' );
			} finally {
				$this->coder_suppress_logout_meta = $coder_previous_suppress;
			}
			wp_die( wp_kses_post( (string) $coder_logout_message ), '', array( 'back_link' => true ) );
		}

		/**
		 * Coder Allow login
		 *
		 * @access public
		 * @since 1.0
		 *
		 * @return int
		 */
		public function coder_allow_login( $coder_login_user_id ) {
			$coder_current_time = current_time( 'timestamp' );
			update_user_meta( $coder_login_user_id, 'coder_first_time_login', 'no' );
			update_user_meta( $coder_login_user_id, 'coder_is_logout', 'no' );
			update_user_meta( $coder_login_user_id, 'coder_last_active_time', $coder_current_time );
			return $coder_login_user_id;
		}

		/**
		 * Logout function
		 *
		 * @access public
		 * @since 1.1
		 *
		 * @return void
		 */
		public function coder_destroy_sessions( $coder_user_id ) {
			$coder_user_id = (int) $coder_user_id;
			if ( $coder_user_id <= 0 || ! class_exists( 'WP_Session_Tokens' ) ) {
				return;
			}
			$coder_sessions = WP_Session_Tokens::get_instance( $coder_user_id );
			if ( $coder_user_id === get_current_user_id() ) {
				$coder_current_token = wp_get_session_token();
				// Never call destroy_others('') (tokenless contexts such as
				// app-password auth): core falls back to destroying ALL
				// sessions when the keep-token verifier is not found.
				if ( ! empty( $coder_current_token ) ) {
					$coder_sessions->destroy_others( $coder_current_token );
				}
			} else {
				$coder_sessions->destroy_all();
			}
		}
		/**
		 * Function to handle callback ajax
		 *
		 * @since 1.1
		 *
		 * @param null
		 * @return null
		 */
		function coder_destroy_sessions_ajax_callback() {
			check_ajax_referer( 'coder_destroy_sessions', 'security' );

			$coder_user_id = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
			if ( ! $coder_user_id || ! current_user_can( 'edit_user', $coder_user_id ) ) {
				wp_send_json_error( __( 'Unauthorized', 'only-one-device-login-limit' ), 403 );
			}

			$this->coder_destroy_sessions( $coder_user_id );
			wp_send_json_success( __( 'User Is InActive', 'only-one-device-login-limit' ) );
		}
		/**
		 * Store Last active time
		 *
		 * @access public
		 * @since 1.0
		 *
		 * @return void
		 */
		/**
		 * Whether the given user has the administrator role.
		 *
		 * @param object $coder_user_data WP_User object.
		 * @return boolean
		 */
		private function coder_is_administrator( $coder_user_data ): bool {
			return isset( $coder_user_data->roles ) && is_array( $coder_user_data->roles ) && in_array( 'administrator', $coder_user_data->roles, true );
		}

		public function coder_set_current_user_active_time() {

			$coder_login_user_data = wp_get_current_user();
			$coder_login_user_id   = $coder_login_user_data->ID;
			if ( ! $this->coder_enable_admin && $this->coder_is_administrator( $coder_login_user_data ) ) {
				$this->coder_allow_login( $coder_login_user_id );
				return;
			}
			if ( is_user_logged_in() ) {
				/*destroying other session*/
				$this->coder_destroy_sessions( get_current_user_id() );

				$coder_current_time     = current_time( 'timestamp' );
				$coder_last_active_time = (int) get_user_meta( $coder_login_user_id, 'coder_last_active_time', true );

				update_user_meta( $coder_login_user_id, 'coder_last_active_time', $coder_current_time );
				$coder_is_logout = get_user_meta( $coder_login_user_id, 'coder_is_logout', 'true' );

				update_user_meta( $coder_login_user_id, 'coder_first_time_login', 'no' );

				if ( 'yes' == $coder_is_logout ) {
					$this->coder_force_logout( $this->coder_force_logout_message );
				} elseif ( $coder_last_active_time > 0 && ( $coder_current_time - $coder_last_active_time ) > $this->coder_logout_duration_seconds ) {
					$this->coder_force_logout( $this->coder_force_logout_message );
				} else {
					// nothing to do
				}
			}
		}

		/**
		 * Check if user already active
		 *
		 * @access public
		 * @since 1.0
		 *
		 * @return void|array
		 */
		function coder_check_if_already_user_active( $coder_user_login_name ) {
			$coder_login_user_data = get_user_by( 'login', $coder_user_login_name );
			if ( ! $coder_login_user_data ) {
				return $coder_user_login_name;
			}

			$coder_login_user_id = $coder_login_user_data->ID;

			$coder_first_time_login = get_user_meta( $coder_login_user_id, 'coder_first_time_login', 'true' );
			$coder_last_active_time = (int) get_user_meta( $coder_login_user_id, 'coder_last_active_time', true );
			$coder_is_logout        = get_user_meta( $coder_login_user_id, 'coder_is_logout', 'true' );
			$coder_current_time     = current_time( 'timestamp' );

			if ( ! $this->coder_enable_admin && $this->coder_is_administrator( $coder_login_user_data ) ) {
				$this->coder_allow_login( $coder_login_user_id );
				return $coder_user_login_name;
			} elseif ( 'no' != $coder_first_time_login ) {
				$this->coder_allow_login( $coder_login_user_id );
				return $coder_user_login_name;
			} elseif ( 'yes' == $coder_is_logout ) {
				$this->coder_allow_login( $coder_login_user_id );
				return $coder_user_login_name;
			} elseif ( $coder_current_time - $coder_last_active_time > $this->coder_logout_duration_seconds ) {
				$this->coder_allow_login( $coder_login_user_id );
				return $coder_user_login_name;
			} elseif ( class_exists( 'WP_Session_Tokens' ) ) {
					$coder_sessions = WP_Session_Tokens::get_instance( $coder_login_user_id );
					/*Get all sessions of a user.*/

					$coder_get_sessions = $coder_sessions->get_all();
				if ( count( $coder_get_sessions ) > 1 ) {
					$this->coder_force_logout( $this->coder_already_login_message, true );
				}
			} else {
				$this->coder_force_logout( $this->coder_already_login_message, true );
			}
		}

		/**
		 * Set value when user logout
		 *
		 * @access public
		 * @since 1.0
		 *
		 * @return void
		 */
		function coder_set_logout( $coder_user_id = 0 ) {
			if ( $this->coder_suppress_logout_meta ) {
				return;
			}
			// Core wp_logout() sets the current user to 0 before firing the
			// action and passes the ID as an argument (since WP 5.5).
			$user_id = (int) $coder_user_id;
			if ( ! $user_id ) {
				$user_id = get_current_user_id();
			}
			if ( ! $user_id ) {
				return;
			}
			update_user_meta( $user_id, 'coder_is_logout', 'yes' );
		}

		/**
		 * Add fields while showing/editing user profile
		 *
		 * @access public
		 * @since 1.0
		 *
		 * @return void
		 */
		function coder_add_custom_user_profile_fields( $coder_login_user_data ) {
			?>
			<h3><?php esc_html_e( 'Is User Active', 'only-one-device-login-limit' ); ?></h3>
			<table class="form-table">
				<tr>
					<th>
						<label><?php esc_html_e( 'Is User Active', 'only-one-device-login-limit' ); ?></label>
					</th>
					<td id="coder-login-logout-status">
						<?php
						$coder_is_logout = get_user_meta( $coder_login_user_data->ID, 'coder_is_logout', 'true' );
						if ( $coder_is_logout != 'yes' ) {
							esc_html_e( 'Currently User Is Active', 'only-one-device-login-limit' );
							?>
							<br>
							<label for="coder_is_logout">
								<input type="checkbox" value="yes" id="coder_is_logout" name="coder_is_logout">
								<?php esc_html_e( 'Force User to Logout', 'only-one-device-login-limit' ); ?>
							</label>
							<?php
						} else {
							esc_html_e( 'User Is InActive', 'only-one-device-login-limit' );
						}
						if ( current_user_can( 'edit_user', $coder_login_user_data->ID ) ) {
							?>
							<br>
							<input type="hidden" id="coder-user-id" value="<?php echo esc_attr( $coder_login_user_data->ID ); ?>">
							<button type="button" id="coder-destroy-sessions" class="button"><?php esc_html_e( 'Destroy Sessions', 'only-one-device-login-limit' ); ?></button>
							<?php
						}
						?>
					</td>
				</tr>
			</table>
			<?php
		}

		/**
		 * Save added custom fields
		 *
		 * @access public
		 * @since 1.0
		 *
		 * @return void|integer
		 */
		function coder_save_custom_user_profile_fields( $user_id ) {
			if ( ! current_user_can( 'edit_user', $user_id ) || ! isset( $_POST['coder_is_logout'] ) ) {
				return $user_id;
			}
			$coder_logout_value = isset( $_POST['coder_is_logout'] ) && is_scalar( $_POST['coder_is_logout'] )
				&& 'yes' === sanitize_text_field( wp_unslash( (string) $_POST['coder_is_logout'] ) )
				? 'yes' : 'no';
			update_user_meta( $user_id, 'coder_is_logout', $coder_logout_value );

			if ( 'yes' === $coder_logout_value ) {
				$this->coder_destroy_sessions( $user_id );
			}
			return $user_id;
		}

		/**
		 * Adding additional columns to the users.php admin page
		 *
		 * @access public
		 * @since 1.0
		 *
		 * @return array
		 */
		function coder_modify_user_columns( $column ) {
			$column['coder_is_logout'] = __( 'User Status', 'only-one-device-login-limit' );// the new column
			return $column;
		}

		/**
		 * adding content to new custom column
		 *
		 * @access public
		 * @since 1.0
		 *
		 * @return array
		 */
		function coder_modify_user_column_content( $val, $column_name, $user_id ) {
			if ( 'coder_is_logout' !== $column_name ) {
				return $val;
			}
			$user = get_userdata( $user_id );
			if ( ! $user ) {
				return $val;
			}
			$coder_is_logout       = isset( $user->coder_is_logout ) ? (string) $user->coder_is_logout : '';
			$coder_last_active_raw = isset( $user->coder_last_active_time ) ? $user->coder_last_active_time : 0;
			$coder_last_active     = is_scalar( $coder_last_active_raw ) ? (int) $coder_last_active_raw : 0;
			$coder_when            = $coder_last_active > 0
				? esc_html( gmdate( 'Y-m-d, H:i:s', $coder_last_active ) )
				: esc_html__( 'Unavailable', 'only-one-device-login-limit' );

			if ( 'no' === $coder_is_logout ) {
				/* translators: %1$s is a line break, %2$s is the formatted last-active time. */
				$coder_message = sprintf( __( 'Currently Login. %1$s Last Active Time : %2$s', 'only-one-device-login-limit' ), '<br />', $coder_when );
			} else {
				/* translators: %1$s is a line break, %2$s is the formatted last-active time. */
				$coder_message = sprintf( __( 'User Currently Inactive. %1$s Last Active Time : %2$s', 'only-one-device-login-limit' ), '<br />', $coder_when );
			}
			return wp_kses_post( $coder_message );
		}

		/**
		 * Make the new column sortable
		 *
		 * @access public
		 * @since 1.0
		 *
		 * @return array
		 */
		function coder_make_sortable_column( $columns ) {
			$columns['coder_is_logout'] = 'coder_is_logout';
			return $columns;
		}

		/**
		 * Set query to sort the new column
		 *
		 * @access public
		 * @since 1.0
		 *
		 * @return void
		 */
		function coder_sortable_column_query( $userquery ) {
			if ( ! is_admin() ) {
				return;
			}
			$coder_orderby = isset( $userquery->query_vars['orderby'] ) ? $userquery->query_vars['orderby'] : '';
			if ( is_string( $coder_orderby ) && 'coder_is_logout' === $coder_orderby ) {// check if coder_is_logout is the column being sorted
				global $wpdb;
				$userquery->query_from   .= " LEFT OUTER JOIN $wpdb->usermeta AS alias ON ($wpdb->users.ID = alias.user_id) ";// note use of alias
				$userquery->query_where  .= " AND alias.meta_key = 'coder_is_logout' ";// which meta are we sorting with?
				$coder_order = isset( $userquery->query_vars['order'] ) && is_string( $userquery->query_vars['order'] ) ? strtoupper( $userquery->query_vars['order'] ) : 'DESC';
				$userquery->query_orderby = ' ORDER BY alias.meta_value ' . ( 'ASC' === $coder_order ? 'asc ' : 'desc ' );// set sort order
			}
		}

		/**
		 * Attached to activate_{ plugin_basename( __FILES__ ) } by register_activation_hook()
		 *
		 * @access public static
		 * @since 1.0
		 *
		 * @return void
		 */
		/**
		 * Default plugin options.
		 *
		 * @since 1.2.6
		 * @return array
		 */
		public static function coder_default_options(): array {
			return array(
				'coder_logout_duration'       => 30,
				'coder_enable_admin'          => false,
				// translators: %1$s and %2$s are opening/closing HTML tags (e.g. <h1> and </h1>).
				'coder_already_login_message' => sprintf( __( '%1$sThe User with this username already login!%2$s', 'only-one-device-login-limit' ), '<h1>', '</h1>' ),
				// translators: %1$s and %2$s are opening/closing HTML tags (e.g. <h1> and </h1>).
				'coder_force_logout_message'  => sprintf( __( '%1$sThe User with this username already logout ! Please Login to Continue.%2$s', 'only-one-device-login-limit' ), '<h1>', '</h1>' ),
			);
		}

		public static function plugin_activation() {
			// Only add defaults when no settings exist yet; never overwrite
			// an admin's existing configuration on reactivation.
			if ( false === get_option( 'coder-limit-login-options' ) ) {
				add_option( 'coder-limit-login-options', self::coder_default_options() );
			}
		}

		/**
		 * Removes all connection options
		 *
		 * @access public static
		 * @since 1.0
		 *
		 * @return void
		 */
		public static function plugin_deactivation() {
			delete_option( 'coder-limit-login-options' );
		}
	} /*END class Coder_Limit_Login*/

	/*Initialize class in after_setup_theme*/
	add_action( 'after_setup_theme', array( Coder_Limit_Login::coder_get_instance(), 'coder_limit_login_init' ) );

	register_activation_hook( __FILE__, array( 'Coder_Limit_Login', 'plugin_activation' ) );
	register_deactivation_hook( __FILE__, array( 'Coder_Limit_Login', 'plugin_deactivation' ) );

}/*END if(!class_exists('Coder_Limit_Login'))*/
