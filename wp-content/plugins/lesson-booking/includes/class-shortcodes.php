<?php
/**
 * Shortcodes Handler
 *
 * @package LessonBooking
 */

namespace LessonBooking;

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Shortcodes
 */
class Shortcodes {

	/**
	 * Single instance
	 *
	 * @var Shortcodes
	 */
	private static $instance = null;

	/**
	 * Track if assets are enqueued
	 *
	 * @var bool
	 */
	private $assets_enqueued = false;

	/**
	 * Get singleton instance
	 *
	 * @return Shortcodes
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
		add_shortcode( 'lesson_calendar', array( $this, 'render_calendar' ) );
		add_shortcode( 'lesson_list', array( $this, 'render_list' ) );
	}

	/**
	 * Render calendar shortcode
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string Shortcode output.
	 */
	public function render_calendar( $atts ) {
		// Enqueue assets only once
		if ( ! $this->assets_enqueued ) {
			$this->enqueue_calendar_assets();
			$this->assets_enqueued = true;
		}

		// Parse attributes
		$atts = shortcode_atts(
			array(
				'category' => '',
			),
			$atts,
			'lesson_calendar'
		);

		ob_start();
		include LESSON_BOOKING_PLUGIN_DIR . 'templates/shortcode-calendar.php';
		return ob_get_clean();
	}

	/**
	 * Render lesson list shortcode
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string Shortcode output.
	 */
	public function render_list( $atts ) {
		// Parse attributes
		$atts = shortcode_atts(
			array(
				'count'    => 5,
				'category' => '',
			),
			$atts,
			'lesson_list'
		);

		$count    = absint( $atts['count'] );
		$category = sanitize_text_field( $atts['category'] );

		// Get lessons
		$args = array(
			'post_type'      => 'lesson',
			'post_status'    => 'publish',
			'posts_per_page' => $count,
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

		if ( $category ) {
			$args['meta_query'][] = array(
				'key'   => '_lesson_category',
				'value' => $category,
			);
		}

		$lessons = get_posts( $args );

		ob_start();
		?>
		<div class="lesson-booking-list">
			<?php if ( empty( $lessons ) ) : ?>
				<p><?php esc_html_e( 'Nessuna lezione disponibile al momento.', 'lesson-booking' ); ?></p>
			<?php else : ?>
				<ul class="lessons-list">
					<?php foreach ( $lessons as $lesson ) :
						$date            = get_post_meta( $lesson->ID, '_lesson_date', true );
						$time            = get_post_meta( $lesson->ID, '_lesson_time', true );
						$instructor      = get_post_meta( $lesson->ID, '_lesson_instructor', true );
						$spots_remaining = get_post_meta( $lesson->ID, '_lesson_spots_remaining', true );
					?>
						<li class="lesson-item">
							<div class="lesson-item-header">
								<h3 class="lesson-title">
									<a href="<?php echo esc_url( get_permalink( $lesson->ID ) ); ?>">
										<?php echo esc_html( $lesson->post_title ); ?>
									</a>
								</h3>
							</div>
							<div class="lesson-item-meta">
								<?php if ( $date ) : ?>
									<span class="lesson-date">
										<strong><?php esc_html_e( 'Data:', 'lesson-booking' ); ?></strong>
										<?php echo esc_html( date_i18n( 'd/m/Y', strtotime( $date ) ) ); ?>
									</span>
								<?php endif; ?>

								<?php if ( $time ) : ?>
									<span class="lesson-time">
										<strong><?php esc_html_e( 'Ora:', 'lesson-booking' ); ?></strong>
										<?php echo esc_html( $time ); ?>
									</span>
								<?php endif; ?>

								<?php if ( $instructor ) : ?>
									<span class="lesson-instructor">
										<strong><?php esc_html_e( 'Istruttore:', 'lesson-booking' ); ?></strong>
										<?php echo esc_html( $instructor ); ?>
									</span>
								<?php endif; ?>

								<span class="lesson-spots">
									<strong><?php esc_html_e( 'Posti disponibili:', 'lesson-booking' ); ?></strong>
									<?php echo esc_html( $spots_remaining ); ?>
								</span>
							</div>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>

		<style>
			.lesson-booking-list {
				margin: 20px 0;
			}
			.lessons-list {
				list-style: none;
				margin: 0;
				padding: 0;
			}
			.lesson-item {
				padding: 15px;
				margin-bottom: 15px;
				border: 1px solid #cccccc;
				border-radius: 3px;
				background-color: #ffffff;
				transition: all 0.3s;
			}
			.lesson-item:hover {
				box-shadow: 0 2px 4px rgba(0,0,0,0.1);
			}
			.lesson-item-header {
				margin-bottom: 10px;
			}
			.lesson-title {
				margin: 0;
				font-size: 1.25rem;
				font-weight: 500;
			}
			.lesson-title a {
				color: #CC3366;
				text-decoration: none;
			}
			.lesson-title a:hover {
				color: #333366;
			}
			.lesson-item-meta {
				display: flex;
				flex-wrap: wrap;
				gap: 15px;
				font-size: 0.9rem;
				color: #666666;
			}
			.lesson-item-meta strong {
				color: #333333;
			}
		</style>
		<?php
		return ob_get_clean();
	}

	/**
	 * Enqueue calendar assets
	 */
	private function enqueue_calendar_assets() {
		// Enqueue FullCalendar from CDN
		wp_enqueue_style(
			'fullcalendar',
			'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.css',
			array(),
			'6.1.10'
		);

		wp_enqueue_script(
			'fullcalendar',
			'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js',
			array(),
			'6.1.10',
			true
		);

		// Enqueue custom calendar CSS
		wp_enqueue_style(
			'lesson-booking-calendar',
			LESSON_BOOKING_PLUGIN_URL . 'assets/css/lesson-calendar.css',
			array( 'fullcalendar' ),
			LESSON_BOOKING_VERSION
		);

		// Enqueue custom calendar JS
		wp_enqueue_script(
			'lesson-booking-calendar',
			LESSON_BOOKING_PLUGIN_URL . 'assets/js/lesson-calendar.js',
			array( 'fullcalendar', 'wp-api' ),
			LESSON_BOOKING_VERSION,
			true
		);

		// Localize script with data
		wp_localize_script(
			'lesson-booking-calendar',
			'lessonBookingData',
			array(
				'apiUrl'   => rest_url( 'lesson-booking/v1' ),
				'nonce'    => wp_create_nonce( 'wp_rest' ),
				'strings'  => array(
					'bookNow'            => __( 'Prenota Ora', 'lesson-booking' ),
					'name'               => __( 'Nome', 'lesson-booking' ),
					'email'              => __( 'Email', 'lesson-booking' ),
					'submit'             => __( 'Prenota', 'lesson-booking' ),
					'cancel'             => __( 'Chiudi', 'lesson-booking' ),
					'date'               => __( 'Data', 'lesson-booking' ),
					'time'               => __( 'Ora', 'lesson-booking' ),
					'duration'           => __( 'Durata', 'lesson-booking' ),
					'instructor'         => __( 'Istruttore', 'lesson-booking' ),
					'spotsRemaining'     => __( 'Posti disponibili', 'lesson-booking' ),
					'minutes'            => __( 'minuti', 'lesson-booking' ),
					'successMessage'     => __( 'Prenotazione effettuata con successo!', 'lesson-booking' ),
					'errorMessage'       => __( 'Si è verificato un errore. Riprova.', 'lesson-booking' ),
					'requiredFields'     => __( 'Compila tutti i campi richiesti.', 'lesson-booking' ),
					'invalidEmail'       => __( 'Inserisci un indirizzo email valido.', 'lesson-booking' ),
				),
			)
		);
	}
}