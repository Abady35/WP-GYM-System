/* global jQuery, wp, SN_ADMIN */
(function ($) {
	'use strict';

	function refreshGallery($gallery) {
		var ids = [];
		$gallery.find('.sn-gallery__item').each(function () {
			ids.push($(this).data('id'));
		});
		$gallery.find('[data-gallery-input]').val(ids.join(','));
	}

	$(document).on('click', '.sn-repeat-add', function () {
		var target = $(this).data('target');
		var $tpl = $('template[data-template="' + target + '"]');
		var $container = $('.sn-repeater[data-repeater="' + target + '"]');
		if (!$tpl.length || !$container.length) {
			return;
		}
		var html = $tpl.html();
		$container.append(html);
		$container.find('.sn-repeater__row').last().find('input, select').first().trigger('focus');
	});

	$(document).on('click', '.sn-repeat-remove', function () {
		$(this).closest('.sn-repeater__row').remove();
	});

	$(document).on('click', '.sn-gallery-add', function (event) {
		event.preventDefault();
		var $gallery = $(this).closest('[data-gallery]');
		var frame = wp.media({
			title: 'Galeri görselleri seç',
			button: { text: 'Galeriye ekle' },
			multiple: true
		});
		frame.on('select', function () {
			var selection = frame.state().get('selection');
			selection.each(function (attachment) {
				attachment = attachment.toJSON();
				var thumb = attachment.sizes && attachment.sizes.thumbnail ? attachment.sizes.thumbnail.url : attachment.url;
				$gallery.find('.sn-gallery__list').append(
					'<span class="sn-gallery__item" data-id="' + attachment.id + '"><img src="' + thumb + '" alt=""><button type="button" class="sn-gallery__remove" aria-label="Görseli kaldır">×</button></span>'
				);
			});
			refreshGallery($gallery);
		});
		frame.open();
	});

	$(document).on('click', '.sn-gallery__remove', function () {
		var $gallery = $(this).closest('[data-gallery]');
		$(this).closest('.sn-gallery__item').remove();
		refreshGallery($gallery);
	});

	$(document).on('click', '.sn-cert-file', function (event) {
		event.preventDefault();
		var $row = $(this).closest('.sn-repeater__row');
		var frame = wp.media({ title: 'Belge seç', button: { text: 'Kullan' }, multiple: false });
		frame.on('select', function () {
			var attachment = frame.state().get('selection').first().toJSON();
			$row.find('input[type="url"]').val(attachment.url);
		});
		frame.open();
	});
})(jQuery);
