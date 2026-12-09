/** @since 1.0*/
jQuery(document).ready(function ($) {
	$('#coder-destroy-sessions').on('click', function (e) {
		e.preventDefault();
		$.ajax({
			type: 'POST',
			url: window.coder_limit_login && coder_limit_login.ajax_url ? coder_limit_login.ajax_url : ajaxurl,
			data: {
				action: 'coder_destroy_sessions_ajax',
				user_id: $('#coder-user-id').val(),
				security: window.coder_limit_login ? coder_limit_login.nonce : '',
			},
			beforeSend: function () {},
			success: function (response) {
				$('#coder-login-logout-status').text(response && response.data ? response.data : '');
			},
			error: function (xhr) {
				var message = xhr.responseJSON && xhr.responseJSON.data ? xhr.responseJSON.data : 'Error processing request';
				$('#coder-login-logout-status').text(message);
			},
		});
	});
});
