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
	var guides = window.ltistGuides || [];
	var company = window.ltistCompany || {};

	/* ---------- Language (prototype): ?lang=xx, remembered in localStorage ----------
	 * In WordPress each language has its own URL (/es/, /de/, /pt/, /ja/) through WPML. */

	var I18N = window.ltistI18n || { s: {}, card: {}, tours: {} };
	var LANGS = ['en', 'es', 'de', 'pt', 'ja'];
	var lang = (function () {
		var q = new URLSearchParams(window.location.search).get('lang');
		var stored = null;
		try { stored = window.localStorage.getItem('ltist-lang'); } catch (err) { /* file:// or private mode */ }
		var l = LANGS.indexOf(q) !== -1 ? q : (LANGS.indexOf(stored) !== -1 ? stored : 'en');
		try { window.localStorage.setItem('ltist-lang', l); } catch (err) { /* ignore */ }
		return l;
	}());

	function word(key, n) {
		var entry = I18N.card[key];
		var text = entry ? (entry[lang] !== undefined ? entry[lang] : entry.en) : key;
		if (n !== undefined) {
			var num = (lang === 'en' || lang === 'ja') ? String(n) : String(n).replace('.', ',');
			text = text.replace('{n}', num);
		}
		return text;
	}

	function tourText(t) {
		if (lang === 'en') {
			return { name: t.name, tagline: t.tagline };
		}
		for (var prefix in I18N.tours) {
			if (t.slug.indexOf(prefix) === 0 && I18N.tours[prefix][lang]) {
				return { name: I18N.tours[prefix][lang][0], tagline: I18N.tours[prefix][lang][1] };
			}
		}
		return { name: t.name, tagline: t.tagline };
	}

	function duration(t) {
		var m = /^([\d.]+)\s+(hours?|days?)$/.exec(t.duration);
		return m ? word(m[2].charAt(0) === 'h' ? 'hours' : 'days', m[1]) : t.duration;
	}

	document.documentElement.lang = lang;
	if (lang !== 'en') {
		document.querySelectorAll('[data-i18n]').forEach(function (el) {
			var key = el.getAttribute('data-i18n');
			var entry = I18N.s[key];
			if (!entry || !entry[lang]) {
				return;
			}
			if (el.hasAttribute('data-i18n-html')) {
				el.innerHTML = entry[lang];
			} else {
				el.textContent = entry[lang];
			}
		});
		document.querySelectorAll('[data-ltist-en-only]').forEach(function (el) {
			el.hidden = false;
		});
		if (lang === 'ja' && !document.querySelector('link[data-ltist-jp-fonts]')) {
			var jf = document.createElement('link');
			jf.rel = 'stylesheet';
			jf.href = 'https://fonts.googleapis.com/css2?family=Noto+Sans+JP:wght@400;500&family=Noto+Serif+JP:wght@300;400&display=swap';
			jf.setAttribute('data-ltist-jp-fonts', '');
			document.head.appendChild(jf);
		}
	}

	// Flags: switch language and keep the rest of the URL.
	document.querySelectorAll('.ltist-lang a[hreflang]').forEach(function (a) {
		var code = a.getAttribute('hreflang');
		var native = ((I18N.languages || {})[code] || {}).native;
		if (native) {
			a.title = native;
			a.querySelector('.ltist-visually-hidden').textContent = native;
		}
		var params = new URLSearchParams(window.location.search);
		params.set('lang', code);
		a.href = window.location.pathname.split('/').pop() + '?' + params.toString() + window.location.hash;
		if (code === lang) {
			a.setAttribute('aria-current', 'true');
		} else {
			a.removeAttribute('aria-current');
		}
	});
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

	/* ---------- Cards ---------- */

	function esc(s) {
		return String(s).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	}

	function priceHtml(t) {
		var basis = t.priceBasis ? ' <span>' + esc(word(t.priceBasis)) + '</span>' : '';
		var amount = '<strong>US$' + t.price.toLocaleString('en-US') + '</strong>';
		if (lang === 'ja') {
			return '<p class="ltist-price">' + amount + '〜' + basis + '</p>';
		}
		return '<p class="ltist-price">' + esc(word('from')) + ' ' + amount + basis + '</p>';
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
		var pickup = t.pickup ? '<span>' + esc(word(t.pickup)) + '</span>' : '';
		var text = tourText(t);
		return '<li><article class="ltist-card">' +
			// Prototype link. In WordPress this is the tour permalink, keeping the old slug: /tour/<slug>.
			'<a class="ltist-card__link" href="tour.html?slug=' + esc(t.slug) + '" data-production-href="/tour/' + esc(t.slug) + '">' +
			'<div class="ltist-card__media">' +
			'<img src="assets/img/card-' + esc(t.img) + '-640.webp" srcset="assets/img/card-' + esc(t.img) + '-480.webp 480w, assets/img/card-' + esc(t.img) + '-640.webp 640w" sizes="(min-width: 72rem) 22rem, (min-width: 48rem) 40vw, 82vw" width="640" height="480" alt="' + esc(t.alt) + '"' + (eager ? (eager === 'first' ? ' fetchpriority="high"' : '') : ' loading="lazy"') + ' decoding="async">' +
			'<span class="ltist-pill">' + esc(word(t.category)) + '</span>' +
			'</div>' +
			'<div class="ltist-card__body">' +
			'<p class="ltist-meta"><span><svg class="ltist-icon" aria-hidden="true"><use href="#i-clock"/></svg>' + esc(duration(t)) + '</span><span>' + esc(word('private')) + '</span>' + pickup + '</p>' +
			'<' + level + ' class="ltist-card__title">' + esc(text.name) + '</' + level + '>' +
			'<p class="ltist-card__tagline">' + esc(text.tagline) + '</p>' +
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
			: '<li class="ltist-empty">' + esc(word('empty')) + '</li>';

		var count = document.querySelector('[data-ltist-count="' + list.id + '"]');
		if (count) {
			count.textContent = word(items.length === 1 ? 'tour' : 'tours', items.length);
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

	/* ---------- Company details: footer, terms, PDF footer and schema, all from ltistCompany ---------- */

	var companyText = {
		address: [company.street, company.postcode + ' ' + company.district, company.city, company.country].join(', '),
		footerLine: company.legalName + ' · ' + word('licence.short').replace('{id}', company.licenceNo),
		tax: company.taxOffice + ' ' + company.taxNo
	};
	document.querySelectorAll('[data-ltist-company]').forEach(function (el) {
		var key = el.getAttribute('data-ltist-company');
		var text = companyText[key] || company[key] || '';
		if (key === 'phone' || key === 'phone2' || key === 'email') {
			var link = document.createElement('a');
			link.href = key === 'email' ? 'mailto:' + text : 'tel:' + text.replace(/\s/g, '');
			link.textContent = text;
			el.appendChild(link);
		} else {
			el.textContent = text;
		}
	});

	// Backup number line: call or WhatsApp when the first phone does not answer.
	document.querySelectorAll('[data-ltist-backup]').forEach(function (el) {
		el.innerHTML = esc(word('backup'))
			.replace('{tel}', '<a href="tel:' + esc(company.phone2.replace(/\s/g, '')) + '">' + esc(company.phone2) + '</a>')
			.replace('{wa}', '<a href="https://wa.me/' + esc(company.whatsapp2) + '">WhatsApp</a>');
	});

	// TravelAgency schema on the home page. No ratings: there is no review data.
	if (document.querySelector('[data-ltist-home]')) {
		var schema = document.createElement('script');
		schema.type = 'application/ld+json';
		schema.textContent = JSON.stringify({
			'@context': 'https://schema.org',
			'@type': 'TravelAgency',
			name: company.brand,
			legalName: company.legalName,
			url: company.url,
			telephone: company.phone.replace(/\s/g, ''),
			email: company.email,
			contactPoint: [company.phone, company.phone2].map(function (n) {
				return { '@type': 'ContactPoint', contactType: 'customer service', telephone: n.replace(/\s/g, '') };
			}),
			address: {
				'@type': 'PostalAddress',
				streetAddress: company.street,
				postalCode: company.postcode,
				addressLocality: company.district,
				addressRegion: company.city,
				addressCountry: company.countryCode
			},
			sameAs: company.social
		});
		document.head.appendChild(schema);
	}

	/* ---------- Guides: lists, profile page, guide select in the custom tour form ---------- */

	function langName(code, form) {
		var entry = (I18N.languages || {})[code];
		return entry ? entry[form || lang] : code;
	}

	function guideLangs(g) {
		return g.languages.length ? g.languages.map(function (c) { return langName(c); }).join(', ') : word('langs.tbc');
	}

	function guideBio(g) {
		var entry = (I18N.guides || {})[g.id];
		return entry && entry[lang] ? entry[lang] : g.bio;
	}

	function guidePhoto(g, sizes) {
		if (!g.photo) {
			return '<div class="ltist-guide__photo">Photo to be added</div>';
		}
		var base = 'assets/img/guides/' + esc(g.id);
		return '<div class="ltist-guide__photo ltist-guide__photo--img"><img src="' + base + '-480.webp" srcset="' + base + '-320.webp 320w, ' + base + '-480.webp 480w, ' + base + '-640.webp 640w" sizes="' + sizes + '" width="480" height="480" alt="' + esc(word('guide.alt').replace('{name}', g.name)) + '" loading="lazy" decoding="async"></div>';
	}

	// data-ltist-guides="full" (guides page) also shows the bio.
	document.querySelectorAll('[data-ltist-guides]').forEach(function (list) {
		var hl = list.getAttribute('data-heading') === 'h2' ? 'h2' : 'h3';
		var full = list.getAttribute('data-ltist-guides') === 'full';
		list.innerHTML = guides.map(function (g) {
			return '<li class="ltist-guide"><a class="ltist-guide__link" href="guide.html?g=' + esc(g.id) + '">' +
				guidePhoto(g, '11rem') +
				'<div class="ltist-guide__text">' +
				'<' + hl + ' class="ltist-guide__name">' + esc(g.name) + '</' + hl + '>' +
				'<p>' + esc(guideLangs(g)) + '</p>' +
				(full ? '<p class="ltist-guide__bio">' + esc(guideBio(g)) + '</p>' : '') +
				'</div></a></li>';
		}).join('');
	});

	// "English, Spanish and Portuguese" in the site language, for use inside a sentence.
	function langSentence(codes) {
		var names = codes.map(function (c) {
			// Spanish and Portuguese write language names in lower case.
			return lang === 'es' || lang === 'pt' ? langName(c).toLowerCase() : langName(c);
		});
		return window.Intl && Intl.ListFormat ? new Intl.ListFormat(lang === 'en' ? 'en-GB' : lang, { type: 'conjunction' }).format(names) : names.join(', ');
	}

	// Languages our own guides speak, each once.
	var spoken = [];
	guides.forEach(function (g) {
		g.languages.forEach(function (c) {
			if (spoken.indexOf(c) === -1) {
				spoken.push(c);
			}
		});
	});
	document.querySelectorAll('[data-i18n="faq.a5"]').forEach(function (el) {
		el.textContent = el.textContent.replace('{langs}', langSentence(spoken));
	});
	document.querySelectorAll('[data-ltist-spoken]').forEach(function (el) {
		el.textContent = spoken.map(function (c) { return langName(c, 'en'); }).join(', ');
	});

	// Tour language in the form: every site language, since other guides can be arranged.
	var langSelect = document.querySelector('[data-ltist-lang-select]');
	if (langSelect) {
		LANGS.slice().reverse().forEach(function (c) {
			var o = document.createElement('option');
			o.textContent = langName(c, 'native');
			langSelect.insertBefore(o, langSelect.firstChild);
		});
		langSelect.selectedIndex = LANGS.indexOf(lang);
	}

	var profile = document.querySelector('[data-ltist-profile]');
	var currentGuide = null;
	if (profile) {
		var gid = new URLSearchParams(window.location.search).get('g');
		currentGuide = guides.filter(function (g) { return g.id === gid; })[0] || guides[0];
		if (currentGuide) {
			profile.querySelector('[data-ltist-profile-name]').textContent = currentGuide.name;
			profile.querySelector('[data-ltist-profile-langs]').textContent = guideLangs(currentGuide);
			profile.querySelector('[data-ltist-profile-bio]').textContent = guideBio(currentGuide);
			profile.querySelector('[data-ltist-profile-photo]').innerHTML = guidePhoto(currentGuide, '14rem').replace(' loading="lazy"', ''); // first screen, so not lazy
			document.title = currentGuide.name + ' | Local Tour Istanbul';
			document.querySelector('[data-ltist-guide-tours-note]').textContent = word('guide.tours')
				.replace('{name}', currentGuide.firstName).replace('{langs}', langSentence(currentGuide.languages));
		}
	}

	var guideSelect = document.querySelector('[data-ltist-guide-select]');
	if (guideSelect) {
		guides.forEach(function (g) {
			var o = document.createElement('option');
			o.value = g.id;
			o.textContent = g.name;
			guideSelect.appendChild(o);
		});
		var wanted = new URLSearchParams(window.location.search).get('guide') || (currentGuide && currentGuide.id);
		if (wanted) {
			guideSelect.value = wanted;
		}
	}

	/* ---------- Custom tour request: no server in the prototype, so it opens WhatsApp or email ---------- */

	var customForm = document.querySelector('[data-ltist-custom-form]');
	if (customForm) {
		customForm.addEventListener('submit', function (e) {
			e.preventDefault();
			var f = customForm.elements;
			var error = customForm.querySelector('[data-ltist-custom-error]');
			var ok = f.name.value.trim() && (f.email.value.trim() || f.phone.value.trim());
			error.hidden = !!ok;
			if (!ok) {
				(f.name.value.trim() ? f.email : f.name).focus();
				return;
			}
			var guideText = f.guide.value ? f.guide.options[f.guide.selectedIndex].text : 'No preference';
			var lines = [
				'Custom tour request',
				'Name: ' + f.name.value.trim(),
				f.email.value.trim() ? 'Email: ' + f.email.value.trim() : '',
				f.phone.value.trim() ? 'Phone: ' + f.phone.value.trim() : '',
				'Date: ' + (f.date.value || 'flexible'),
				'Guests: ' + f.guests.value,
				'Trip type: ' + f.type.value,
				'Guide: ' + guideText,
				'Language: ' + f.language.value,
				f.message.value.trim() ? 'Notes: ' + f.message.value.trim() : ''
			].filter(Boolean).join('\n');
			var via = e.submitter ? e.submitter.value : 'whatsapp';
			if (via === 'email') {
				window.location.href = 'mailto:' + company.email + '?subject=' + encodeURIComponent('Custom tour request') + '&body=' + encodeURIComponent(lines);
			} else {
				window.open('https://wa.me/' + company.whatsapp + '?text=' + encodeURIComponent(lines), '_blank', 'noopener');
			}
		});
	}

	// "Request this guide" on a guide page: preselect and jump to the form.
	document.querySelectorAll('[data-ltist-request-guide]').forEach(function (a) {
		a.addEventListener('click', function () {
			if (guideSelect && currentGuide) {
				guideSelect.value = currentGuide.id;
			}
		});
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
