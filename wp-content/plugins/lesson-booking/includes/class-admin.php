<?php
/**
 * Admin Pages Handler
 *
 * @package LessonBooking
 */

namespace LessonBooking;

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Admin
 */
class Admin {

	/**
	 * Single instance
	 *
	 * @var Admin
	 */
	private static $instance = null;

	/**
	 * Get singleton instance
	 *
	 * @return Admin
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
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		add_action( 'admin_init', array( $this, 'handle_admin_actions' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_styles' ) );
	}

	/**
	 * Add admin menu pages
	 */
	public function add_admin_menu() {
		// Main menu
		add_menu_page(
			__( 'Gestione Lezioni', 'lesson-booking' ),
			__( 'Lezioni', 'lesson-booking' ),
			'manage_options',
			'lesson-booking',
			array( $this, 'render_lessons_page' ),
			'dashicons-calendar-alt',
			20
		);

		// Lessons submenu
		add_submenu_page(
			'lesson-booking',
			__( 'Gestione Lezioni', 'lesson-booking' ),
			__( 'Tutte le Lezioni', 'lesson-booking' ),
			'manage_options',
			'lesson-booking',
			array( $this, 'render_lessons_page' )
		);

		// Bookings submenu
		add_submenu_page(
			'lesson-booking',
			__( 'Prenotazioni', 'lesson-booking' ),
			__( 'Prenotazioni', 'lesson-booking' ),
			'manage_options',
			'lesson-bookings',
			array( $this, 'render_bookings_page' )
		);

		// Add "New Lesson" submenu
		add_submenu_page(
			'lesson-booking',
			__( 'Nuova Lezione', 'lesson-booking' ),
			__( 'Nuova Lezione', 'lesson-booking' ),
			'manage_options',
			'post-new.php?post_type=lesson'
		);
	}

	/**
	 * Enqueue admin styles
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_admin_styles( $hook ) {
		if ( strpos( $hook, 'lesson-booking' ) !== false ) {
			?>
			<style>
				.lesson-booking-table {
					width: 100%;
					border-collapse: collapse;
					margin-top: 20px;
				}
				.lesson-booking-table th,
				.lesson-booking-table td {
					padding: 12px;
					text-align: left;
					border-bottom: 1px solid #ddd;
				}
				.lesson-booking-table th {
					background-color: #f1f1f1;
					font-weight: 600;
				}
				.lesson-booking-table tr:hover {
					background-color: #f9f9f9;
				}
				.lesson-booking-filters {
					background: #fff;
					padding: 15px;
					margin: 20px 0;
					border: 1px solid #ddd;
					border-radius: 3px;
				}
				.lesson-booking-filters label {
					margin-right: 10px;
					font-weight: 600;
				}
				.lesson-booking-filters input,
				.lesson-booking-filters select {
					margin-right: 15px;
					padding: 5px 10px;
				}
				.status-badge {
					display: inline-block;
					padding: 4px 8px;
					border-radius: 3px;
					font-size: 12px;
					font-weight: 600;
				}
				.status-pending {
					background: #fff3cd;
					color: #856404;
				}
				.status-confirmed {
					background: #d4edda;
					color: #155724;
				}
				.status-cancelled {
					background: #f8d7da;
					color: #721c24;
				}
			</style>
			<?php
		}
	}

	/**
	 * Render lessons management page
	 */
	public function render_lessons_page() {
		include LESSON_BOOKING_PLUGIN_DIR . 'templates/admin-lessons.php';
	}

	/**
	 * Render bookings management page
	 */
	public function render_bookings_page() {
		include LESSON_BOOKING_PLUGIN_DIR . 'templates/admin-bookings.php';
	}

	/**
	 * Handle admin actions (status changes, exports)
	 */
	public function handle_admin_actions() {
		// Handle booking status change
		if ( isset( $_GET['action'] ) && 'change_booking_status' === $_GET['action'] ) {
			if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'change_booking_status' ) ) {
				wp_die( esc_html__( 'Errore di sicurezza', 'lesson-booking' ) );
			}

			$booking_id = isset( $_GET['booking_id'] ) ? absint( $_GET['booking_id'] ) : 0;
			$status     = isset( $_GET['status'] ) ? sanitize_text_field( wp_unslash( $_GET['status'] ) ) : '';

			if ( $booking_id && $status ) {
				$booking = Booking::get_instance();
				$booking->update_booking_status( $booking_id, $status );

				wp_safe_redirect( admin_url( 'admin.php?page=lesson-bookings&updated=1' ) );
				exit;
			}
		}

		// Handle CSV export
		if ( isset( $_GET['action'] ) && 'export_bookings' === $_GET['action'] ) {
			if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'export_bookings' ) ) {
				wp_die( esc_html__( 'Errore di sicurezza', 'lesson-booking' ) );
			}

			$this->export_bookings_csv();
			exit;
		}
	}

	/**
	 * Export bookings to CSV
	 */
	private function export_bookings_csv() {
		$lesson_id = isset( $_GET['lesson_id'] ) ? absint( $_GET['lesson_id'] ) : 0;
		$status    = isset( $_GET['booking_status'] ) ? sanitize_text_field( wp_unslash( $_GET['booking_status'] ) ) : '';

		// Get bookings
		$args = array(
			'post_type'      => 'booking',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);

		$meta_query = array();

		if ( $lesson_id ) {
			$args['post_parent'] = $lesson_id;
		}

		if ( $status ) {
			$meta_query[] = array(
				'key'   => '_booking_status',
				'value' => $status,
			);
		}

		if ( ! empty( $meta_query ) ) {
			$args['meta_query'] = $meta_query;
		}

		$bookings = get_posts( $args );

		// Set headers for CSV download
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=prenotazioni-' . gmdate( 'Y-m-d-H-i-s' ) . '.csv' );

		// Output CSV
		$output = fopen( 'php://output', 'w' );

		// Add BOM for UTF-8
		fprintf( $output, chr(0xEF) . chr(0xBB) . chr(0xBF) );

		// Headers
		fputcsv( $output, array( 'ID', 'Nome', 'Email', 'Lezione', 'Data Lezione', 'Stato', 'Data Creazione' ) );

		// Data
		foreach ( $bookings as $booking ) {
			$lesson_id     = get_post_meta( $booking->ID, '_booking_lesson_id', true );
			$name          = get_post_meta( $booking->ID, '_booking_user_name', true );
			$email         = get_post_meta( $booking->ID, '_booking_user_email', true );
			$status        = get_post_meta( $booking->ID, '_booking_status', true );
			$created       = get_post_meta( $booking->ID, '_booking_created', true );

			$lesson        = get_post( $lesson_id );
			$lesson_title  = $lesson ? $lesson->post_title : '';
			$lesson_date   = get_post_meta( $lesson_id, '_lesson_date', true );

			fputcsv( $output, array(
				$booking->ID,
				$name,
				$email,
				$lesson_title,
				$lesson_date,
				$status,
				$created,
			) );
		}

		fclose( $output );
	}

	/**
	 * Get lessons for admin list
	 *
	 * @param array $filters Filters array.
	 * @return array Lessons.
	 */
	public static function get_lessons_for_admin( $filters = array() ) {
		$args = array(
			'post_type'      => 'lesson',
			'posts_per_page' => -1,
			'orderby'        => 'meta_value',
			'meta_key'       => '_lesson_date',
			'order'          => 'ASC',
		);

		// Apply filters
		if ( ! empty( $filters['status'] ) && 'all' !== $filters['status'] ) {
			$args['post_status'] = sanitize_text_field( $filters['status'] );
		} else {
			$args['post_status'] = array( 'publish', 'draft', 'pending' );
		}

		if ( ! empty( $filters['date_from'] ) ) {
			$args['meta_query'][] = array(
				'key'     => '_lesson_date',
				'value'   => sanitize_text_field( $filters['date_from'] ),
				'compare' => '>=',
				'type'    => 'DATE',
			);
		}

		return get_posts( $args );
	}

	/**
	 * Get bookings for admin list
	 *
	 * @param array $filters Filters array.
	 * @return array Bookings.
	 */
	public static function get_bookings_for_admin( $filters = array() ) {
		$args = array(
			'post_type'      => 'booking',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);

		$meta_query = array();

		if ( ! empty( $filters['lesson_id'] ) ) {
			$args['post_parent'] = absint( $filters['lesson_id'] );
		}

		if ( ! empty( $filters['status'] ) && 'all' !== $filters['status'] ) {
			$meta_query[] = array(
				'key'   => '_booking_status',
				'value' => sanitize_text_field( $filters['status'] ),
			);
		}

		if ( ! empty( $meta_query ) ) {
			$args['meta_query'] = $meta_query;
		}

		return get_posts( $args );
	}
}