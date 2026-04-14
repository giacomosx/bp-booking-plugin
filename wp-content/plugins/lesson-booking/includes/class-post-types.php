<?php
/**
 * Custom Post Types Registration
 *
 * @package LessonBooking
 */

namespace LessonBooking;

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PostTypes
 */
class PostTypes {

	/**
	 * Single instance
	 *
	 * @var PostTypes
	 */
	private static $instance = null;

	/**
	 * Get singleton instance
	 *
	 * @return PostTypes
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
		add_action( 'init', array( $this, 'register_post_types' ) );
		add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
		add_action( 'save_post_lesson', array( $this, 'save_lesson_meta' ) );
	}

	/**
	 * Register custom post types
	 */
	public function register_post_types() {
		// Register Lesson CPT
		$lesson_labels = array(
			'name'                  => __( 'Lezioni', 'lesson-booking' ),
			'singular_name'         => __( 'Lezione', 'lesson-booking' ),
			'menu_name'             => __( 'Lezioni', 'lesson-booking' ),
			'add_new'               => __( 'Aggiungi Nuova', 'lesson-booking' ),
			'add_new_item'          => __( 'Aggiungi Nuova Lezione', 'lesson-booking' ),
			'edit_item'             => __( 'Modifica Lezione', 'lesson-booking' ),
			'new_item'              => __( 'Nuova Lezione', 'lesson-booking' ),
			'view_item'             => __( 'Visualizza Lezione', 'lesson-booking' ),
			'search_items'          => __( 'Cerca Lezioni', 'lesson-booking' ),
			'not_found'             => __( 'Nessuna lezione trovata', 'lesson-booking' ),
			'not_found_in_trash'    => __( 'Nessuna lezione nel cestino', 'lesson-booking' ),
			'all_items'             => __( 'Tutte le Lezioni', 'lesson-booking' ),
		);

		$lesson_args = array(
			'labels'              => $lesson_labels,
			'public'              => true,
			'publicly_queryable'  => true,
			'show_ui'             => true,
			'show_in_menu'        => false, // Gestito dalla classe Admin
			'show_in_rest'        => true,
			'query_var'           => true,
			'rewrite'             => array( 'slug' => 'lezione' ),
			'capability_type'     => 'post',
			'has_archive'         => true,
			'hierarchical'        => false,
			'menu_position'       => 20,
			'menu_icon'           => 'dashicons-calendar-alt',
			'supports'            => array( 'title', 'editor', 'thumbnail' ),
		);

		register_post_type( 'lesson', $lesson_args );

		// Register Booking CPT
		$booking_labels = array(
			'name'                  => __( 'Prenotazioni', 'lesson-booking' ),
			'singular_name'         => __( 'Prenotazione', 'lesson-booking' ),
			'menu_name'             => __( 'Prenotazioni', 'lesson-booking' ),
			'add_new'               => __( 'Aggiungi Nuova', 'lesson-booking' ),
			'add_new_item'          => __( 'Aggiungi Nuova Prenotazione', 'lesson-booking' ),
			'edit_item'             => __( 'Modifica Prenotazione', 'lesson-booking' ),
			'new_item'              => __( 'Nuova Prenotazione', 'lesson-booking' ),
			'view_item'             => __( 'Visualizza Prenotazione', 'lesson-booking' ),
			'search_items'          => __( 'Cerca Prenotazioni', 'lesson-booking' ),
			'not_found'             => __( 'Nessuna prenotazione trovata', 'lesson-booking' ),
			'not_found_in_trash'    => __( 'Nessuna prenotazione nel cestino', 'lesson-booking' ),
			'all_items'             => __( 'Tutte le Prenotazioni', 'lesson-booking' ),
		);

		$booking_args = array(
			'labels'              => $booking_labels,
			'public'              => false,
			'publicly_queryable'  => false,
			'show_ui'             => true,
			'show_in_menu'        => false, // Gestito dalla classe Admin
			'show_in_rest'        => true,
			'query_var'           => true,
			'capability_type'     => 'post',
			'has_archive'         => false,
			'hierarchical'        => false,
			'menu_position'       => 21,
			'menu_icon'           => 'dashicons-tickets-alt',
			'supports'            => array( 'title' ),
		);

		register_post_type( 'booking', $booking_args );
	}

	/**
	 * Add metaboxes
	 */
	public function add_meta_boxes() {
		add_meta_box(
			'lesson_details',
			__( 'Dettagli Lezione', 'lesson-booking' ),
			array( $this, 'render_lesson_metabox' ),
			'lesson',
			'normal',
			'high'
		);
	}

	/**
	 * Render lesson metabox
	 *
	 * @param \WP_Post $post Current post object.
	 */
	public function render_lesson_metabox( $post ) {
		// Add nonce for security
		wp_nonce_field( 'lesson_details_nonce', 'lesson_details_nonce_field' );

		// Get current values
		$date           = get_post_meta( $post->ID, '_lesson_date', true );
		$time           = get_post_meta( $post->ID, '_lesson_time', true );
		$duration       = get_post_meta( $post->ID, '_lesson_duration', true ) ?: 60;
		$max_spots      = get_post_meta( $post->ID, '_lesson_max_spots', true ) ?: 10;
		$spots_remaining = get_post_meta( $post->ID, '_lesson_spots_remaining', true ) ?: $max_spots;
		$instructor     = get_post_meta( $post->ID, '_lesson_instructor', true );
		$category       = get_post_meta( $post->ID, '_lesson_category', true );

		?>
		<style>
			.lesson-meta-row {
				margin-bottom: 1rem;
				display: flex;
				align-items: center;
			}
			.lesson-meta-row label {
				display: inline-block;
				width: 180px;
				font-weight: 600;
			}
			.lesson-meta-row input,
			.lesson-meta-row select {
				max-width: 300px;
			}
		</style>

		<div class="lesson-meta-row">
			<label for="lesson_date"><?php esc_html_e( 'Data:', 'lesson-booking' ); ?></label>
			<input type="date" id="lesson_date" name="lesson_date" value="<?php echo esc_attr( $date ); ?>" required>
		</div>

		<div class="lesson-meta-row">
			<label for="lesson_time"><?php esc_html_e( 'Ora Inizio:', 'lesson-booking' ); ?></label>
			<input type="time" id="lesson_time" name="lesson_time" value="<?php echo esc_attr( $time ); ?>" required>
		</div>

		<div class="lesson-meta-row">
			<label for="lesson_duration"><?php esc_html_e( 'Durata (minuti):', 'lesson-booking' ); ?></label>
			<input type="number" id="lesson_duration" name="lesson_duration" value="<?php echo esc_attr( $duration ); ?>" min="15" step="15" required>
		</div>

		<div class="lesson-meta-row">
			<label for="lesson_max_spots"><?php esc_html_e( 'Posti Massimi:', 'lesson-booking' ); ?></label>
			<input type="number" id="lesson_max_spots" name="lesson_max_spots" value="<?php echo esc_attr( $max_spots ); ?>" min="1" required>
		</div>

		<div class="lesson-meta-row">
			<label for="lesson_spots_remaining"><?php esc_html_e( 'Posti Rimanenti:', 'lesson-booking' ); ?></label>
			<input type="number" id="lesson_spots_remaining" name="lesson_spots_remaining" value="<?php echo esc_attr( $spots_remaining ); ?>" min="0" max="<?php echo esc_attr( $max_spots ); ?>">
			<small style="margin-left: 10px; color: #666;"><?php esc_html_e( 'Viene aggiornato automaticamente con le prenotazioni', 'lesson-booking' ); ?></small>
		</div>

		<div class="lesson-meta-row">
			<label for="lesson_instructor"><?php esc_html_e( 'Nome Docente:', 'lesson-booking' ); ?></label>
			<input type="text" id="lesson_instructor" name="lesson_instructor" value="<?php echo esc_attr( $instructor ); ?>">
		</div>

		<div class="lesson-meta-row">
			<label for="lesson_category"><?php esc_html_e( 'Categoria:', 'lesson-booking' ); ?></label>
			<select id="lesson_category" name="lesson_category">
				<option value=""><?php esc_html_e( 'Seleziona categoria', 'lesson-booking' ); ?></option>
				<option value="surf" <?php selected( $category, 'surf' ); ?>><?php esc_html_e( 'Surf', 'lesson-booking' ); ?></option>
				<option value="sup" <?php selected( $category, 'sup' ); ?>><?php esc_html_e( 'SUP', 'lesson-booking' ); ?></option>
				<option value="windsurf" <?php selected( $category, 'windsurf' ); ?>><?php esc_html_e( 'Windsurf', 'lesson-booking' ); ?></option>
				<option value="kitesurf" <?php selected( $category, 'kitesurf' ); ?>><?php esc_html_e( 'Kitesurf', 'lesson-booking' ); ?></option>
			</select>
		</div>
		<?php
	}

	/**
	 * Save lesson metabox data
	 *
	 * @param int $post_id Post ID.
	 */
	public function save_lesson_meta( $post_id ) {
		// Verify nonce
		if ( ! isset( $_POST['lesson_details_nonce_field'] ) ||
		     ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['lesson_details_nonce_field'] ) ), 'lesson_details_nonce' ) ) {
			return;
		}

		// Check autosave
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		// Check permissions
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// Save fields
		$fields = array(
			'lesson_date'            => 'sanitize_text_field',
			'lesson_time'            => 'sanitize_text_field',
			'lesson_duration'        => 'absint',
			'lesson_max_spots'       => 'absint',
			'lesson_spots_remaining' => 'absint',
			'lesson_instructor'      => 'sanitize_text_field',
			'lesson_category'        => 'sanitize_text_field',
		);

		foreach ( $fields as $field => $sanitize_callback ) {
			if ( isset( $_POST[ $field ] ) ) {
				$value = call_user_func( $sanitize_callback, wp_unslash( $_POST[ $field ] ) );
				update_post_meta( $post_id, '_' . $field, $value );
			}
		}
	}
}