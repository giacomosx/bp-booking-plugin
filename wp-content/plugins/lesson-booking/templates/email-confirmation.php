<?php
/**
 * Email Confirmation Template
 *
 * @package LessonBooking
 * Available variables: $email_data array with user_name, lesson_title, lesson_date, lesson_time, lesson_duration, instructor, status, booking_id
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$site_name = get_bloginfo( 'name' );
$site_url  = home_url();

// Status labels
$status_labels = array(
	'pending'   => __( 'In attesa di conferma', 'lesson-booking' ),
	'confirmed' => __( 'Confermata', 'lesson-booking' ),
	'cancelled' => __( 'Annullata', 'lesson-booking' ),
);

$status_label = $status_labels[ $email_data['status'] ] ?? $email_data['status'];

// Colors matching theme
$primary_color   = '#CC3366';
$text_color      = '#333333';
$border_color    = '#cccccc';
$bg_light        = '#f9f9f9';
?>
<!DOCTYPE html>
<html>
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?php echo esc_html( $site_name ); ?> - <?php esc_html_e( 'Conferma Prenotazione', 'lesson-booking' ); ?></title>
</head>
<body style="margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; background-color: #ffffff; color: <?php echo esc_attr( $text_color ); ?>; line-height: 1.5;">

	<table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #ffffff;">
		<tr>
			<td align="center" style="padding: 40px 20px;">

				<!-- Container -->
				<table width="600" cellpadding="0" cellspacing="0" border="0" style="max-width: 600px; width: 100%; background-color: #ffffff; border: 1px solid <?php echo esc_attr( $border_color ); ?>; border-radius: 3px;">

					<!-- Header -->
					<tr>
						<td style="padding: 30px; text-align: center; background-color: <?php echo esc_attr( $bg_light ); ?>; border-bottom: 1px solid <?php echo esc_attr( $border_color ); ?>;">
							<h1 style="margin: 0; font-size: 24px; font-weight: 500; color: <?php echo esc_attr( $text_color ); ?>;">
								<?php echo esc_html( $site_name ); ?>
							</h1>
						</td>
					</tr>

					<!-- Content -->
					<tr>
						<td style="padding: 30px;">

							<p style="margin: 0 0 20px 0; font-size: 16px;">
								<?php
								/* translators: %s: user name */
								echo esc_html( sprintf( __( 'Ciao %s,', 'lesson-booking' ), $email_data['user_name'] ) );
								?>
							</p>

							<?php if ( 'pending' === $email_data['status'] ) : ?>
								<p style="margin: 0 0 20px 0; font-size: 16px;">
									<?php esc_html_e( 'La tua prenotazione è stata ricevuta ed è in attesa di conferma.', 'lesson-booking' ); ?>
								</p>
							<?php elseif ( 'confirmed' === $email_data['status'] ) : ?>
								<p style="margin: 0 0 20px 0; font-size: 16px;">
									<?php esc_html_e( 'La tua prenotazione è stata confermata! Ti aspettiamo.', 'lesson-booking' ); ?>
								</p>
							<?php elseif ( 'cancelled' === $email_data['status'] ) : ?>
								<p style="margin: 0 0 20px 0; font-size: 16px;">
									<?php esc_html_e( 'La tua prenotazione è stata annullata.', 'lesson-booking' ); ?>
								</p>
							<?php endif; ?>

							<!-- Booking Details Box -->
							<table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin: 20px 0; background-color: <?php echo esc_attr( $bg_light ); ?>; border: 1px solid <?php echo esc_attr( $border_color ); ?>; border-radius: 3px;">
								<tr>
									<td style="padding: 20px;">
										<h2 style="margin: 0 0 15px 0; font-size: 18px; font-weight: 500; color: <?php echo esc_attr( $primary_color ); ?>;">
											<?php esc_html_e( 'Dettagli Prenotazione', 'lesson-booking' ); ?>
										</h2>

										<table width="100%" cellpadding="0" cellspacing="0" border="0">
											<tr>
												<td style="padding: 5px 0; font-weight: 600; width: 40%;">
													<?php esc_html_e( 'Lezione:', 'lesson-booking' ); ?>
												</td>
												<td style="padding: 5px 0;">
													<?php echo esc_html( $email_data['lesson_title'] ); ?>
												</td>
											</tr>

											<?php if ( ! empty( $email_data['lesson_date'] ) ) : ?>
											<tr>
												<td style="padding: 5px 0; font-weight: 600;">
													<?php esc_html_e( 'Data:', 'lesson-booking' ); ?>
												</td>
												<td style="padding: 5px 0;">
													<?php echo esc_html( $email_data['lesson_date'] ); ?>
												</td>
											</tr>
											<?php endif; ?>

											<?php if ( ! empty( $email_data['lesson_time'] ) ) : ?>
											<tr>
												<td style="padding: 5px 0; font-weight: 600;">
													<?php esc_html_e( 'Ora:', 'lesson-booking' ); ?>
												</td>
												<td style="padding: 5px 0;">
													<?php echo esc_html( $email_data['lesson_time'] ); ?>
												</td>
											</tr>
											<?php endif; ?>

											<?php if ( ! empty( $email_data['lesson_duration'] ) ) : ?>
											<tr>
												<td style="padding: 5px 0; font-weight: 600;">
													<?php esc_html_e( 'Durata:', 'lesson-booking' ); ?>
												</td>
												<td style="padding: 5px 0;">
													<?php
													/* translators: %d: duration in minutes */
													echo esc_html( sprintf( __( '%d minuti', 'lesson-booking' ), $email_data['lesson_duration'] ) );
													?>
												</td>
											</tr>
											<?php endif; ?>

											<?php if ( ! empty( $email_data['instructor'] ) ) : ?>
											<tr>
												<td style="padding: 5px 0; font-weight: 600;">
													<?php esc_html_e( 'Istruttore:', 'lesson-booking' ); ?>
												</td>
												<td style="padding: 5px 0;">
													<?php echo esc_html( $email_data['instructor'] ); ?>
												</td>
											</tr>
											<?php endif; ?>

											<tr>
												<td style="padding: 5px 0; font-weight: 600;">
													<?php esc_html_e( 'Stato:', 'lesson-booking' ); ?>
												</td>
												<td style="padding: 5px 0;">
													<strong style="color: <?php echo esc_attr( $primary_color ); ?>;">
														<?php echo esc_html( $status_label ); ?>
													</strong>
												</td>
											</tr>

											<tr>
												<td style="padding: 5px 0; font-weight: 600;">
													<?php esc_html_e( 'ID Prenotazione:', 'lesson-booking' ); ?>
												</td>
												<td style="padding: 5px 0;">
													<?php echo esc_html( $email_data['booking_id'] ); ?>
												</td>
											</tr>
										</table>
									</td>
								</tr>
							</table>

							<?php if ( 'cancelled' !== $email_data['status'] ) : ?>
							<p style="margin: 20px 0 0 0; font-size: 14px; color: #666666;">
								<?php esc_html_e( 'Se hai domande o necessiti di modificare la prenotazione, contattaci.', 'lesson-booking' ); ?>
							</p>
							<?php endif; ?>

						</td>
					</tr>

					<!-- Footer -->
					<tr>
						<td style="padding: 20px; text-align: center; background-color: <?php echo esc_attr( $bg_light ); ?>; border-top: 1px solid <?php echo esc_attr( $border_color ); ?>;">
							<p style="margin: 0; font-size: 14px; color: #666666;">
								<?php echo esc_html( $site_name ); ?>
								<?php if ( $site_url ) : ?>
									<br>
									<a href="<?php echo esc_url( $site_url ); ?>" style="color: <?php echo esc_attr( $primary_color ); ?>; text-decoration: none;">
										<?php echo esc_html( $site_url ); ?>
									</a>
								<?php endif; ?>
							</p>
						</td>
					</tr>

				</table>
				<!-- End Container -->

			</td>
		</tr>
	</table>

</body>
</html>