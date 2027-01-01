/**
 * Formula Price Sync – History page CSV export handler.
 * Uses fetch + Blob to trigger a native file download.
 */
(function () {
	'use strict';

	function ready() {
		var exportBtn = document.getElementById('fps-export-csv');
		var filters = document.getElementById('fps-csv-filters');
		var confirmBtn = document.getElementById('fps-confirm-export-csv');
		var statusSpan = document.getElementById('fps-csv-status');
		var startDate = document.getElementById('fps_csv_start_date');
		var endDate = document.getElementById('fps_csv_end_date');

		if (!exportBtn || !filters || !confirmBtn || !statusSpan || !startDate || !endDate) {
			return;
		}

		filters.style.display = 'none';
		exportBtn.setAttribute('aria-controls', 'fps-csv-filters');
		exportBtn.setAttribute('aria-expanded', 'false');
		statusSpan.setAttribute('role', 'status');
		statusSpan.setAttribute('aria-live', 'polite');

		exportBtn.addEventListener('click', function () {
			var isOpen = filters.style.display === 'block';
			filters.style.display = isOpen ? 'none' : 'block';
			exportBtn.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
			if (!isOpen) {
				var firstPicker = filters.querySelector('.fps-jalali-year');
				if (firstPicker) { firstPicker.focus(); }
			}
		});

		confirmBtn.addEventListener('click', function () {
			var startValue = startDate.value;
			var endValue = endDate.value;
			if (startValue && endValue && startValue > endValue) {
				statusSpan.textContent = FPSHistory.i18n.rangeError;
				statusSpan.style.color = 'var(--fps-color-error)';
				statusSpan.style.display = 'inline';
				return;
			}

			var formData = new FormData();
			formData.append('action', 'fps_export_history_csv');
			formData.append('nonce', FPSHistory.nonce);
			formData.append('start_date', startValue);
			formData.append('end_date', endValue);
			formData.append('trigger_type', document.getElementById('fps_csv_trigger_type').value);
			formData.append('product_id', document.getElementById('fps_csv_product_id').value);

			statusSpan.textContent = FPSHistory.i18n.exporting;
			statusSpan.style.color = '';
			statusSpan.style.display = 'inline';
			confirmBtn.disabled = true;

			fetch(FPSHistory.ajaxUrl, {
				method: 'POST',
				body: formData,
				credentials: 'same-origin'
			}).then(function (response) {
				var contentType = response.headers.get('Content-Type') || '';
				if (response.ok && contentType.toLowerCase().indexOf('text/csv') !== -1) {
					return response.blob().then(function (blob) {
						var url = URL.createObjectURL(blob);
						var anchor = document.createElement('a');
						anchor.href = url;
						anchor.download = 'fps-price-history.csv';
						document.body.appendChild(anchor);
						anchor.click();
						document.body.removeChild(anchor);
						window.setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
						statusSpan.textContent = FPSHistory.i18n.done;
						statusSpan.style.color = 'var(--fps-color-success)';
					});
				}
				return response.json().then(function (data) {
					throw new Error(data && data.data && data.data.message ? data.data.message : FPSHistory.i18n.error);
				}).catch(function (error) {
					throw new Error(error.message || FPSHistory.i18n.error);
				});
			}).catch(function (error) {
				statusSpan.textContent = error.message || FPSHistory.i18n.error;
				statusSpan.style.color = 'var(--fps-color-error)';
			}).finally(function () {
				confirmBtn.disabled = false;
			});
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', ready);
	} else {
		ready();
	}
}());
