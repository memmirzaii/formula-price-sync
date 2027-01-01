/* global jQuery, inlineEditPost */
(function ($) {
	'use strict';

	$(function () {
		if (typeof inlineEditPost === 'undefined') {
			return;
		}

		var originalEdit = inlineEditPost.edit;
		inlineEditPost.edit = function (id) {
			originalEdit.apply(this, arguments);

			var postId = typeof id === 'object' ? parseInt(this.getId(id), 10) : parseInt(id, 10);
			if (!postId || postId < 1) {
				return;
			}

			var $row = $('#post-' + postId);
			var $edit = $('#edit-' + postId);
			var $data = $row.find('.fps-qe-data');
			if (!$data.length) {
				return;
			}

			$edit.find('[name="_fps_qe[_fps_enable]"]').prop('checked', $data.attr('data-enable') === 'yes');
			$edit.find('[name="_fps_qe[_fps_price_locked]"]').prop('checked', $data.attr('data-price-locked') === 'yes');

			var fieldMap = {
				'_fps_source_type': 'source-type',
				'_fps_currency_code': 'currency-code',
				'_fps_base_foreign_price': 'base-foreign-price',
				'_fps_wage_percent': 'wage-percent',
				'_fps_profit_percent': 'profit-percent',
				'_fps_tax_percent': 'tax-percent',
				'_fps_fixed_fee': 'fixed-fee',
				'_fps_rounding_rule': 'rounding-rule',
				'_fps_custom_formula': 'custom-formula'
			};

			$.each(fieldMap, function (field, attribute) {
				var value = $data.attr('data-' + attribute);
				if (typeof value !== 'undefined') {
					$edit.find('[name="_fps_qe[' + field + ']"]').val(value);
				}
			});
		};
	});
})(jQuery);
