<?php
/**
 * Admin Lessons Page Template
 *
 * @package LessonBooking
 */

namespace LessonBooking;

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Get filters
$filters = array(
	'status'    => isset( $_GET['filter_status'] ) ? sanitize_text_field( wp_unslash( $_GET['filter_status'] ) ) : 'publish',
	'date_from' => isset( $_GET['filter_date_from'] ) ? sanitize_text_field( wp_unslash( $_GET['filter_date_from'] ) ) : '',
);

// Get lessons
$lessons = Admin::get_lessons_for_admin( $filters );
?>

<div class="wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Gestione Lezioni', 'lesson-booking' ); ?></h1>
	<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=lesson' ) ); ?>" class="page-title-action">
		<?php esc_html_e( 'Aggiungi Nuova', 'lesson-booking' ); ?>
	</a>
	<hr class="wp-header-end">

	<!-- Filters -->
	<div class="lesson-booking-filters">
		<form method="get" action="">
			<input type="hidden" name="page" value="lesson-booking">

			<label for="filter_status"><?php esc_html_e( 'Stato:', 'lesson-booking' ); ?></label>
			<select name="filter_status" id="filter_status">
				<option value="all" <?php selected( $filters['status'], 'all' ); ?>><?php esc_html_e( 'Tutti', 'lesson-booking' ); ?></option>
				<option value="publish" <?php selected( $filters['status'], 'publish' ); ?>><?php esc_html_e( 'Pubblicato', 'lesson-booking' ); ?></option>
				<option value="draft" <?php selected( $filters['status'], 'draft' ); ?>><?php esc_html_e( 'Bozza', 'lesson-booking' ); ?></option>
			</select>

			<label for="filter_date_from"><?php esc_html_e( 'Data da:', 'lesson-booking' ); ?></label>
			<input type="date" name="filter_date_from" id="filter_date_from" value="<?php echo esc_attr( $filters['date_from'] ); ?>">

			<button type="submit" class="button"><?php esc_html_e( 'Filtra', 'lesson-booking' ); ?></button>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=lesson-booking' ) ); ?>" class="button">
				<?php esc_html_e( 'Resetta', 'lesson-booking' ); ?>
			</a>
		</form>
	</div>

	<!-- Lessons table -->
	<?php if ( empty( $lessons ) ) : ?>
		<p><?php esc_html_e( 'Nessuna lezione trovata.', 'lesson-booking' ); ?></p>
	<?php else : ?>
		<table class="wp-list-table widefat fixed striped lesson-booking-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Titolo', 'lesson-booking' ); ?></th>
					<th><?php esc_html_e( 'Data', 'lesson-booking' ); ?></th>
					<th><?php esc_html_e( 'Ora', 'lesson-booking' ); ?></th>
					<th><?php esc_html_e( 'Durata', 'lesson-booking' ); ?></th>
					<th><?php esc_html_e( 'Docente', 'lesson-booking' ); ?></th>
					<th><?php esc_html_e( 'Categoria', 'lesson-booking' ); ?></th>
					<th><?php esc_html_e( 'Posti', 'lesson-booking' ); ?></th>
					<th><?php esc_html_e( 'Prenotazioni', 'lesson-booking' ); ?></th>
					<th><?php esc_html_e( 'Stato', 'lesson-booking' ); ?></th>
					<th><?php esc_html_e( 'Azioni', 'lesson-booking' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $lessons as $lesson ) :
					$date            = get_post_meta( $lesson->ID, '_lesson_date', true );
					$time            = get_post_meta( $lesson->ID, '_lesson_time', true );
					$duration        = get_post_meta( $lesson->ID, '_lesson_duration', true );
					$instructor      = get_post_meta( $lesson->ID, '_lesson_instructor', true );
					$category        = get_post_meta( $lesson->ID, '_lesson_category', true );
					$max_spots       = get_post_meta( $lesson->ID, '_lesson_max_spots', true );
					$spots_remaining = get_post_meta( $lesson->ID, '_lesson_spots_remaining', true );

					// Count bookings
					$bookings_count = count( Booking::get_instance()->get_lesson_bookings( $lesson->ID ) );
				?>
				<tr>
					<td>
						<strong>
							<a href="<?php echo esc_url( get_edit_post_link( $lesson->ID ) ); ?>">
								<?php echo esc_html( $lesson->post_title ); ?>
							</a>
						</strong>
					</td>
					<td><?php echo $date ? esc_html( date_i18n( 'd/m/Y', strtotime( $date ) ) ) : '-'; ?></td>
					<td><?php echo $time ? esc_html( $time ) : '-'; ?></td>
					<td><?php echo $duration ? esc_html( $duration . ' min' ) : '-'; ?></td>
					<td><?php echo $instructor ? esc_html( $instructor ) : '-'; ?></td>
					<td><?php echo $category ? esc_html( ucfirst( $category ) ) : '-'; ?></td>
					<td><?php echo esc_html( $spots_remaining . '/' . $max_spots ); ?></td>
					<td>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=lesson-bookings&lesson_id=' . $lesson->ID ) ); ?>">
							<?php echo esc_html( $bookings_count ); ?>
						</a>
					</td>
					<td>
						<?php
						$status_labels = array(
							'publish' => __( 'Pubblicato', 'lesson-booking' ),
							'draft'   => __( 'Bozza', 'lesson-booking' ),
							'pending' => __( 'In attesa', 'lesson-booking' ),
						);
						echo esc_html( $status_labels[ $lesson->post_status ] ?? $lesson->post_status );
						?>
					</td>
					<td>
						<a href="<?php echo esc_url( get_edit_post_link( $lesson->ID ) ); ?>" class="button button-small">
							<?php esc_html_e( 'Modifica', 'lesson-booking' ); ?>
						</a>
						<a href="<?php echo esc_url( get_permalink( $lesson->ID ) ); ?>" class="button button-small" target="_blank">
							<?php esc_html_e( 'Visualizza', 'lesson-booking' ); ?>
						</a>
					</td>
				</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
</div>