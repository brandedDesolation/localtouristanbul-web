/*
 * Rows (itinerary, FAQ) on the product screen, and photo pickers there and on the settings page.
 */
(function () {
	'use strict';

	document.addEventListener('click', function (e) {
		var btn = e.target.closest('button');
		if (!btn) {
			return;
		}
		var row = btn.closest('[data-ltist-row]');
		if (btn.hasAttribute('data-ltist-add')) {
			var group = btn.closest('[data-ltist-rows]');
			var holder = document.createElement('div');
			holder.innerHTML = group.querySelector('template').innerHTML.replace(/__i__/g, 'n' + Date.now());
			var added = holder.querySelector('[data-ltist-row]');
			group.querySelector('[data-ltist-list]').appendChild(added);
			added.querySelector('input[type="text"]').focus();
		} else if (!row) {
			return;
		} else if (btn.hasAttribute('data-ltist-remove')) {
			row.remove();
		} else if (btn.hasAttribute('data-ltist-up') && row.previousElementSibling) {
			row.parentNode.insertBefore(row, row.previousElementSibling);
		} else if (btn.hasAttribute('data-ltist-down') && row.nextElementSibling) {
			row.parentNode.insertBefore(row.nextElementSibling, row);
		} else if (btn.hasAttribute('data-ltist-pick')) {
			var frame = window.wp.media({ library: { type: 'image' }, multiple: false });
			frame.on('select', function () {
				var photo = frame.state().get('selection').first().toJSON();
				var img = document.createElement('img');
				img.src = photo.sizes && photo.sizes.thumbnail ? photo.sizes.thumbnail.url : photo.url;
				img.alt = '';
				img.style.width = '90px';
				row.querySelector('[data-ltist-photo]').value = photo.id;
				row.querySelector('[data-ltist-preview]').replaceChildren(img);
			});
			frame.open();
		}
	});
}());
