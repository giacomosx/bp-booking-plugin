<?php
/**
 * REST API Endpoints
 *
 * @package LessonBooking
 */

namespace LessonBooking;

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class RestAPI
 */
class RestAPI {

	/**
	 * API namespace
	 */
	const NAMESPACE = 'lesson-booking/v1';

	/**
	 * Single instance
	 *
	 * @var RestAPI
	 */
	private static $instance = null;

	/**
	 * Get singleton instance
	 *
	 * @return RestAPI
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
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register REST API routes
	 */
	public function register_routes() {
		// GET /lessons - List lessons
		register_rest_route(
			self::NAMESPACE,
			'/lessons',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_lessons' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'from'     => array(
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'to'       => array(
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'category' => array(
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);

		// GET /lessons/{id} - Single lesson
		register_rest_route(
			self::NAMESPACE,
			'/lessons/(?P<id>\d+)',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_lesson' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'id' => array(
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
					),
				),
			)
		);

		// POST /bookings - Create booking
		register_rest_route(
			self::NAMESPACE,
			'/bookings',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'create_booking' ),
				'permission_callback' => array( $this, 'check_nonce_permission' ),
				'args'                => array(
					'lesson_id' => array(
						'type'              => 'integer',
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
					'name'      => array(
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
					),
					'email'     => array(
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => 'sanitize_email',
					),
				),
			)
		);

		// GET /bookings/mine - User's bookings
		register_rest_route(
			self::NAMESPACE,
			'/bookings/mine',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_my_bookings' ),
				'permission_callback' => array( $this, 'check_user_logged_in' ),
			)
		);
	}

	/**
	 * Get lessons list
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response Response.
	 */
	public function get_lessons( $request ) {
		$from     = $request->get_param( 'from' );
		$to       = $request->get_param( 'to' );
		$category = $request->get_param( 'category' );

		$args = array(
			'post_type'      => 'lesson',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'meta_value',
			'meta_key'       => '_lesson_date',
			'order'          => 'ASC',
			'meta_query'     => array(
				array(
					'key'     => '_lesson_date',
					'value'   => current_time( 'Y-m-d' ),
					'compare' => '>=',
					'type'    => 'DATE',
				),
			),
		);

		// Filter by date range
		if ( $from && $to ) {
			$args['meta_query'] = array(
				'relation' => 'AND',
				array(
					'key'     => '_lesson_date',
					'value'   => $from,
					'compare' => '>=',
					'type'    => 'DATE',
				),
				array(
					'key'     => '_lesson_date',
					'value'   => $to,
					'compare' => '<=',
					'type'    => 'DATE',
				),
			);
		} elseif ( $from ) {
			$args['meta_query'][] = array(
				'key'     => '_lesson_date',
				'value'   => $from,
				'compare' => '>=',
				'type'    => 'DATE',
			);
		}

		// Filter by category
		if ( $category ) {
			$args['meta_query'][] = array(
				'key'   => '_lesson_category',
				'value' => $category,
			);
		}

		$lessons = get_posts( $args );
		$result  = array();

		foreach ( $lessons as $lesson ) {
			$result[] = $this->format_lesson( $lesson->ID );
		}

		return new \WP_REST_Response( $result, 200 );
	}

	/**
	 * Get single lesson
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response Response.
	 */
	public function get_lesson( $request ) {
		$lesson_id = $request->get_param( 'id' );
		$lesson    = get_post( $lesson_id );

		if ( ! $lesson || 'lesson' !== $lesson->post_type || 'publish' !== $lesson->post_status ) {
			return new \WP_REST_Response(
				array( 'error' => __( 'Lezione non trovata', 'lesson-booking' ) ),
				404
			);
		}

		return new \WP_REST_Response( $this->format_lesson( $lesson_id ), 200 );
	}

	/**
	 * Create booking
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response Response.
	 */
	public function create_booking( $request ) {
		$lesson_id = $request->get_param( 'lesson_id' );
		$name      = $request->get_param( 'name' );
		$email     = $request->get_param( 'email' );

		// Validate email
		if ( ! is_email( $email ) ) {
			return new \WP_REST_Response(
				array( 'error' => __( 'Email non valida', 'lesson-booking' ) ),
				400
			);
		}

		// Check if lesson exists
		$lesson = get_post( $lesson_id );
		if ( ! $lesson || 'lesson' !== $lesson->post_type || 'publish' !== $lesson->post_status ) {
			return new \WP_REST_Response(
				array( 'error' => __( 'Lezione non trovata', 'lesson-booking' ) ),
				404
			);
		}

		// Check if lesson is in the future
		$lesson_date = get_post_meta( $lesson_id, '_lesson_date', true );
		$lesson_time = get_post_meta( $lesson_id, '_lesson_time', true );

		if ( $lesson_date && $lesson_time ) {
			$lesson_datetime = strtotime( $lesson_date . ' ' . $lesson_time );
			if ( $lesson_datetime <= current_time( 'timestamp' ) ) {
				return new \WP_REST_Response(
					array( 'error' => __( 'La lezione è già passata', 'lesson-booking' ) ),
					400
				);
			}
		}

		// Check available spots
		$spots_remaining = (int) get_post_meta( $lesson_id, '_lesson_spots_remaining', true );
		if ( $spots_remaining <= 0 ) {
			return new \WP_REST_Response(
				array( 'error' => __( 'Nessun posto disponibile', 'lesson-booking' ) ),
				400
			);
		}

		// Create booking
		$booking = Booking::get_instance();
		$booking_id = $booking->create_booking( $lesson_id, $name, $email );

		if ( ! $booking_id ) {
			return new \WP_REST_Response(
				array( 'error' => __( 'Errore nella creazione della prenotazione', 'lesson-booking' ) ),
				500
			);
		}

		// Return booking data
		return new \WP_REST_Response(
			array(
				'success'    => true,
				'booking_id' => $booking_id,
				'message'    => __( 'Prenotazione creata con successo!', 'lesson-booking' ),
				'booking'    => array(
					'id'         => $booking_id,
					'lesson_id'  => $lesson_id,
					'name'       => $name,
					'email'      => $email,
					'status'     => 'pending',
				),
			),
			201
		);
	}

	/**
	 * Get current user's bookings
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response Response.
	 */
	public function get_my_bookings( $request ) {
		$current_user = wp_get_current_user();

		$args = array(
			'post_type'      => 'booking',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'meta_query'     => array(
				array(
					'key'   => '_booking_user_email',
					'value' => $current_user->user_email,
				),
			),
		);

		$bookings = get_posts( $args );
		$result   = array();

		foreach ( $bookings as $booking ) {
			$lesson_id = get_post_meta( $booking->ID, '_booking_lesson_id', true );
			$lesson    = get_post( $lesson_id );

			$result[] = array(
				'id'           => $booking->ID,
				'lesson'       => $lesson ? $this->format_lesson( $lesson_id ) : null,
				'status'       => get_post_meta( $booking->ID, '_booking_status', true ),
				'created'      => get_post_meta( $booking->ID, '_booking_created', true ),
			);
		}

		return new \WP_REST_Response( $result, 200 );
	}

	/**
	 * Format lesson data for API response
	 *
	 * @param int $lesson_id Lesson ID.
	 * @return array Formatted lesson data.
	 */
	private function format_lesson( $lesson_id ) {
		$lesson = get_post( $lesson_id );

		$date           = get_post_meta( $lesson_id, '_lesson_date', true );
		$time           = get_post_meta( $lesson_id, '_lesson_time', true );
		$duration       = get_post_meta( $lesson_id, '_lesson_duration', true );
		$max_spots      = get_post_meta( $lesson_id, '_lesson_max_spots', true );
		$spots_remaining = get_post_meta( $lesson_id, '_lesson_spots_remaining', true );
		$instructor     = get_post_meta( $lesson_id, '_lesson_instructor', true );
		$category       = get_post_meta( $lesson_id, '_lesson_category', true );

		return array(
			'id'              => $lesson->ID,
			'title'           => $lesson->post_title,
			'content'         => $lesson->post_content,
			'date'            => $date,
			'time'            => $time,
			'duration'        => (int) $duration,
			'instructor'      => $instructor,
			'category'        => $category,
			'spots_total'     => (int) $max_spots,
			'spots_remaining' => (int) $spots_remaining,
			'permalink'       => get_permalink( $lesson_id ),
		);
	}

	/**
	 * Check nonce permission for non-logged users
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return bool Permission granted.
	 */
	public function check_nonce_permission( $request ) {
		// Allow logged-in users
		if ( is_user_logged_in() ) {
			return true;
		}

		// Check nonce for non-logged users
		$nonce = $request->get_header( 'X-WP-Nonce' );
		if ( ! $nonce ) {
			$nonce = $request->get_param( '_wpnonce' );
		}

		return wp_verify_nonce( $nonce, 'wp_rest' );
	}

	/**
	 * Check if user is logged in
	 *
	 * @return bool User logged in.
	 */
	public function check_user_logged_in() {
		return is_user_logged_in();
	}
}