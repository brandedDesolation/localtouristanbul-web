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
