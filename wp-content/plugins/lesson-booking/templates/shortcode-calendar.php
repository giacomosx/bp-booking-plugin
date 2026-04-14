<?php
/**
 * Calendar Shortcode Template
 *
 * @package LessonBooking
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<div class="lesson-booking-calendar-wrapper">
	<div id="lesson-booking-calendar"></div>
</div>

<!-- Modal -->
<div id="lesson-booking-modal" class="lb-modal" style="display: none;">
	<div class="lb-modal-overlay"></div>
	<div class="lb-modal-content">
		<button class="lb-modal-close" aria-label="<?php esc_attr_e( 'Chiudi', 'lesson-booking' ); ?>">&times;</button>
		<div id="lesson-booking-modal-body">
			<!-- Content will be inserted by JavaScript -->
		</div>
	</div>
</div>