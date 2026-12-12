<?php
// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Coder_Limit_Login_Admin_Menu_Setting' ) ) {
	/**
	 * Class for Limit login Admin Menu and Setting
	 *
	 * @package Coder Limit Login Framework
	 * @subpackage Coder Limit Login Admin Menu Setting
	 * @since 1.0
	 */
	class Coder_Limit_Login_Admin_Menu_Setting {
		/*Basic variables for class*/

		/**
		 * Option saved value.
		 *
		 * @var array
		 * @access protected
		 * @since 1.0
		 */
		protected $coder_limit_login_options = array();

		/**
		 * Coder_Limit_Login_Admin_Menu_Setting instance.
		 *
		 * @see coder_get_instance()
		 * @var object
		 * @access protected
		 * @since 1.0
		 */
		protected static $coder_instance = null;


		/**
		 * Access Coder_Limit_Login_Admin_Menu_Setting working coder_instance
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
		 * Used for regular plugin work.
		 *
		 * @access public
		 * @since 1.0
		 *
		 * @return void
		 */
		public function coder_admin_menu_init() {

			/*Hook before any function of class start */
			do_action( 'coder_admin_menu_before' );

			$this->coder_limit_login_options = get_option( 'coder-limit-login-options' );

			/*Adding menu page*/
			add_action( 'admin_menu', array( $this, 'coder_admin_submenu' ), 12 );

			/*Adding coder register setting*/
			add_action( 'admin_init', array( $this, 'coder_register_setting' ), 12 );

			/*Hook before any function of class end */
			do_action( 'coder_admin_menu_after' );
		}

		/**
		 * Constructor. Intentionally left empty and public.
		 *
		 * @access public
		 * @since 1.0
		 */
		public function __construct() { }

		/**
		 * Add submenu in general options
		 *
		 * @access public
		 * @since 1.0
		 *
		 * @return void
		 */
		public function coder_admin_submenu() {
			add_submenu_page(
				'options-general.php',
				__( 'Coder limit login', 'only-one-device-login-limit' ),
				__( 'Coder limit login', 'only-one-device-login-limit' ),
				'manage_options',
				'coder-limit-login-setting',
				array( $this, 'coder_submenu_page' )
			);
			/*add_submenu_page( $parent_slug, $page_title, $menu_title, $capability, $menu_slug, $function );*/
		}
		/**
		 * Add form fields in Coder limit login page
		 *
		 * @access public
		 * @since 1.0
		 *
		 * @return void
		 */
		public function coder_submenu_page() {
			?>
			<div class="wrap">
				<h2><?php esc_html_e( 'Coder limit login Settings', 'only-one-device-login-limit' ); ?></h2>
				<br />
				<form method="post" enctype="multipart/form-data" action="options.php">
					<?php
					settings_fields( 'coder-limit-login-optiongroup' );
					do_settings_sections( 'coder_limit_login_page' );
					submit_button();
					?>
				</form>
			</div>
			<?php
		}

		/**
		 * Add setting sections and fields
		 *
		 * @access public
		 * @since 1.0
		 *
		 * @return void
		 */
		public function coder_register_setting() {
			$coder_defaults = class_exists( 'Coder_Limit_Login' ) ? Coder_Limit_Login::coder_default_options() : array();
			register_setting(
				'coder-limit-login-optiongroup',
				'coder-limit-login-options',
				array(
					'type'              => 'array',
					'sanitize_callback' => array( $this, 'coder_sanitize_callback' ),
					'default'           => $coder_defaults,
				)
			);
			/*register_setting( $option_group, $option_name, $args )*/

			add_settings_section(
				'coder-limit-login-general',
				__( 'Coder limit login general setting', 'only-one-device-login-limit' ),
				array( $this, 'coder_print_section_info' ),
				'coder_limit_login_page'
			);
			/*add_settings_section( $id, $title, $callback, $page )*/

			add_settings_field(
				'coder_logout_duration',
				'<label for="coder_logout_duration">' . __( 'Auto Logout Duration', 'only-one-device-login-limit' ) . '</label>',
				array( $this, 'coder_logout_duration' ),
				'coder_limit_login_page',
				'coder-limit-login-general'
			);
			// add_settings_field ( id , field title , callback function , menu page slug , settings section , [arguments] )

			add_settings_field(
				'coder_enable_admin',
				'<label for="coder_enable_admin">' . __( 'Enable for Admin', 'only-one-device-login-limit' ) . '</label>',
				array( $this, 'coder_enable_admin' ),
				'coder_limit_login_page',
				'coder-limit-login-general'
			);

			add_settings_field(
				'coder_force_logout_message',
				'<label for="coder_force_logout_message">' . __( 'Already logout message', 'only-one-device-login-limit' ) . '</label>',
				array( $this, 'coder_force_logout_message' ),
				'coder_limit_login_page',
				'coder-limit-login-general'
			);

			add_settings_field(
				'coder_already_login_message',
				'<label for="coder_already_login_message">' . __( 'Already login message', 'only-one-device-login-limit' ) . '</label>',
				array( $this, 'coder_already_login_message' ),
				'coder_limit_login_page',
				'coder-limit-login-general'
			);
		}

		/**
		 * Validate options values
		 *
		 * @access public
		 * @since 1.0
		 *
		 * @param object $coder_input
		 * @return Array
		 */
		public function coder_sanitize_callback( $coder_input ) {
			$coder_defaults = class_exists( 'Coder_Limit_Login' ) ? Coder_Limit_Login::coder_default_options() : array(
				'coder_logout_duration'       => 30,
				'coder_enable_admin'          => false,
				'coder_already_login_message' => '',
				'coder_force_logout_message'  => '',
			);
			if ( ! is_array( $coder_input ) ) {
				return $coder_defaults;
			}

			$sanitized = array();
			$sanitized['coder_logout_duration'] = isset( $coder_input['coder_logout_duration'] ) && is_scalar( $coder_input['coder_logout_duration'] )
				? max( 1, absint( $coder_input['coder_logout_duration'] ) )
				: $coder_defaults['coder_logout_duration'];
			$sanitized['coder_enable_admin'] = ! empty( $coder_input['coder_enable_admin'] );
			$sanitized['coder_already_login_message'] = isset( $coder_input['coder_already_login_message'] ) && is_scalar( $coder_input['coder_already_login_message'] )
				? wp_kses_post( (string) $coder_input['coder_already_login_message'] )
				: $coder_defaults['coder_already_login_message'];
			$sanitized['coder_force_logout_message'] = isset( $coder_input['coder_force_logout_message'] ) && is_scalar( $coder_input['coder_force_logout_message'] )
				? wp_kses_post( (string) $coder_input['coder_force_logout_message'] )
				: $coder_defaults['coder_force_logout_message'];

			return $sanitized;
		}

		/**
		 * Display section info
		 *
		 * @access public
		 * @since 1.0
		 *
		 * @param null
		 * @return void
		 */
		public function coder_print_section_info() {
			echo '<hr />';
		}

		/**
		 * Display coder logout duration fields
		 *
		 * @access public
		 * @since 1.0
		 *
		 * @param null
		 * @return void
		 */
		public function coder_logout_duration() {
			$coder_value = isset( $this->coder_limit_login_options['coder_logout_duration'] ) ? esc_attr( $this->coder_limit_login_options['coder_logout_duration'] ) : '';
			echo '<input type="text" id="coder_logout_duration" name="coder-limit-login-options[coder_logout_duration]" value="' . esc_attr( $coder_value ) . '" /> minutes';
		}

		/**
		 * Display coder enable admin fields
		 *
		 * @access public
		 * @since 1.0
		 *
		 * @param null
		 * @return void
		 */
		public function coder_enable_admin() {
			$coder_value = isset( $this->coder_limit_login_options['coder_enable_admin'] ) ? esc_attr( $this->coder_limit_login_options['coder_enable_admin'] ) : '';
			echo '<input type="checkbox" id="coder_enable_admin" name="coder-limit-login-options[coder_enable_admin]" ' . checked( ! empty( $coder_value ), true, false ) . ' />';
		}

		/**
		 * Display coder force logout info fields
		 *
		 * @access public
		 * @since 1.0
		 *
		 * @param null
		 * @return void
		 */
		public function coder_force_logout_message() {
			$coder_value = isset( $this->coder_limit_login_options['coder_force_logout_message'] ) ? esc_textarea( $this->coder_limit_login_options['coder_force_logout_message'] ) : '';
			echo "<textarea name='coder-limit-login-options[coder_force_logout_message]' id='coder-limit-login-options[coder_force_logout_message]' cols='50' rows='8'>" . esc_textarea( $coder_value ) . '</textarea>';
		}

		/**
		 * Display coder force logout info fields
		 *
		 * @access public
		 * @since 1.0
		 *
		 * @param null
		 * @return void
		 */
		public function coder_already_login_message() {
			$coder_value = isset( $this->coder_limit_login_options['coder_already_login_message'] ) ? esc_textarea( $this->coder_limit_login_options['coder_already_login_message'] ) : '';
			echo "<textarea name='coder-limit-login-options[coder_already_login_message]' id='coder-limit-login-options[coder_already_login_message]' cols='50' rows='8'>" . esc_textarea( $coder_value ) . '</textarea>';
		}
	} /*END class Coder_Limit_Login_Admin_Menu_Setting*/

	/*Initialize class after admin_init*/
	$coder_admin_menu = new Coder_Limit_Login_Admin_Menu_Setting();
	$coder_admin_menu->coder_admin_menu_init();
	// add_action( 'admin_init', array ( Coder_Limit_Login_Admin_Menu_Setting::coder_get_instance(), 'coder_admin_menu_init' ));

}/*END if(!class_exists('Coder_Limit_Login_Admin_Menu_Setting'))*/
