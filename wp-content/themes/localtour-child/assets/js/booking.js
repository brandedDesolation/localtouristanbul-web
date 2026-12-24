/*
 * Booking form on tour pages: a month calendar in place of the date field, and the total.
 * Without this script the browser's own date field is used.
 */
(function () {
	'use strict';

	var form = document.querySelector('[data-ltist-book]');
	if (!form) {
		return;
	}
	var lang = document.documentElement.lang || 'en';
	var input = form.elements.ltist_date;
	var guests = form.elements.ltist_guests;
	var children = form.elements.ltist_children; // Only when children pay less.
	var chosen = form.querySelector('[data-ltist-chosen]');
	var label = form.querySelector('.ltist-book__date label');

	// Dates are kept as UTC, so time zones cannot move them to another day.
	var toDate = function (text) { return new Date(text + 'T00:00:00Z'); };
	var toText = function (day) { return day.toISOString().slice(0, 10); };
	var format = function (day, options) {
		options.timeZone = 'UTC';
		return new Intl.DateTimeFormat(lang, options).format(day);
	};
	var addDays = function (day, n) { return new Date(day.getTime() + n * 864e5); };
	var allowed = function (text) { return text >= input.min && text <= input.max; };

	/* ---------- Total ---------- */

	var money = function (n) {
		var parts = (Math.round(n * 100) % 100 ? n.toFixed(2) : String(Math.round(n))).split('.');
		parts[0] = parts[0].replace(/\B(?=(\d{3})+$)/g, form.dataset.thousands);
		return form.dataset.symbol + parts.join(form.dataset.decimal);
	};
	var total = function () {
		var n = parseInt(guests.value, 10);
		var price = parseFloat(form.dataset.price);
		var group = parseInt(form.dataset.group, 10);
		var extra = group ? Math.max(0, n - group) : 0;
		var extraLine = form.querySelector('[data-ltist-extra]');
		var kids = children ? parseInt(children.value, 10) : 0;
		var child = parseFloat(form.dataset.child);
		var tiers = JSON.parse(form.dataset.tiers);
		if (children) {
			// At least one adult.
			Array.prototype.forEach.call(children.options, function (o) { o.disabled = parseInt(o.value, 10) >= n; });
			if (kids >= n) {
				kids = n - 1;
				children.value = kids;
			}
		}
		// The first group size that fits, or the largest.
		tiers.some(function (tier) {
			price = tier[1];
			return n <= tier[0];
		});
		var sum = group ? price : price * (n - kids) + child * kids;
		form.querySelector('[data-ltist-total]').textContent = money(sum);
		var online = form.querySelector('[data-ltist-online]');
		if (online) {
			// Rounded as in LTIST_Booking::online().
			var unit = Math.pow(10, parseInt(form.dataset.decimals, 10));
			var now = Math.round(sum * unit * parseInt(form.dataset.deposit, 10) / 100) / unit;
			online.textContent = money(now);
			form.querySelector('[data-ltist-rest]').textContent = money(sum - now);
		}
		if (kids) {
			form.querySelector('[data-ltist-how]').textContent = money(price) + ' × ' + (n - kids) + ' + ' + money(child) + ' × ' + kids;
		} else if (!group && n > 1) {
			form.querySelector('[data-ltist-how]').textContent = form.dataset.each.replace('%1$s', money(price)).replace('%2$s', n);
		} else {
			form.querySelector('[data-ltist-how]').textContent = basis;
		}
		extraLine.hidden = !extra || !parseFloat(form.dataset.extra);
		extraLine.textContent = form.dataset.extraText.replace('%1$s', extra).replace('%2$s', money(parseFloat(form.dataset.extra)));
	};
	var basis = form.querySelector('[data-ltist-how]').textContent;
	guests.addEventListener('change', total);
	if (children) {
		children.addEventListener('change', total);
	}
	total();

	/* ---------- Calendar ---------- */

	var wanted = new URLSearchParams(window.location.search).get('date');
	if (!input.value && wanted && /^\d{4}-\d{2}-\d{2}$/.test(wanted) && allowed(wanted)) {
		input.value = wanted;
	}
	var focusDay = toDate(input.value && allowed(input.value) ? input.value : input.min);
	var month;

	var calendar = document.createElement('div');
	calendar.className = 'ltist-cal';
	calendar.setAttribute('role', 'group');
	label.id = 'ltist-date-label';
	calendar.setAttribute('aria-labelledby', label.id);
	calendar.innerHTML =
		'<div class="ltist-cal__head"><button type="button" class="ltist-icon-btn" data-step="-1"><svg class="ltist-icon" aria-hidden="true"><use href="#i-prev"/></svg></button>' +
		'<p aria-live="polite"></p>' +
		'<button type="button" class="ltist-icon-btn" data-step="1"><svg class="ltist-icon" aria-hidden="true"><use href="#i-next"/></svg></button></div>' +
		'<table><thead><tr></tr></thead><tbody></tbody></table>';
	var buttons = calendar.querySelectorAll('[data-step]');
	buttons[0].setAttribute('aria-label', form.dataset.previous);
	buttons[1].setAttribute('aria-label', form.dataset.next);

	var week = parseInt(form.dataset.week, 10) || 0;
	var headRow = calendar.querySelector('thead tr');
	for (var i = 0; i < 7; i++) {
		var weekday = new Date(Date.UTC(2023, 0, 1 + week + i)); // 1 January 2023 was a Sunday.
		var th = document.createElement('th');
		th.scope = 'col';
		th.abbr = format(weekday, { weekday: 'long' });
		th.textContent = format(weekday, { weekday: 'short' });
		headRow.appendChild(th);
	}

	var draw = function () {
		var start = new Date(Date.UTC(month.getUTCFullYear(), month.getUTCMonth(), 1));
		var end = new Date(Date.UTC(month.getUTCFullYear(), month.getUTCMonth() + 1, 0));
		calendar.querySelector('p').textContent = format(start, { month: 'long', year: 'numeric' });
		buttons[0].disabled = toText(addDays(start, -1)) < input.min;
		buttons[1].disabled = toText(addDays(end, 1)) > input.max;
		var body = calendar.querySelector('tbody');
		body.textContent = '';
		var day = addDays(start, -((start.getUTCDay() - week + 7) % 7));
		while (day <= end) {
			var row = body.insertRow();
			for (var c = 0; c < 7; c++) {
				var cell = row.insertCell();
				if (day.getUTCMonth() === start.getUTCMonth()) {
					var text = toText(day);
					var btn = document.createElement('button');
					btn.type = 'button';
					btn.textContent = day.getUTCDate();
					btn.dataset.day = text;
					btn.disabled = !allowed(text);
					btn.tabIndex = text === toText(focusDay) ? 0 : -1;
					btn.setAttribute('aria-label', format(day, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }));
					btn.setAttribute('aria-pressed', text === input.value ? 'true' : 'false');
					cell.appendChild(btn);
				}
				day = addDays(day, 1);
			}
		}
		chosen.textContent = input.value ? format(toDate(input.value), { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }) : '';
	};

	// Move to a day, keeping inside the days that can be booked.
	var go = function (day, focus) {
		var text = toText(day);
		focusDay = toDate(text < input.min ? input.min : text > input.max ? input.max : text);
		month = focusDay;
		draw();
		if (focus) {
			calendar.querySelector('[data-day="' + toText(focusDay) + '"]').focus();
		}
	};

	calendar.addEventListener('click', function (e) {
		var btn = e.target.closest('button');
		if (!btn) {
			return;
		}
		if (btn.dataset.step) {
			go(new Date(Date.UTC(month.getUTCFullYear(), month.getUTCMonth() + parseInt(btn.dataset.step, 10), 1)), false);
			return;
		}
		input.value = btn.dataset.day;
		calendar.removeAttribute('data-missing');
		go(toDate(btn.dataset.day), true);
	});
	calendar.addEventListener('keydown', function (e) {
		var steps = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 };
		if (e.target.dataset.day && steps[e.key]) {
			e.preventDefault();
			go(addDays(focusDay, steps[e.key]), true);
		}
	});

	input.type = 'hidden';
	input.after(calendar);
	label.removeAttribute('for');
	go(focusDay, false);

	// A hidden field cannot show the browser's "required" message.
	var missing = document.createElement('p');
	missing.className = 'ltist-book__missing';
	missing.setAttribute('role', 'alert');
	form.querySelector('[type="submit"]').before(missing);
	form.addEventListener('submit', function (e) {
		if (input.value) {
			return;
		}
		e.preventDefault();
		missing.textContent = form.dataset.missing;
		calendar.setAttribute('data-missing', '');
		calendar.querySelector('[tabindex="0"]').focus();
	});
	calendar.addEventListener('click', function () {
		if (input.value) {
			missing.textContent = '';
		}
	});
}());
