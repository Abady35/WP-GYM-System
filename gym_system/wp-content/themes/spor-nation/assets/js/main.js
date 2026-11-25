/**
 * SPOR NATION front-end interactions.
 *
 * Progressive enhancement only: every feature degrades to plain HTML when
 * JavaScript is unavailable.
 *
 * @package SPOR_NATION
 */
(function () {
	'use strict';

	var doc = document;
	var root = doc.documentElement;

	function onReady(fn) {
		if (doc.readyState !== 'loading') {
			fn();
		} else {
			doc.addEventListener('DOMContentLoaded', fn);
		}
	}

	function store(key, value) {
		try {
			window.localStorage.setItem(key, value);
		} catch (e) {}
	}

	function read(key) {
		try {
			return window.localStorage.getItem(key);
		} catch (e) {
			return null;
		}
	}

	function remove(key) {
		try {
			window.localStorage.removeItem(key);
		} catch (e) {}
	}

	/* ---------------------------------------------------------------- header */
	function initHeader() {
		var header = doc.querySelector('[data-sn-header]');
		if (!header) {
			return;
		}

		var update = function () {
			if (window.scrollY > 12) {
				header.classList.add('is-scrolled');
			} else {
				header.classList.remove('is-scrolled');
			}
		};

		update();
		window.addEventListener('scroll', update, { passive: true });
	}

	/* ----------------------------------------------------------- mobile nav */
	function initNav() {
		var burger = doc.querySelector('[data-sn-burger]');
		var nav = doc.querySelector('[data-sn-nav]');
		if (!burger || !nav) {
			return;
		}

		var body = doc.body;

		function setOpen(open) {
			burger.setAttribute('aria-expanded', open ? 'true' : 'false');
			nav.classList.toggle('is-open', open);
			body.classList.toggle('sn-nav-open', open);
			body.style.overflow = open ? 'hidden' : '';
		}

		burger.addEventListener('click', function () {
			setOpen(burger.getAttribute('aria-expanded') !== 'true');
		});

		nav.addEventListener('click', function (event) {
			if (event.target.closest('a')) {
				setOpen(false);
			}
		});

		doc.addEventListener('keydown', function (event) {
			if (event.key === 'Escape' && burger.getAttribute('aria-expanded') === 'true') {
				setOpen(false);
				burger.focus();
			}
		});

		doc.addEventListener('click', function (event) {
			if (burger.getAttribute('aria-expanded') !== 'true') {
				return;
			}
			if (!nav.contains(event.target) && !burger.contains(event.target)) {
				setOpen(false);
			}
		});

		window.addEventListener('resize', function () {
			if (window.innerWidth > 980) {
				setOpen(false);
			}
		});
	}

	/* ---------------------------------------------------------- announcement */
	function initAnnouncement() {
		var bar = doc.querySelector('[data-sn-announce]');
		if (!bar) {
			return;
		}

		if (read('snAnnouncementDismissed') === '1') {
			bar.hidden = true;
			return;
		}

		var close = bar.querySelector('[data-sn-announce-close]');
		if (!close) {
			return;
		}

		close.addEventListener('click', function () {
			bar.hidden = true;
			store('snAnnouncementDismissed', '1');
		});
	}

	/* ------------------------------------------------------- reveal on scroll */
	function initReveal() {
		var items = Array.prototype.slice.call(doc.querySelectorAll('.sn-reveal'));
		if (!items.length) {
			return;
		}

		var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

		if (reduced || !('IntersectionObserver' in window)) {
			items.forEach(function (item) {
				item.classList.add('is-inview');
			});
			return;
		}

		var observer = new IntersectionObserver(
			function (entries) {
				entries.forEach(function (entry) {
					if (entry.isIntersecting) {
						entry.target.classList.add('is-inview');
						observer.unobserve(entry.target);
					}
				});
			},
			{ rootMargin: '0px 0px -8% 0px', threshold: 0.08 }
		);

		items.forEach(function (item) {
			observer.observe(item);
		});
	}

	/* --------------------------------------------------------- counters etc. */
	function initCurrentYear() {
		doc.querySelectorAll('[data-sn-year]').forEach(function (node) {
			node.textContent = String(new Date().getFullYear());
		});
	}

	/* ------------------------------------------------------- notifications */
	function initNotifications() {
		var bell = doc.querySelector('[data-sn-bell]');
		if (!bell || !window.SN_THEME || !SN_THEME.restUrl) {
			return;
		}
		var panel = doc.querySelector('[data-sn-notif]');
		var list = doc.querySelector('[data-sn-notif-list]');
		var badge = doc.querySelector('[data-sn-bell-count]');
		var base = SN_THEME.restUrl.replace(/\/?$/, '/') + 'spor-nation/v1/';

		function api(path, options) {
			options = options || {};
			options.headers = Object.assign({ 'X-WP-Nonce': SN_THEME.restNonce }, options.headers || {});
			return fetch(base + path, options).then(function (r) { return r.json(); });
		}

		function render(data) {
			var unread = data && data.unread ? Number(data.unread) : 0;
			if (badge) {
				badge.textContent = String(unread);
				badge.hidden = !unread;
			}
			if (!list) {
				return;
			}
			list.innerHTML = '';
			var items = (data && data.notifications) || [];
			if (!items.length) {
				var empty = doc.createElement('p');
				empty.className = 'sn-notif__empty';
				empty.textContent = 'Henüz bildiriminiz yok.';
				list.appendChild(empty);
				return;
			}
			items.forEach(function (item) {
				var row = doc.createElement('div');
				row.className = 'sn-notif__item' + (item.isRead ? '' : ' is-unread');
				var title = doc.createElement('strong');
				title.textContent = item.title;
				var body = doc.createElement('p');
				body.textContent = item.message;
				var meta = doc.createElement('div');
				meta.className = 'sn-notif__meta';
				var time = doc.createElement('time');
				time.textContent = item.date + ' ' + item.time;
				meta.appendChild(time);
				if (!item.isRead) {
					var read = doc.createElement('button');
					read.type = 'button';
					read.textContent = 'Okundu işaretle';
					read.addEventListener('click', function () {
						api('notifications/read', {
							method: 'POST',
							headers: { 'Content-Type': 'application/json' },
							body: JSON.stringify({ id: item.id })
						}).then(function () { load(); });
					});
					meta.appendChild(read);
				}
				row.appendChild(title);
				row.appendChild(body);
				row.appendChild(meta);
				if (item.url) {
					var link = doc.createElement('a');
					link.href = item.url;
					link.textContent = 'Panele git →';
					row.appendChild(link);
				}
				list.appendChild(row);
			});
		}

		function load() {
			api('notifications').then(render).catch(function () {
				if (list) {
					list.innerHTML = '<p class="sn-notif__empty">Bildirimler yüklenemedi.</p>';
				}
			});
		}

		bell.addEventListener('click', function () {
			var open = panel && panel.hidden;
			if (panel) {
				panel.hidden = !open;
			}
			bell.setAttribute('aria-expanded', open ? 'true' : 'false');
			if (open) {
				load();
			}
		});
		doc.addEventListener('click', function (e) {
			if (panel && !panel.hidden && !panel.contains(e.target) && !bell.contains(e.target)) {
				panel.hidden = true;
				bell.setAttribute('aria-expanded', 'false');
			}
		});
		var all = doc.querySelector('[data-sn-notif-all]');
		if (all) {
			all.addEventListener('click', function () {
				api('notifications/read-all', { method: 'POST' }).then(function () { load(); });
			});
		}
	}

	onReady(function () {
		initHeader();
		initNav();
		initAnnouncement();
		initReveal();
		initCurrentYear();
		initNotifications();
	});
})();
