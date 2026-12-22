/*
 * Local Tour Istanbul: header, mobile menu, floating WhatsApp button and footer skyline. No libraries.
 */
(function () {
	'use strict';

	var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	/* ---------- Menu sheet ---------- */

	var sheet = document.getElementById('ltist-menu');
	document.querySelectorAll('[data-ltist-menu-open]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			if (sheet && typeof sheet.showModal === 'function') {
				sheet.showModal();
				btn.setAttribute('aria-expanded', 'true');
			}
		});
	});
	if (sheet) {
		sheet.addEventListener('close', function () {
			document.querySelectorAll('[data-ltist-menu-open]').forEach(function (b) {
				b.setAttribute('aria-expanded', 'false');
			});
		});
		sheet.addEventListener('click', function (e) {
			if (e.target === sheet || e.target.closest('[data-ltist-menu-close]') || e.target.closest('a')) {
				sheet.close();
			}
		});
	}

	/* ---------- Header: hide on scroll down, show on scroll up ---------- */

	var header = document.querySelector('.ltist-header');
	if (header) {
		var lastY = window.scrollY;
		var headerTicking = false;
		var updateHeader = function () {
			var y = window.scrollY;
			var menuOpen = sheet && sheet.open;
			var focusInside = header.contains(document.activeElement) && document.activeElement !== document.body;
			if (y < 80 || menuOpen || focusInside || y < lastY - 4) {
				header.removeAttribute('data-ltist-header-hidden');
			} else if (y > lastY + 4) {
				header.setAttribute('data-ltist-header-hidden', '');
			}
			lastY = y;
			headerTicking = false;
		};
		window.addEventListener('scroll', function () {
			if (!headerTicking) {
				headerTicking = true;
				window.requestAnimationFrame(updateHeader);
			}
		}, { passive: true });
		header.addEventListener('focusin', function () {
			header.removeAttribute('data-ltist-header-hidden');
		});
	}

	/* ---------- Carousel buttons ---------- */
	/* Prev/next buttons sit in the section head: <div data-ltist-controls="<track id>">. */

	function updateCarousel(track) {
		var holder = document.querySelector('[data-ltist-controls="' + track.id + '"]');
		if (!holder) {
			return;
		}
		var max = track.scrollWidth - track.clientWidth - 2;
		holder.querySelector('[data-ltist-prev]').disabled = track.scrollLeft <= 2;
		holder.querySelector('[data-ltist-next]').disabled = track.scrollLeft >= max;
	}

	document.querySelectorAll('[data-ltist-controls]').forEach(function (holder) {
		var track = document.getElementById(holder.getAttribute('data-ltist-controls'));
		holder.addEventListener('click', function (e) {
			var btn = e.target.closest('button');
			if (!btn) {
				return;
			}
			var dir = btn.hasAttribute('data-ltist-prev') ? -1 : 1;
			track.scrollBy({ left: dir * track.clientWidth * 0.85, behavior: reduceMotion ? 'auto' : 'smooth' });
		});
		var ticking = false;
		track.addEventListener('scroll', function () {
			if (!ticking) {
				ticking = true;
				window.requestAnimationFrame(function () {
					updateCarousel(track);
					ticking = false;
				});
			}
		}, { passive: true });
		window.addEventListener('resize', function () { updateCarousel(track); });
		updateCarousel(track);
	});

	/* ---------- Filter chips: show matching cards; without a filter only the first data-limit ---------- */

	document.querySelectorAll('[data-ltist-chips]').forEach(function (group) {
		var track = document.getElementById(group.getAttribute('data-ltist-chips'));
		var cards = Array.prototype.slice.call(track.children);
		var limit = parseInt(track.getAttribute('data-limit'), 10) || cards.length;
		group.addEventListener('click', function (e) {
			var chip = e.target.closest('.ltist-chip');
			if (!chip) {
				return;
			}
			group.querySelectorAll('.ltist-chip').forEach(function (c) {
				c.setAttribute('aria-pressed', c === chip ? 'true' : 'false');
			});
			var filter = chip.getAttribute('data-filter');
			var maxPrice = parseFloat(chip.getAttribute('data-max-price'));
			cards.forEach(function (card, i) {
				if (maxPrice) {
					card.hidden = !(parseFloat(card.getAttribute('data-price')) < maxPrice);
				} else if (filter) {
					card.hidden = card.getAttribute('data-filters').split(' ').indexOf(filter) === -1;
				} else {
					card.hidden = i >= limit;
				}
			});
			track.scrollLeft = 0;
			updateCarousel(track);
			var count = document.querySelector('[data-ltist-count="' + track.id + '"]');
			if (count) {
				var n = cards.filter(function (card) { return !card.hidden; }).length;
				count.textContent = n === 1 ? count.getAttribute('data-one') : count.getAttribute('data-many').replace('%d', n);
			}
			if (group.hasAttribute('data-ltist-url')) {
				var url = new URL(window.location.href);
				url.searchParams.delete('type');
				url.searchParams.delete('max');
				if (maxPrice) {
					url.searchParams.set('max', maxPrice);
				} else if (filter) {
					url.searchParams.set('type', filter);
				}
				window.history.replaceState(null, '', url);
			}
		});
	});

	/* ---------- Sorting on the tour list ---------- */

	document.querySelectorAll('[data-ltist-sort]').forEach(function (select) {
		var list = document.getElementById(select.getAttribute('data-ltist-sort'));
		var featured = Array.prototype.slice.call(list.children);
		select.addEventListener('change', function () {
			var parts = select.value.split('-');
			var attr = parts[0] === 'price' ? 'data-price' : 'data-hours';
			var sign = parts[1] === 'desc' ? -1 : 1;
			var sorted = parts[0] === 'featured' ? featured : featured.slice().sort(function (a, b) {
				return sign * (parseFloat(a.getAttribute(attr)) - parseFloat(b.getAttribute(attr)));
			});
			sorted.forEach(function (card) { list.appendChild(card); });
		});
	});

	/* ---------- The date chosen on the home page follows to the tour and into the message ---------- */

	var date = new URLSearchParams(window.location.search).get('date');
	if (date && /^\d{4}-\d{2}-\d{2}$/.test(date)) {
		document.querySelectorAll('.ltist-card__link').forEach(function (link) {
			var url = new URL(link.href);
			url.searchParams.set('date', date);
			link.href = url;
		});
		document.querySelectorAll('[data-ltist-ask]').forEach(function (link) {
			link.href += encodeURIComponent(' (' + date + ')');
		});
	}

	/* ---------- Tour details as PDF: the browser's print window, with every photo loaded first ---------- */

	document.querySelectorAll('[data-ltist-print]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var photos = Array.prototype.slice.call(document.querySelectorAll('.ltist-gallery img, .ltist-tour img'));
			var ready = photos.map(function (img) {
				img.loading = 'eager';
				return img.decode().catch(function () {});
			});
			var timeout = new Promise(function (resolve) { window.setTimeout(resolve, 4000); });
			Promise.race([Promise.all(ready), timeout]).then(function () { window.print(); });
		});
	});

	/* ---------- Floating WhatsApp: hidden while the hero finder is on screen ---------- */

	var fab = document.querySelector('.ltist-fab');
	var finder = document.querySelector('.ltist-hero-split');
	if (fab && finder && 'IntersectionObserver' in window) {
		new IntersectionObserver(function (entries) {
			var e = entries[0];
			if (e.isIntersecting || e.boundingClientRect.top > 0) {
				fab.setAttribute('data-ltist-fab-hidden', '');
			} else {
				fab.removeAttribute('data-ltist-fab-hidden');
			}
		}).observe(finder);
	}

	/* ---------- Footer stage: wordmark rises from behind the skyline ---------- */

	var stage = document.querySelector('[data-ltist-stage]');
	if (stage && !reduceMotion) {
		var stageTicking = false;
		var setRise = function () {
			var rect = stage.getBoundingClientRect();
			var vh = window.innerHeight;
			// 0 when the stage top reaches the bottom of the viewport, 1 when the stage is fully in view.
			var p = (vh - rect.top) / rect.height;
			p = Math.min(1, Math.max(0, p));
			stage.style.setProperty('--ltist-rise', p.toFixed(3));
			stageTicking = false;
		};
		window.addEventListener('scroll', function () {
			if (!stageTicking) {
				stageTicking = true;
				window.requestAnimationFrame(setRise);
			}
		}, { passive: true });
		window.addEventListener('resize', setRise);
		setRise();
	}

	// Also step aside at the end of the page, so the button does not cover the footer wordmark.
	var stageEl = document.querySelector('[data-ltist-stage]');
	if (fab && stageEl && 'IntersectionObserver' in window) {
		new IntersectionObserver(function (entries) {
			if (entries[0].isIntersecting) {
				fab.setAttribute('data-ltist-fab-end', '');
			} else {
				fab.removeAttribute('data-ltist-fab-end');
			}
		}, { threshold: 0.3 }).observe(stageEl);
	}
}());
