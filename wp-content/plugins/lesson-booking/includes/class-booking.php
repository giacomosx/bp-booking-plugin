<?php
/**
 * Booking Logic Handler
 *
 * @package LessonBooking
 */

namespace LessonBooking;

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Booking
 */
class Booking {

	/**
	 * Single instance
	 *
	 * @var Booking
	 */
	private static $instance = null;

	/**
	 * Get singleton instance
	 *
	 * @return Booking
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
		// Hook into booking status changes
		add_action( 'transition_post_status', array( $this, 'on_booking_status_change' ), 10, 3 );
	}

	/**
	 * Create a new booking
	 *
	 * @param int    $lesson_id Lesson ID.
	 * @param string $name User name.
	 * @param string $email User email.
	 * @return int|false Booking ID on success, false on failure.
	 */
	public function create_booking( $lesson_id, $name, $email ) {
		// Validate inputs
		$lesson_id = absint( $lesson_id );
		$name      = sanitize_text_field( $name );
		$email     = sanitize_email( $email );

		if ( ! $lesson_id || empty( $name ) || ! is_email( $email ) ) {
			return false;
		}

		// Check if lesson exists and is published
		$lesson = get_post( $lesson_id );
		if ( ! $lesson || 'lesson' !== $lesson->post_type || 'publish' !== $lesson->post_status ) {
			return false;
		}

		// Check if lesson is in the future
		$lesson_date = get_post_meta( $lesson_id, '_lesson_date', true );
		$lesson_time = get_post_meta( $lesson_id, '_lesson_time', true );

		if ( $lesson_date && $lesson_time ) {
			$lesson_datetime = strtotime( $lesson_date . ' ' . $lesson_time );
			if ( $lesson_datetime <= current_time( 'timestamp' ) ) {
				return false;
			}
		}

		// Atomic check and decrement spots
		global $wpdb;
		$wpdb->query( 'START TRANSACTION' );

		$spots_remaining = (int) get_post_meta( $lesson_id, '_lesson_spots_remaining', true );

		if ( $spots_remaining <= 0 ) {
			$wpdb->query( 'ROLLBACK' );
			return false;
		}

		// Decrement spots
		$new_spots = $spots_remaining - 1;
		update_post_meta( $lesson_id, '_lesson_spots_remaining', $new_spots );

		// Create booking post
		$booking_title = sprintf(
			/* translators: 1: user name, 2: lesson title */
			__( 'Prenotazione - %1$s per %2$s', 'lesson-booking' ),
			$name,
			$lesson->post_title
		);

		$booking_data = array(
			'post_title'   => $booking_title,
			'post_type'    => 'booking',
			'post_status'  => 'publish',
			'post_parent'  => $lesson_id,
		);

		$booking_id = wp_insert_post( $booking_data );

		if ( is_wp_error( $booking_id ) || ! $booking_id ) {
			// Rollback on error
			update_post_meta( $lesson_id, '_lesson_spots_remaining', $spots_remaining );
			$wpdb->query( 'ROLLBACK' );
			return false;
		}

		// Save booking meta
		update_post_meta( $booking_id, '_booking_lesson_id', $lesson_id );
		update_post_meta( $booking_id, '_booking_user_name', $name );
		update_post_meta( $booking_id, '_booking_user_email', $email );
		update_post_meta( $booking_id, '_booking_status', 'pending' );
		update_post_meta( $booking_id, '_booking_created', current_time( 'mysql' ) );

		$wpdb->query( 'COMMIT' );

		// Send confirmation email
		$this->send_booking_email( $booking_id, 'created' );

		return $booking_id;
	}

	/**
	 * Update booking status
	 *
	 * @param int    $booking_id Booking ID.
	 * @param string $status New status (pending|confirmed|cancelled).
	 * @return bool Success.
	 */
	public function update_booking_status( $booking_id, $status ) {
		$booking_id = absint( $booking_id );
		$status     = sanitize_text_field( $status );

		if ( ! $booking_id || ! in_array( $status, array( 'pending', 'confirmed', 'cancelled' ), true ) ) {
			return false;
		}

		$old_status = get_post_meta( $booking_id, '_booking_status', true );

		if ( $old_status === $status ) {
			return true;
		}

		// Handle spot restoration for cancelled bookings
		if ( 'cancelled' === $status && 'cancelled' !== $old_status ) {
			$lesson_id = get_post_meta( $booking_id, '_booking_lesson_id', true );
			if ( $lesson_id ) {
				$spots_remaining = (int) get_post_meta( $lesson_id, '_lesson_spots_remaining', true );
				update_post_meta( $lesson_id, '_lesson_spots_remaining', $spots_remaining + 1 );
			}
		}

		update_post_meta( $booking_id, '_booking_status', $status );

		// Send status change email
		$this->send_booking_email( $booking_id, 'status_changed' );

		return true;
	}

	/**
	 * Send booking email
	 *
	 * @param int    $booking_id Booking ID.
	 * @param string $type Email type (created|status_changed).
	 */
	public function send_booking_email( $booking_id, $type = 'created' ) {
		$booking_id = absint( $booking_id );

		$lesson_id  = get_post_meta( $booking_id, '_booking_lesson_id', true );
		$user_name  = get_post_meta( $booking_id, '_booking_user_name', true );
		$user_email = get_post_meta( $booking_id, '_booking_user_email', true );
		$status     = get_post_meta( $booking_id, '_booking_status', true );

		if ( ! $lesson_id || ! $user_email ) {
			return;
		}

		$lesson = get_post( $lesson_id );
		if ( ! $lesson ) {
			return;
		}

		$lesson_date     = get_post_meta( $lesson_id, '_lesson_date', true );
		$lesson_time     = get_post_meta( $lesson_id, '_lesson_time', true );
		$lesson_duration = get_post_meta( $lesson_id, '_lesson_duration', true );
		$instructor      = get_post_meta( $lesson_id, '_lesson_instructor', true );

		// Prepare email data
		$email_data = array(
			'user_name'       => $user_name,
			'lesson_title'    => $lesson->post_title,
			'lesson_date'     => $lesson_date ? date_i18n( 'd/m/Y', strtotime( $lesson_date ) ) : '',
			'lesson_time'     => $lesson_time,
			'lesson_duration' => $lesson_duration,
			'instructor'      => $instructor,
			'status'          => $status,
			'booking_id'      => $booking_id,
		);

		// Get email template
		ob_start();
		include LESSON_BOOKING_PLUGIN_DIR . 'templates/email-confirmation.php';
		$message = ob_get_clean();

		// Email subject
		if ( 'created' === $type ) {
			$subject = sprintf(
				/* translators: %s: lesson title */
				__( 'Conferma Prenotazione - %s', 'lesson-booking' ),
				$lesson->post_title
			);
		} else {
			$subject = sprintf(
				/* translators: %s: lesson title */
				__( 'Aggiornamento Prenotazione - %s', 'lesson-booking' ),
				$lesson->post_title
			);
		}

		// Email headers
		$headers = array(
			'Content-Type: text/html; charset=UTF-8',
			'From: ' . get_bloginfo( 'name' ) . ' <' . get_bloginfo( 'admin_email' ) . '>',
		);

		// Send email
		wp_mail( $user_email, $subject, $message, $headers );
	}

	/**
	 * Handle booking status transitions
	 *
	 * @param string   $new_status New post status.
	 * @param string   $old_status Old post status.
	 * @param \WP_Post $post Post object.
	 */
	public function on_booking_status_change( $new_status, $old_status, $post ) {
		if ( 'booking' !== $post->post_type ) {
			return;
		}

		// Handle booking deletion/trash
		if ( 'trash' === $new_status && 'trash' !== $old_status ) {
			$this->update_booking_status( $post->ID, 'cancelled' );
		}
	}

	/**
	 * Get bookings for a lesson
	 *
	 * @param int    $lesson_id Lesson ID.
	 * @param string $status Filter by status (optional).
	 * @return array Bookings.
	 */
	public function get_lesson_bookings( $lesson_id, $status = '' ) {
		$args = array(
			'post_type'      => 'booking',
			'post_parent'    => absint( $lesson_id ),
			'posts_per_page' => -1,
			'post_status'    => 'publish',
		);

		if ( $status ) {
			$args['meta_query'] = array(
				array(
					'key'   => '_booking_status',
					'value' => sanitize_text_field( $status ),
				),
			);
		}

		$bookings = get_posts( $args );

		$result = array();
		foreach ( $bookings as $booking ) {
			$result[] = array(
				'id'         => $booking->ID,
				'name'       => get_post_meta( $booking->ID, '_booking_user_name', true ),
				'email'      => get_post_meta( $booking->ID, '_booking_user_email', true ),
				'status'     => get_post_meta( $booking->ID, '_booking_status', true ),
				'created'    => get_post_meta( $booking->ID, '_booking_created', true ),
			);
		}

		return $result;
	}
}