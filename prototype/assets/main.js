/*
 * Local Tour Istanbul prototype behaviour. Vanilla JS, no libraries.
 * - Menu sheet (native <dialog>)
 * - Tour cards rendered from tours-data.js (in WordPress: a PHP template part)
 * - Filter chips, sort, carousel buttons
 * No booking logic: booking is an open decision (docs/decisions.md #1).
 */
(function () {
	'use strict';

	var tours = window.ltistTours || [];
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

	/* ---------- Cards ---------- */

	function esc(s) {
		return String(s).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	}

	function priceHtml(t) {
		var basis = t.priceBasis ? ' <span>' + esc(t.priceBasis) + '</span>' : '';
		return '<p class="ltist-price">from <strong>US$' + t.price.toLocaleString('en-US') + '</strong>' + basis + '</p>';
	}

	function matches(t, filter) {
		if (!filter || filter === 'all') {
			return true;
		}
		if (filter === 'under150') {
			return t.price < 150;
		}
		return t.filters.indexOf(filter) !== -1;
	}

	function cardHtml(t, eager, level) {
		var pickup = t.pickup ? '<span>' + esc(t.pickup) + '</span>' : '';
		return '<li><article class="ltist-card">' +
			// Prototype link. In WordPress this is the tour permalink, keeping the old slug: /tour/<slug>.
			'<a class="ltist-card__link" href="tour.html?slug=' + esc(t.slug) + '" data-production-href="/tour/' + esc(t.slug) + '">' +
			'<div class="ltist-card__media">' +
			'<img src="assets/img/card-' + esc(t.img) + '-640.webp" srcset="assets/img/card-' + esc(t.img) + '-480.webp 480w, assets/img/card-' + esc(t.img) + '-640.webp 640w" sizes="(min-width: 72rem) 22rem, (min-width: 48rem) 40vw, 82vw" width="640" height="480" alt="' + esc(t.alt) + '"' + (eager ? (eager === 'first' ? ' fetchpriority="high"' : '') : ' loading="lazy"') + ' decoding="async">' +
			'<span class="ltist-pill">' + esc(t.category) + '</span>' +
			'</div>' +
			'<div class="ltist-card__body">' +
			'<p class="ltist-meta"><span><svg class="ltist-icon" aria-hidden="true"><use href="#i-clock"/></svg>' + esc(t.duration) + '</span><span>Private</span>' + pickup + '</p>' +
			'<' + level + ' class="ltist-card__title">' + esc(t.name) + '</' + level + '>' +
			'<p class="ltist-card__tagline">' + esc(t.tagline) + '</p>' +
			priceHtml(t) +
			'</div></a></article></li>';
	}

	var sorters = {
		featured: null,
		'price-asc': function (a, b) { return a.price - b.price; },
		'price-desc': function (a, b) { return b.price - a.price; },
		'duration-asc': function (a, b) { return a.hours - b.hours; },
		'duration-desc': function (a, b) { return b.hours - a.hours; }
	};

	function render(list) {
		var filter = list.getAttribute('data-filter') || 'all';
		var sort = list.getAttribute('data-sort') || 'featured';
		var limit = parseInt(list.getAttribute('data-limit') || '0', 10);
		var exclude = list.getAttribute('data-exclude');
		var items = tours.filter(function (t) {
			if (exclude && t.slug === exclude) {
				return false;
			}
			return matches(t, filter);
		});
		if (sorters[sort]) {
			items = items.slice().sort(sorters[sort]);
		}
		if (limit) {
			items = items.slice(0, limit);
		}
		var eagerCount = parseInt(list.getAttribute('data-eager') || '0', 10);
		var level = list.getAttribute('data-heading') === 'h2' ? 'h2' : 'h3';
		list.innerHTML = items.length
			? items.map(function (t, i) { return cardHtml(t, i === 0 && eagerCount ? 'first' : i < eagerCount, level); }).join('')
			: '<li class="ltist-empty">No tours match this filter yet. Message us and we will plan one with you.</li>';

		var count = document.querySelector('[data-ltist-count="' + list.id + '"]');
		if (count) {
			count.textContent = items.length + (items.length === 1 ? ' tour' : ' tours');
		}
		list.scrollLeft = 0;
		updateCarousel(list);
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
	});

	/* ---------- Chips and sort ---------- */

	document.querySelectorAll('[data-ltist-chips]').forEach(function (group) {
		var target = document.getElementById(group.getAttribute('data-ltist-chips'));
		group.addEventListener('click', function (e) {
			var chip = e.target.closest('.ltist-chip');
			if (!chip) {
				return;
			}
			var wasOn = chip.getAttribute('aria-pressed') === 'true';
			group.querySelectorAll('.ltist-chip').forEach(function (c) {
				c.setAttribute('aria-pressed', 'false');
			});
			var value = wasOn && chip.getAttribute('data-filter') !== 'all' ? 'all' : chip.getAttribute('data-filter');
			group.querySelector('[data-filter="' + value + '"]').setAttribute('aria-pressed', 'true');
			target.setAttribute('data-filter', value);
			render(target);
		});
	});

	document.querySelectorAll('[data-ltist-sort]').forEach(function (select) {
		var target = document.getElementById(select.getAttribute('data-ltist-sort'));
		select.addEventListener('change', function () {
			target.setAttribute('data-sort', select.value);
			render(target);
		});
	});

	// Preselect a chip from ?type= (sent by the home page trip finder).
	var params = new URLSearchParams(window.location.search);
	var type = params.get('type');
	if (type) {
		var chip = document.querySelector('.ltist-chip[data-filter="' + CSS.escape(type) + '"]');
		if (chip) {
			var group = chip.closest('[data-ltist-chips]');
			group.querySelectorAll('.ltist-chip').forEach(function (c) { c.setAttribute('aria-pressed', 'false'); });
			chip.setAttribute('aria-pressed', 'true');
			document.getElementById(group.getAttribute('data-ltist-chips')).setAttribute('data-filter', type);
		}
	}

	document.querySelectorAll('[data-ltist-tours]').forEach(function (list) {
		render(list);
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

	/* ---------- Tour page: prototype notice for other slugs ---------- */

	var notice = document.querySelector('[data-ltist-proto-note]');
	var slug = params.get('slug');
	if (notice && slug && slug !== notice.getAttribute('data-ltist-proto-note')) {
		var picked = tours.filter(function (t) { return t.slug === slug; })[0];
		if (picked) {
			notice.hidden = false;
			notice.querySelector('[data-ltist-picked]').textContent = picked.name;
			notice.querySelector('[data-ltist-picked-url]').textContent = '/tour/' + picked.slug;
		}
	}
}());
