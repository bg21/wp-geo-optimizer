/**
 * GEO Optimizer - comportamento das abas e dos campos por tipo de conteúdo.
 */
(function ($) {
	'use strict';

	$(function () {
		const $root = $('.geo-ui');
		if (!$root.length) {
			return;
		}

		const $tabs = $root.find('.geo-tab');

		const showTab = function ($tab, focus) {
			$tabs.attr({ 'aria-selected': 'false', tabindex: '-1' });
			$root.find('.geo-panel').prop('hidden', true);
			$tab.attr({ 'aria-selected': 'true', tabindex: '0' });
			$('#' + $tab.attr('aria-controls')).prop('hidden', false);
			if (focus) {
				$tab.trigger('focus');
			}
		};

		$tabs.on('click', function () {
			showTab($(this), false);
		});

		// Navegação por teclado: setas, Home e End.
		$tabs.on('keydown', function (e) {
			const $visible = $tabs.filter(':not([hidden])');
			const index = $visible.index(this);
			let next = null;

			if ('ArrowRight' === e.key) {
				next = $visible.eq((index + 1) % $visible.length);
			} else if ('ArrowLeft' === e.key) {
				next = $visible.eq((index - 1 + $visible.length) % $visible.length);
			} else if ('Home' === e.key) {
				next = $visible.first();
			} else if ('End' === e.key) {
				next = $visible.last();
			}

			if (next) {
				e.preventDefault();
				showTab(next, true);
			}
		});

		// Campos específicos por tipo de conteúdo (Produto, Software, HowTo, LocalBusiness).
		const $typeTab = $('#geo-tab-tipo');
		const toggleTypeFields = function () {
			const type = $('#geo_content_type').val();
			const $groups = $('.geo-field-group');
			const $active = $groups.filter('.geo-type-' + type);

			$groups.prop('hidden', true);
			$active.prop('hidden', false);

			if ($active.length) {
				$typeTab.prop('hidden', false);
			} else {
				$typeTab.prop('hidden', true);
				if ('true' === $typeTab.attr('aria-selected')) {
					showTab($tabs.first(), false);
				}
			}
		};

		$('#geo_content_type').on('change', toggleTypeFields);
		toggleTypeFields();
	});
})(jQuery);
