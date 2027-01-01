/* History-only Jalali calendar. No external calendar dependency is required. */
(function (root) {
	'use strict';

	var BREAKS = [-61, 9, 38, 199, 426, 686, 756, 818, 1111, 1181, 1210, 1635, 2060, 2097, 2192, 2262, 2324, 2394, 2456, 3178];
	var FA_DIGITS = '۰۱۲۳۴۵۶۷۸۹';
	var AR_DIGITS = '٠١٢٣٤٥٦٧٨٩';

	function div(a, b) { return Math.floor(a / b); }
	function mod(a, b) { return a - Math.floor(a / b) * b; }

	function normalizeDigits(value) {
		return String(value).replace(/[۰-۹٠-٩]/g, function (digit) {
			var index = FA_DIGITS.indexOf(digit);
			return String(index === -1 ? AR_DIGITS.indexOf(digit) : index);
		});
	}

	function jalaliCalendar(year) {
		var gy = year + 621;
		var leapJ = -14;
		var jp = BREAKS[0];
		var jump = 0;
		var jm;
		var n;
		var leapG;
		var march;
		var leap;
		var i;
		for (i = 1; i < BREAKS.length; i += 1) {
			jm = BREAKS[i];
			jump = jm - jp;
			if (year < jm) { break; }
			leapJ += div(jump, 33) * 8 + div(mod(jump, 33), 4);
			jp = jm;
		}
		n = year - jp;
		leapJ += div(n, 33) * 8 + div(mod(n, 33) + 3, 4);
		if (mod(jump, 33) === 4 && jump - n === 4) { leapJ += 1; }
		leapG = div(gy, 4) - div((div(gy, 100) + 1) * 3, 4) - 150;
		march = 20 + leapJ - leapG;
		if (jump - n < 6) { n = n - jump + div(jump + 4, 33) * 33; }
		leap = mod(mod(n + 1, 33) - 1, 4);
		if (leap === -1) { leap = 4; }
		return { leap: leap, gy: gy, march: march };
	}

	function gregorianToJdn(year, month, day) {
		var a = div(14 - month, 12);
		var y = year + 4800 - a;
		var m = month + 12 * a - 3;
		return day + div(153 * m + 2, 5) + 365 * y + div(y, 4) - div(y, 100) + div(y, 400) - 32045;
	}

	function jdnToGregorian(jdn) {
		var l = jdn + 68569;
		var n = div(4 * l, 146097);
		l = l - div(146097 * n + 3, 4);
		var i = div(4000 * (l + 1), 1461001);
		l = l - div(1461 * i, 4) + 31;
		var j = div(80 * l, 2447);
		var day = l - div(2447 * j, 80);
		l = div(j, 11);
		var month = j + 2 - 12 * l;
		var year = 100 * (n - 49) + i + l;
		return [year, month, day];
	}

	function isJalaliLeapYear(year) { return jalaliCalendar(Number(year)).leap === 0; }

	function jalaliToGregorian(year, month, day) {
		year = Number(normalizeDigits(year));
		month = Number(normalizeDigits(month));
		day = Number(normalizeDigits(day));
		if (!Number.isInteger(year) || year < 1 || year > 3177 || !Number.isInteger(month) || month < 1 || month > 12 || !Number.isInteger(day) || day < 1) { return null; }
		var maxDay = month <= 6 ? 31 : (month <= 11 ? 30 : (isJalaliLeapYear(year) ? 30 : 29));
		if (day > maxDay) { return null; }
		var cal = jalaliCalendar(year);
		var jdn = gregorianToJdn(cal.gy, 3, cal.march) + (month - 1) * 31 - div(month, 7) * (month - 7) + day - 1;
		return jdnToGregorian(jdn);
	}

	function gregorianToJalali(year, month, day) {
		year = Number(normalizeDigits(year));
		month = Number(normalizeDigits(month));
		day = Number(normalizeDigits(day));
		var date = new Date(Date.UTC(year, month - 1, day));
		if (!Number.isInteger(year) || year < 1 || date.getUTCFullYear() !== year || date.getUTCMonth() + 1 !== month || date.getUTCDate() !== day) { return null; }
		var dayNo = gregorianToJdn(year, month, day);
		var jy = year - 621;
		var cal = jalaliCalendar(jy);
		var first = gregorianToJdn(year, 3, cal.march);
		var offset = dayNo - first;
		if (offset >= 0) {
			if (offset <= 185) { return [jy, 1 + div(offset, 31), mod(offset, 31) + 1]; }
			offset -= 186;
		} else {
			jy -= 1;
			offset += 179;
			if (cal.leap === 1) { offset += 1; }
		}
		return [jy, 7 + div(offset, 30), mod(offset, 30) + 1];
	}

	function toGregorianString(jalali) {
		var gregorian = jalaliToGregorian(jalali[0], jalali[1], jalali[2]);
		if (!gregorian) { return ''; }
		return String(gregorian[0]).padStart(4, '0') + '-' + String(gregorian[1]).padStart(2, '0') + '-' + String(gregorian[2]).padStart(2, '0');
	}

	var api = {
		normalizeDigits: normalizeDigits,
		isJalaliLeapYear: isJalaliLeapYear,
		jalaliToGregorian: jalaliToGregorian,
		gregorianToJalali: gregorianToJalali,
		toGregorianString: toGregorianString
	};
	root.FPSJalaliCalendar = api;
	if (typeof module !== 'undefined' && module.exports) { module.exports = api; }

	function addOption(select, value, label) {
		var option = document.createElement('option');
		option.value = String(value);
		option.textContent = String(label);
		select.appendChild(option);
	}

	function makeSelect(id, label, className, rangeLabel) {
		var wrapper = document.createElement('label');
		wrapper.className = 'fps-history-calendar-field';
		wrapper.htmlFor = id;
		var labelText = document.createElement('span');
		var accessibleLabel = rangeLabel ? rangeLabel + ' — ' + label : label;
		labelText.textContent = accessibleLabel;
		var select = document.createElement('select');
		select.id = id;
		select.className = className;
		select.setAttribute('aria-label', accessibleLabel);
		wrapper.appendChild(labelText);
		wrapper.appendChild(select);
		return { wrapper: wrapper, select: select };
	}

	function enhance(input) {
		var config = root.FPSHistoryCalendar || {};
		var strings = config.i18n || {};
		var holder = document.createElement('div');
		holder.className = 'fps-jalali-picker';
		holder.setAttribute('dir', 'rtl');
		var stem = input.id;
		var rangeLabel = input.labels && input.labels.length ? input.labels[0].textContent.trim() : '';
		var year = makeSelect(stem + '_jalali_year', strings.year || 'سال', 'fps-jalali-year', rangeLabel);
		var month = makeSelect(stem + '_jalali_month', strings.month || 'ماه', 'fps-jalali-month', rangeLabel);
		var day = makeSelect(stem + '_jalali_day', strings.day || 'روز', 'fps-jalali-day', rangeLabel);
		var status = document.createElement('span');
		status.className = 'fps-jalali-status';
		status.setAttribute('role', 'status');
		status.setAttribute('aria-live', 'polite');
		status.id = stem + '_jalali_status';
		input.setAttribute('aria-describedby', (input.getAttribute('aria-describedby') || '') + ' ' + status.id);
		holder.appendChild(year.wrapper);
		holder.appendChild(month.wrapper);
		holder.appendChild(day.wrapper);
		holder.appendChild(status);
		input.parentNode.insertBefore(holder, input.nextSibling);

		var currentYear = Number(config.currentYear) || 1400;
		addOption(year.select, '', strings.choose || 'انتخاب کنید');
		for (var y = currentYear - 10; y <= currentYear + 10; y += 1) { addOption(year.select, y, y); }
		addOption(month.select, '', strings.choose || 'انتخاب کنید');
		var monthKeys = ['january', 'february', 'march', 'april', 'may', 'june', 'july', 'august', 'september', 'october', 'november', 'december'];
		for (var m = 1; m <= 12; m += 1) { addOption(month.select, m, strings[monthKeys[m - 1]] || m); }
		addOption(day.select, '', strings.choose || 'انتخاب کنید');

		function clearDayOptions() {
			while (day.select.options.length > 1) { day.select.remove(1); }
		}
		function refreshDate() {
			var selectedDay = day.select.value;
			clearDayOptions();
			var selectedYear = Number(year.select.value);
			var selectedMonth = Number(month.select.value);
			if (selectedYear && selectedMonth) {
				var max = selectedMonth <= 6 ? 31 : (selectedMonth <= 11 ? 30 : (isJalaliLeapYear(selectedYear) ? 30 : 29));
				for (var d = 1; d <= max; d += 1) { addOption(day.select, d, d); }
				day.select.disabled = false;
				if (selectedDay && Number(selectedDay) <= max) { day.select.value = selectedDay; }
			} else {
				day.select.disabled = true;
			}
			if (selectedYear && selectedMonth && day.select.value) {
				input.value = toGregorianString([selectedYear, selectedMonth, Number(day.select.value)]);
				status.textContent = input.value ? '' : (strings.invalid || 'Invalid date');
			} else {
				input.value = '';
				status.textContent = '';
			}
		}
		year.select.addEventListener('change', function () { clearDayOptions(); day.select.value = ''; refreshDate(); });
		month.select.addEventListener('change', function () { clearDayOptions(); day.select.value = ''; refreshDate(); });
		day.select.addEventListener('change', refreshDate);

		input.addEventListener('change', function () {
			if (!input.value) { year.select.value = ''; month.select.value = ''; day.select.value = ''; refreshDate(); return; }
			var parts = input.value.split('-').map(Number);
			var jalali = gregorianToJalali(parts[0], parts[1], parts[2]);
			if (!jalali || !year.select.querySelector('option[value="' + jalali[0] + '"]')) {
				status.textContent = strings.invalid || 'Invalid date';
				return;
			}
			year.select.value = String(jalali[0]);
			month.select.value = String(jalali[1]);
			refreshDate();
			day.select.value = String(jalali[2]);
			refreshDate();
		});

		if (input.value) { input.dispatchEvent(new Event('change', { bubbles: true })); }
		input.hidden = true;
		var helpId = input.getAttribute('aria-describedby');
		if (helpId) {
			helpId.split(/\s+/).forEach(function (id) {
				var help = document.getElementById(id);
				if (help && help.id !== status.id) { help.hidden = true; }
			});
		}
	}

	function ready() {
		var inputs = document.querySelectorAll('[data-fps-jalali-date]');
		Array.prototype.forEach.call(inputs, enhance);
	}
	if (typeof document !== 'undefined') {
		if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', ready); }
		else { ready(); }
	}
}(typeof window !== 'undefined' ? window : (typeof globalThis !== 'undefined' ? globalThis : this)));
