<?php
/**
 * Admin Bookings Page Template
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
	'lesson_id' => isset( $_GET['lesson_id'] ) ? absint( $_GET['lesson_id'] ) : 0,
	'status'    => isset( $_GET['filter_status'] ) ? sanitize_text_field( wp_unslash( $_GET['filter_status'] ) ) : 'all',
);

// Get bookings
$bookings = Admin::get_bookings_for_admin( $filters );

// Get all lessons for filter dropdown
$all_lessons = get_posts( array(
	'post_type'      => 'lesson',
	'posts_per_page' => -1,
	'post_status'    => 'publish',
	'orderby'        => 'meta_value',
	'meta_key'       => '_lesson_date',
	'order'          => 'DESC',
) );
?>

<div class="wrap">
	<h1><?php esc_html_e( 'Prenotazioni', 'lesson-booking' ); ?></h1>
	<hr class="wp-header-end">

	<?php if ( isset( $_GET['updated'] ) ) : ?>
		<div class="notice notice-success is-dismissible">
			<p><?php esc_html_e( 'Stato prenotazione aggiornato con successo!', 'lesson-booking' ); ?></p>
		</div>
	<?php endif; ?>

	<!-- Filters -->
	<div class="lesson-booking-filters">
		<form method="get" action="">
			<input type="hidden" name="page" value="lesson-bookings">

			<label for="lesson_id"><?php esc_html_e( 'Lezione:', 'lesson-booking' ); ?></label>
			<select name="lesson_id" id="lesson_id">
				<option value="0"><?php esc_html_e( 'Tutte le lezioni', 'lesson-booking' ); ?></option>
				<?php foreach ( $all_lessons as $lesson ) : ?>
					<option value="<?php echo esc_attr( $lesson->ID ); ?>" <?php selected( $filters['lesson_id'], $lesson->ID ); ?>>
						<?php
						$lesson_date = get_post_meta( $lesson->ID, '_lesson_date', true );
						echo esc_html( $lesson->post_title . ' - ' . date_i18n( 'd/m/Y', strtotime( $lesson_date ) ) );
						?>
					</option>
				<?php endforeach; ?>
			</select>

			<label for="filter_status"><?php esc_html_e( 'Stato:', 'lesson-booking' ); ?></label>
			<select name="filter_status" id="filter_status">
				<option value="all" <?php selected( $filters['status'], 'all' ); ?>><?php esc_html_e( 'Tutti', 'lesson-booking' ); ?></option>
				<option value="pending" <?php selected( $filters['status'], 'pending' ); ?>><?php esc_html_e( 'In attesa', 'lesson-booking' ); ?></option>
				<option value="confirmed" <?php selected( $filters['status'], 'confirmed' ); ?>><?php esc_html_e( 'Confermato', 'lesson-booking' ); ?></option>
				<option value="cancelled" <?php selected( $filters['status'], 'cancelled' ); ?>><?php esc_html_e( 'Annullato', 'lesson-booking' ); ?></option>
			</select>

			<button type="submit" class="button"><?php esc_html_e( 'Filtra', 'lesson-booking' ); ?></button>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=lesson-bookings' ) ); ?>" class="button">
				<?php esc_html_e( 'Resetta', 'lesson-booking' ); ?>
			</a>

			<?php
			$export_url = add_query_arg( array(
				'action'         => 'export_bookings',
				'_wpnonce'       => wp_create_nonce( 'export_bookings' ),
				'lesson_id'      => $filters['lesson_id'],
				'booking_status' => $filters['status'],
			), admin_url( 'admin.php' ) );
			?>
			<a href="<?php echo esc_url( $export_url ); ?>" class="button button-primary">
				<?php esc_html_e( 'Esporta CSV', 'lesson-booking' ); ?>
			</a>
		</form>
	</div>

	<!-- Bookings table -->
	<?php if ( empty( $bookings ) ) : ?>
		<p><?php esc_html_e( 'Nessuna prenotazione trovata.', 'lesson-booking' ); ?></p>
	<?php else : ?>
		<table class="wp-list-table widefat fixed striped lesson-booking-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'ID', 'lesson-booking' ); ?></th>
					<th><?php esc_html_e( 'Nome', 'lesson-booking' ); ?></th>
					<th><?php esc_html_e( 'Email', 'lesson-booking' ); ?></th>
					<th><?php esc_html_e( 'Lezione', 'lesson-booking' ); ?></th>
					<th><?php esc_html_e( 'Data Lezione', 'lesson-booking' ); ?></th>
					<th><?php esc_html_e( 'Stato', 'lesson-booking' ); ?></th>
					<th><?php esc_html_e( 'Data Creazione', 'lesson-booking' ); ?></th>
					<th><?php esc_html_e( 'Azioni', 'lesson-booking' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $bookings as $booking ) :
					$lesson_id = get_post_meta( $booking->ID, '_booking_lesson_id', true );
					$name      = get_post_meta( $booking->ID, '_booking_user_name', true );
					$email     = get_post_meta( $booking->ID, '_booking_user_email', true );
					$status    = get_post_meta( $booking->ID, '_booking_status', true );
					$created   = get_post_meta( $booking->ID, '_booking_created', true );

					$lesson      = get_post( $lesson_id );
					$lesson_date = get_post_meta( $lesson_id, '_lesson_date', true );

					$status_classes = array(
						'pending'   => 'status-pending',
						'confirmed' => 'status-confirmed',
						'cancelled' => 'status-cancelled',
					);

					$status_labels = array(
						'pending'   => __( 'In attesa', 'lesson-booking' ),
						'confirmed' => __( 'Confermato', 'lesson-booking' ),
						'cancelled' => __( 'Annullato', 'lesson-booking' ),
					);
				?>
				<tr>
					<td><?php echo esc_html( $booking->ID ); ?></td>
					<td><strong><?php echo esc_html( $name ); ?></strong></td>
					<td><?php echo esc_html( $email ); ?></td>
					<td>
						<?php if ( $lesson ) : ?>
							<a href="<?php echo esc_url( get_edit_post_link( $lesson->ID ) ); ?>">
								<?php echo esc_html( $lesson->post_title ); ?>
							</a>
						<?php else : ?>
							-
						<?php endif; ?>
					</td>
					<td><?php echo $lesson_date ? esc_html( date_i18n( 'd/m/Y', strtotime( $lesson_date ) ) ) : '-'; ?></td>
					<td>
						<span class="status-badge <?php echo esc_attr( $status_classes[ $status ] ?? '' ); ?>">
							<?php echo esc_html( $status_labels[ $status ] ?? $status ); ?>
						</span>
					</td>
					<td><?php echo $created ? esc_html( date_i18n( 'd/m/Y H:i', strtotime( $created ) ) ) : '-'; ?></td>
					<td>
						<?php if ( 'pending' === $status ) : ?>
							<a href="<?php
								echo esc_url( wp_nonce_url(
									admin_url( 'admin.php?page=lesson-bookings&action=change_booking_status&booking_id=' . $booking->ID . '&status=confirmed' ),
									'change_booking_status'
								) );
							?>" class="button button-small button-primary">
								<?php esc_html_e( 'Conferma', 'lesson-booking' ); ?>
							</a>
							<a href="<?php
								echo esc_url( wp_nonce_url(
									admin_url( 'admin.php?page=lesson-bookings&action=change_booking_status&booking_id=' . $booking->ID . '&status=cancelled' ),
									'change_booking_status'
								) );
							?>" class="button button-small">
								<?php esc_html_e( 'Annulla', 'lesson-booking' ); ?>
							</a>
						<?php elseif ( 'confirmed' === $status ) : ?>
							<a href="<?php
								echo esc_url( wp_nonce_url(
									admin_url( 'admin.php?page=lesson-bookings&action=change_booking_status&booking_id=' . $booking->ID . '&status=cancelled' ),
									'change_booking_status'
								) );
							?>" class="button button-small">
								<?php esc_html_e( 'Annulla', 'lesson-booking' ); ?>
							</a>
						<?php elseif ( 'cancelled' === $status ) : ?>
							<a href="<?php
								echo esc_url( wp_nonce_url(
									admin_url( 'admin.php?page=lesson-bookings&action=change_booking_status&booking_id=' . $booking->ID . '&status=confirmed' ),
									'change_booking_status'
								) );
							?>" class="button button-small">
								<?php esc_html_e( 'Riattiva', 'lesson-booking' ); ?>
							</a>
						<?php endif; ?>
					</td>
				</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
</div>