/**
 * Lesson Booking Calendar
 *
 * @package LessonBooking
 */

(function() {
	'use strict';

	// Wait for DOM and FullCalendar to be ready
	document.addEventListener('DOMContentLoaded', function() {
		if (typeof FullCalendar === 'undefined') {
			console.error('FullCalendar not loaded');
			return;
		}

		const calendarEl = document.getElementById('lesson-booking-calendar');
		if (!calendarEl) {
			return;
		}

		const data = window.lessonBookingData || {};
		const apiUrl = data.apiUrl || '';
		const nonce = data.nonce || '';
		const strings = data.strings || {};

		// Initialize FullCalendar
		const calendar = new FullCalendar.Calendar(calendarEl, {
			initialView: 'dayGridMonth',
			locale: 'it',
			headerToolbar: {
				left: 'prev,next today',
				center: 'title',
				right: 'dayGridMonth,timeGridWeek,listMonth'
			},
			buttonText: {
				today: 'Oggi',
				month: 'Mese',
				week: 'Settimana',
				list: 'Lista'
			},
			events: function(info, successCallback, failureCallback) {
				// Fetch lessons from API
				const fromDate = info.startStr.split('T')[0];
				const toDate = info.endStr.split('T')[0];

				fetch(`${apiUrl}/lessons?from=${fromDate}&to=${toDate}`)
					.then(response => response.json())
					.then(lessons => {
						const events = lessons.map(lesson => ({
							id: lesson.id,
							title: lesson.title,
							start: lesson.date + 'T' + lesson.time,
							end: calculateEndTime(lesson.date, lesson.time, lesson.duration),
							extendedProps: lesson,
							backgroundColor: lesson.spots_remaining > 0 ? '#CC3366' : '#999999',
							borderColor: lesson.spots_remaining > 0 ? '#CC3366' : '#999999'
						}));
						successCallback(events);
					})
					.catch(error => {
						console.error('Error fetching lessons:', error);
						failureCallback(error);
					});
			},
			eventClick: function(info) {
				info.jsEvent.preventDefault();
				openLessonModal(info.event.extendedProps);
			}
		});

		calendar.render();

		// Helper function to calculate end time
		function calculateEndTime(date, time, duration) {
			if (!date || !time || !duration) return null;

			const startDateTime = new Date(date + 'T' + time);
			const endDateTime = new Date(startDateTime.getTime() + duration * 60000);

			return endDateTime.toISOString();
		}

		// Open lesson modal
		function openLessonModal(lesson) {
			const modal = document.getElementById('lesson-booking-modal');
			const modalBody = document.getElementById('lesson-booking-modal-body');

			if (!modal || !modalBody) return;

			// Format date
			const lessonDate = lesson.date ? new Date(lesson.date).toLocaleDateString('it-IT') : '';

			// Build modal content
			modalBody.innerHTML = `
				<h2 style="margin-top: 0; color: #CC3366;">${escapeHtml(lesson.title)}</h2>

				<div class="lb-lesson-details">
					${lesson.content ? `<p>${lesson.content}</p>` : ''}

					<div class="lb-detail-row">
						<strong>${strings.date || 'Data'}:</strong>
						<span>${lessonDate}</span>
					</div>

					<div class="lb-detail-row">
						<strong>${strings.time || 'Ora'}:</strong>
						<span>${lesson.time || '-'}</span>
					</div>

					${lesson.duration ? `
						<div class="lb-detail-row">
							<strong>${strings.duration || 'Durata'}:</strong>
							<span>${lesson.duration} ${strings.minutes || 'minuti'}</span>
						</div>
					` : ''}

					${lesson.instructor ? `
						<div class="lb-detail-row">
							<strong>${strings.instructor || 'Istruttore'}:</strong>
							<span>${escapeHtml(lesson.instructor)}</span>
						</div>
					` : ''}

					<div class="lb-detail-row">
						<strong>${strings.spotsRemaining || 'Posti disponibili'}:</strong>
						<span>${lesson.spots_remaining}</span>
					</div>
				</div>

				${lesson.spots_remaining > 0 ? `
					<div class="lb-booking-form">
						<h3>${strings.bookNow || 'Prenota Ora'}</h3>
						<form id="lb-booking-form" data-lesson-id="${lesson.id}">
							<div class="lb-form-group">
								<label for="lb-name">${strings.name || 'Nome'} *</label>
								<input type="text" id="lb-name" name="name" required>
							</div>

							<div class="lb-form-group">
								<label for="lb-email">${strings.email || 'Email'} *</label>
								<input type="email" id="lb-email" name="email" required>
							</div>

							<div class="lb-form-actions">
								<button type="submit" class="lb-btn lb-btn-primary">
									${strings.submit || 'Prenota'}
								</button>
							</div>

							<div id="lb-form-message" class="lb-form-message" style="display: none;"></div>
						</form>
					</div>
				` : `
					<p style="color: #721c24; background: #f8d7da; padding: 10px; border-radius: 3px;">
						Spiacenti, non ci sono più posti disponibili per questa lezione.
					</p>
				`}
			`;

			// Show modal
			modal.style.display = 'block';
			document.body.style.overflow = 'hidden';

			// Attach form handler
			if (lesson.spots_remaining > 0) {
				const form = document.getElementById('lb-booking-form');
				if (form) {
					form.addEventListener('submit', handleBookingSubmit);
				}
			}
		}

		// Close modal
		function closeModal() {
			const modal = document.getElementById('lesson-booking-modal');
			if (modal) {
				modal.style.display = 'none';
				document.body.style.overflow = '';
			}
		}

		// Modal close button
		const closeBtn = document.querySelector('.lb-modal-close');
		if (closeBtn) {
			closeBtn.addEventListener('click', closeModal);
		}

		// Close modal on overlay click
		const overlay = document.querySelector('.lb-modal-overlay');
		if (overlay) {
			overlay.addEventListener('click', closeModal);
		}

		// Handle booking form submission
		function handleBookingSubmit(e) {
			e.preventDefault();

			const form = e.target;
			const lessonId = form.dataset.lessonId;
			const name = form.querySelector('#lb-name').value.trim();
			const email = form.querySelector('#lb-email').value.trim();
			const messageEl = document.getElementById('lb-form-message');
			const submitBtn = form.querySelector('button[type="submit"]');

			// Validation
			if (!name || !email) {
				showMessage(messageEl, strings.requiredFields || 'Compila tutti i campi richiesti.', 'error');
				return;
			}

			if (!isValidEmail(email)) {
				showMessage(messageEl, strings.invalidEmail || 'Inserisci un indirizzo email valido.', 'error');
				return;
			}

			// Disable submit button
			submitBtn.disabled = true;
			submitBtn.textContent = 'Invio...';

			// Send booking request
			fetch(`${apiUrl}/bookings`, {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': nonce
				},
				body: JSON.stringify({
					lesson_id: parseInt(lessonId),
					name: name,
					email: email
				})
			})
			.then(response => response.json())
			.then(data => {
				if (data.success) {
					showMessage(messageEl, strings.successMessage || 'Prenotazione effettuata con successo!', 'success');
					form.reset();

					// Refresh calendar to update spots
					setTimeout(() => {
						calendar.refetchEvents();
						closeModal();
					}, 2000);
				} else {
					showMessage(messageEl, data.error || (strings.errorMessage || 'Si è verificato un errore. Riprova.'), 'error');
				}
			})
			.catch(error => {
				console.error('Booking error:', error);
				showMessage(messageEl, strings.errorMessage || 'Si è verificato un errore. Riprova.', 'error');
			})
			.finally(() => {
				submitBtn.disabled = false;
				submitBtn.textContent = strings.submit || 'Prenota';
			});
		}

		// Show message
		function showMessage(element, message, type) {
			if (!element) return;

			element.textContent = message;
			element.className = 'lb-form-message lb-form-message-' + type;
			element.style.display = 'block';

			setTimeout(() => {
				element.style.display = 'none';
			}, 5000);
		}

		// Validate email
		function isValidEmail(email) {
			return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
		}

		// Escape HTML
		function escapeHtml(text) {
			const div = document.createElement('div');
			div.textContent = text;
			return div.innerHTML;
		}
	});
})();