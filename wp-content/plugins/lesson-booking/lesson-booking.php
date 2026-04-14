<?php
/**
 * Plugin Name: Lesson Booking
 * Plugin URI: https://breakpointsurfschool.com
 * Description: Sistema completo di gestione prenotazioni lezioni con calendario interattivo, API REST e pannello amministrativo.
 * Version: 1.0.0
 * Author: Breakpoint Dev Team
 * Author URI: https://breakpointsurfschool.com
 * Text Domain: lesson-booking
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License: GPL v3 or later
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 */

namespace LessonBooking;

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Define plugin constants
define( 'LESSON_BOOKING_VERSION', '1.0.0' );
define( 'LESSON_BOOKING_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'LESSON_BOOKING_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'LESSON_BOOKING_PLUGIN_FILE', __FILE__ );

/**
 * Main plugin class
 */
class LessonBookingPlugin {

	/**
	 * Single instance of the class
	 *
	 * @var LessonBookingPlugin
	 */
	private static $instance = null;

	/**
	 * Get singleton instance
	 *
	 * @return LessonBookingPlugin
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor
	 */
	private function __construct() {
		$this->load_dependencies();
		$this->init_hooks();
	}

	/**
	 * Load required files
	 */
	private function load_dependencies() {
		require_once LESSON_BOOKING_PLUGIN_DIR . 'includes/class-post-types.php';
		require_once LESSON_BOOKING_PLUGIN_DIR . 'includes/class-booking.php';
		require_once LESSON_BOOKING_PLUGIN_DIR . 'includes/class-rest-api.php';
		require_once LESSON_BOOKING_PLUGIN_DIR . 'includes/class-admin.php';
		require_once LESSON_BOOKING_PLUGIN_DIR . 'includes/class-shortcodes.php';
	}

	/**
	 * Initialize WordPress hooks
	 */
	private function init_hooks() {
		// Activation/Deactivation hooks
		register_activation_hook( LESSON_BOOKING_PLUGIN_FILE, array( $this, 'activate' ) );
		register_deactivation_hook( LESSON_BOOKING_PLUGIN_FILE, array( $this, 'deactivate' ) );

		// Initialize components
		add_action( 'plugins_loaded', array( $this, 'init_components' ) );

		// Load text domain
		add_action( 'init', array( $this, 'load_textdomain' ) );
	}

	/**
	 * Initialize plugin components
	 */
	public function init_components() {
		// Initialize post types and metaboxes
		PostTypes::get_instance();

		// Initialize admin pages
		if ( is_admin() ) {
			Admin::get_instance();
		}

		// Initialize REST API
		RestAPI::get_instance();

		// Initialize shortcodes
		Shortcodes::get_instance();
	}

	/**
	 * Plugin activation
	 */
	public function activate() {
		// Register post types
		PostTypes::get_instance()->register_post_types();

		// Flush rewrite rules
		flush_rewrite_rules();

		// Set default options if needed
		if ( ! get_option( 'lesson_booking_version' ) ) {
			update_option( 'lesson_booking_version', LESSON_BOOKING_VERSION );
		}
	}

	/**
	 * Plugin deactivation
	 */
	public function deactivate() {
		// Flush rewrite rules
		flush_rewrite_rules();
	}

	/**
	 * Load plugin text domain for translations
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'lesson-booking',
			false,
			dirname( plugin_basename( LESSON_BOOKING_PLUGIN_FILE ) ) . '/languages'
		);
	}
}

// Initialize the plugin
LessonBookingPlugin::get_instance();
