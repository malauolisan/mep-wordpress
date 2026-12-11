jQuery(function ($) {
	$(document).on('click', '.mep-upload-file', function (e) {
		e.preventDefault();
		var target = $('#' + $(this).data('target'));
		var frame = wp.media({ title: 'Escolher arquivo', button: { text: 'Usar este arquivo' }, multiple: false });
		frame.on('select', function () {
			var file = frame.state().get('selection').first().toJSON();
			target.val(file.url);
			$('#mep_arquivo_id').val(file.id);
		});
		frame.open();
	});
});
