/* global SN_BOOKING */
(function () {
	'use strict';

	if (typeof SN_BOOKING === 'undefined') {
		return;
	}

	var i18n = SN_BOOKING.i18n || {};

	function post(action, data) {
		var body = new URLSearchParams(data);
		body.append('action', action);
		body.append('nonce', SN_BOOKING.nonce);
		return fetch(SN_BOOKING.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString()
		}).then(function (response) {
			return response.json();
		});
	}

	function get(action, data) {
		var params = new URLSearchParams(data);
		params.append('action', action);
		params.append('nonce', SN_BOOKING.nonce);
		return fetch(SN_BOOKING.ajaxUrl + '?' + params.toString(), {
			credentials: 'same-origin'
		}).then(function (response) {
			return response.json();
		});
	}

	function notice(form, message, type) {
		var box = form.querySelector('[data-notice]');
		if (!box) {
			return;
		}
		box.innerHTML = '';
		if (!message) {
			return;
		}
		var el = document.createElement('div');
		el.className = 'sn-alert sn-alert--' + (type || 'info');
		el.setAttribute('role', type === 'error' ? 'alert' : 'status');
		if (type === 'error') {
			el.tabIndex = -1;
		}
		el.textContent = message;
		box.appendChild(el);
		if (type === 'error') {
			el.focus();
		}
	}

	function renderSlots(form, slots) {
		var box = form.querySelector('[data-slots]');
		if (!box) {
			return;
		}
		box.setAttribute('aria-live', 'polite');
		box.setAttribute('aria-label', 'Uygun saatler');
		box.innerHTML = '';
		if (!slots || !slots.length) {
			var empty = document.createElement('p');
			empty.className = 'sn-slots__hint';
			empty.textContent = i18n.noSlots || 'Bu tarihte uygun saat yok.';
			box.appendChild(empty);
			return;
		}
		var board = document.createElement('div');
		board.className = 'sn-slots__board';
		var head = document.createElement('p');
		head.className = 'sn-slots__board-head';
		var free = slots.filter(function (slot) { return slot.available; }).length;
		head.textContent = '08:00 — 22:00 · ' + free + ' uygun saat';
		board.appendChild(head);

		var grid = document.createElement('div');
		grid.className = 'sn-slots__grid';
		grid.setAttribute('role', 'group');
		grid.setAttribute('aria-label', 'Uygun saatler');

		slots.forEach(function (slot) {
			var button = document.createElement('button');
			button.type = 'button';
			button.className = 'sn-slot';
			button.dataset.time = slot.time;
			button.disabled = !slot.available;
			button.setAttribute('aria-pressed', 'false');

			var label = document.createElement('span');
			label.textContent = slot.label || slot.time;
			button.appendChild(label);

			if (slot.capacity > 1) {
				var meta = document.createElement('small');
				meta.textContent = slot.available ? (slot.left + ' ' + (i18n.left || 'yer kaldı')) : (i18n.full || 'Dolu');
				button.appendChild(meta);
			}

			button.addEventListener('click', function () {
				grid.querySelectorAll('.sn-slot').forEach(function (b) {
					b.classList.remove('is-selected');
					b.setAttribute('aria-pressed', 'false');
				});
				button.classList.add('is-selected');
				button.setAttribute('aria-pressed', 'true');
				var hidden = form.querySelector('input[name="time"][data-time]');
				if (hidden) {
					hidden.value = slot.time;
				}
			});

			grid.appendChild(button);
		});

		board.appendChild(grid);
		box.appendChild(board);
		box.setAttribute('aria-label', free + ' uygun saat bulundu');
	}

	function loadSlots(form) {
		var type = form.dataset.snBooking;
		var date = form.querySelector('[name="date"]');
		var box = form.querySelector('[data-slots]');
		var hidden = form.querySelector('input[name="time"][data-time]');
		if (!date || !date.value || !box) {
			return;
		}
		if (hidden) {
			hidden.value = '';
		}

		var params = { date: date.value };
		var action;

		if (type === 'hall') {
			var hall = form.querySelector('[name="hall_id"]');
			if (!hall || !hall.value) {
				return;
			}
			action = 'sn_hall_slots';
			params.hall_id = hall.value;
		} else {
			var trainer = form.querySelector('[name="trainer_id"]');
			var mode = form.querySelector('[name="mode"]:checked');
			if (!trainer || !trainer.value) {
				return;
			}
			action = 'sn_pt_slots';
			params.trainer_id = trainer.value;
			if (mode && mode.value === 'package') {
				var pkg = form.querySelector('[name="package_id"]');
				if (!pkg || !pkg.value) {
					return;
				}
				params.package_id = pkg.value;
			} else {
				var program = form.querySelector('[name="program_id"]');
				if (!program || !program.value) {
					return;
				}
				params.program_id = program.value;
			}
		}

		box.innerHTML = '<p class="sn-slots__hint">' + (i18n.loading || 'Yükleniyor…') + '</p>';
		form.classList.add('is-loading');
		form.setAttribute('aria-busy', 'true');

		get(action, params).then(function (response) {
			form.classList.remove('is-loading');
			form.setAttribute('aria-busy', 'false');
			if (response && response.success && response.data) {
				renderSlots(form, response.data.slots || []);
			} else {
				box.innerHTML = '<p class="sn-slots__error">' + (i18n.error || 'Hata.') + '</p>';
			}
		}).catch(function () {
			form.classList.remove('is-loading');
			form.setAttribute('aria-busy', 'false');
			box.innerHTML = '<p class="sn-slots__error">' + (i18n.error || 'Hata.') + '</p>';
		});
	}

	function setupForm(form) {
		var type = form.dataset.snBooking;
		var date = form.querySelector('[name="date"]');
		var submit = form.querySelector('[data-submit]');
		var hidden = form.querySelector('input[name="time"][data-time]');

		if (date) {
			date.addEventListener('change', function () {
				loadSlots(form);
			});
		}

		if (type === 'hall') {
			var hall = form.querySelector('[name="hall_id"]');
			if (hall) {
				hall.addEventListener('change', function () {
					loadSlots(form);
				});
			}
			var referee = form.querySelector('[name="referee"]');
			var summary = form.querySelector('[data-summary]');
			if (referee && summary) {
				referee.addEventListener('change', function () {
					summary.textContent = referee.checked
						? 'Hakem ücreti +' + Number(SN_BOOKING.refereeFee).toLocaleString('tr-TR') + ' ₺ · ödeme tesiste yapılır.'
						: 'Salon ücreti tesiste tahsil edilir.';
				});
			}
		} else {
			var modeRadios = form.querySelectorAll('[name="mode"]');
			var programWrap = form.querySelector('[data-mode="program"]');
			var packageWrap = form.querySelector('[data-mode="package"]');
			var program = form.querySelector('[name="program_id"]');
			var pkg = form.querySelector('[name="package_id"]');

			function applyMode() {
				var mode = form.querySelector('[name="mode"]:checked');
				var isPackage = mode && mode.value === 'package';
				if (programWrap) {
					programWrap.hidden = isPackage;
				}
				if (packageWrap) {
					packageWrap.hidden = !isPackage;
				}
				if (program) {
					program.disabled = isPackage;
					if (isPackage) {
						program.value = '';
					}
				}
				if (pkg) {
					pkg.disabled = !isPackage;
					if (!isPackage) {
						pkg.value = '';
					}
				}
				loadSlots(form);
			}

			modeRadios.forEach(function (radio) {
				radio.addEventListener('change', applyMode);
			});
			applyMode();

			[program, pkg].forEach(function (field) {
				if (field) {
					field.addEventListener('change', function () {
						loadSlots(form);
					});
				}
			});
		}

		[form.querySelector('[name="trainer_id"]')].forEach(function (field) {
			if (field) {
				field.addEventListener('change', function () {
					loadSlots(form);
				});
			}
		});

		form.addEventListener('submit', function (event) {
			event.preventDefault();
			if (!SN_BOOKING.loggedIn) {
				window.location.href = SN_BOOKING.loginUrl;
				return;
			}
			if (!hidden || !hidden.value) {
				notice(form, i18n.chooseSlot || 'Bir saat seçin.', 'error');
				return;
			}

			var data = {};
			Array.prototype.forEach.call(form.elements, function (el) {
				if (!el.name || el.disabled) {
					return;
				}
				if (el.type === 'radio' && !el.checked) {
					return;
				}
				if (el.type === 'checkbox' && !el.checked) {
					return;
				}
				data[el.name] = el.value;
			});
			data.time = hidden.value;

			if (submit) {
				submit.disabled = true;
				submit.textContent = i18n.sending || 'Gönderiliyor…';
			}
			form.setAttribute('aria-busy', 'true');
			notice(form, '');

			post(type === 'hall' ? 'sn_book_hall' : 'sn_book_pt', data).then(function (response) {
				form.setAttribute('aria-busy', 'false');
				if (submit) {
					submit.disabled = false;
					submit.textContent = type === 'hall' ? (i18n.submitHall || 'Rezervasyon Talebi Gönder') : (i18n.submit || 'Randevu Talebi Gönder');
				}
				if (response && response.success) {
					notice(form, response.data.message, 'success');
					form.reset();
					if (hidden) {
						hidden.value = '';
					}
					var checkedMode = form.querySelector('[name="mode"]:checked');
					if (checkedMode) {
						checkedMode.dispatchEvent(new Event('change', { bubbles: true }));
					}
					renderSlots(form, []);
					var box = form.querySelector('[data-slots]');
					if (box) {
						box.innerHTML = '<p class="sn-slots__hint">Talebiniz alındı. Yeni bir randevu için formu tekrar doldurabilirsiniz.</p>';
					}
				} else {
					var message = response && response.data && response.data.message ? response.data.message : (i18n.error || 'Hata.');
					notice(form, message, 'error');
				}
			}).catch(function () {
				form.setAttribute('aria-busy', 'false');
				if (submit) {
					submit.disabled = false;
				}
				notice(form, i18n.error || 'Hata.', 'error');
			});
		});
	}

	document.querySelectorAll('[data-sn-booking]').forEach(setupForm);

	document.querySelectorAll('.sn-cancel').forEach(function (button) {
		button.addEventListener('click', function () {
			if (!window.confirm('Bu randevuyu iptal etmek istediğinize emin misiniz?')) {
				return;
			}
			button.disabled = true;
			post('sn_cancel_booking', { type: button.dataset.type, id: button.dataset.id }).then(function (response) {
				if (response && response.success) {
					window.location.reload();
				} else {
					button.disabled = false;
					window.alert(response && response.data && response.data.message ? response.data.message : 'İptal edilemedi.');
				}
			}).catch(function () {
				button.disabled = false;
				window.alert('İptal edilemedi.');
			});
		});
	});
})();
