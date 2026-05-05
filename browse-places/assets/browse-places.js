(function () {
	function normalize(value) {
		return value.toLowerCase().trim();
	}

	function syncDetails(item, matches) {
		var details = item.closest('details');
		while (details) {
			if (matches) {
				details.open = true;
			}
			details = details.parentElement ? details.parentElement.closest('details') : null;
		}
	}

	function initBrowser(browser) {
		var input = browser.querySelector('[data-browse-places-search]');
		if (!input) {
			return;
		}

		var items = Array.prototype.slice.call(browser.querySelectorAll('[data-browse-places-item]'));
		var panelBody = input.closest('.browse-places__panel-body') || browser;
		var empty = document.createElement('p');
		empty.className = 'browse-places__empty';
		empty.hidden = true;
		empty.textContent = 'No places found.';
		panelBody.appendChild(empty);

		input.addEventListener('input', function () {
			var query = normalize(input.value);
			var visibleCount = 0;

			items.slice().reverse().forEach(function (item) {
				var label = item.getAttribute('data-label') || '';
				var childMatch = item.querySelector('[data-browse-places-item]:not([hidden])');
				var matches = !query || label.indexOf(query) !== -1 || Boolean(childMatch);
				item.hidden = !matches;

				if (matches) {
					visibleCount += 1;
					syncDetails(item, Boolean(query));
				}
			});

			empty.hidden = visibleCount > 0;
		});
	}

	document.addEventListener('DOMContentLoaded', function () {
		document.querySelectorAll('.browse-places').forEach(initBrowser);
	});
})();
