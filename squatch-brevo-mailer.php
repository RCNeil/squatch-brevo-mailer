<?php
/*
Plugin Name: Squatch Brevo Mailer
Plugin URI: https://squatchcreative.com
Description: Routes WordPress emails through the Brevo Transactional Email API.
Version: 1.002
Author: Squatch Creative
Author URI: https://squatchcreative.com
*/

add_action('admin_menu', function() {
	add_submenu_page(
		'tools.php',
		'Squatch Brevo Mailer',
		'Squatch Brevo Mailer',
		'manage_options',
		'squatch-brevo-mailer',
		'squatch_brevo_mailer_page'
	);
});

add_filter('plugin_action_links_' . plugin_basename(__FILE__), 'squatch_brevo_mailer_settings_link');
function squatch_brevo_mailer_settings_link($links) {
	$url = admin_url('tools.php?page=squatch-brevo-mailer');
	array_unshift($links, '<a href="' . esc_url($url) . '">Settings</a>');
	return $links;
}

add_action('admin_init', function() {
	register_setting('squatch_brevo_mailer', 'squatch_brevo_mailer_settings', 'squatch_brevo_mailer_sanitize_settings');
});

function squatch_brevo_mailer_sanitize_settings($input) {
	$settings = get_option('squatch_brevo_mailer_settings', array());

	$settings['api_key'] = isset($input['api_key']) ? sanitize_text_field(trim($input['api_key'])) : '';
	$settings['sender_email'] = isset($input['sender_email']) ? sanitize_email($input['sender_email']) : '';
	$settings['sender_name'] = isset($input['sender_name']) ? sanitize_text_field($input['sender_name']) : '';

	return $settings;
}

function squatch_brevo_mailer_page() {
	$settings = get_option('squatch_brevo_mailer_settings', array());
	$settings = wp_parse_args($settings, array(
		'api_key' => '',
		'sender_email' => '',
		'sender_name' => get_bloginfo('name')
	));
	$img_url = plugin_dir_url(__FILE__) . 'assets/squatch-mark-yellow.svg';

	echo '<div class="wrap">';
	echo '<div class="squatch-plugin-header"><img src="' . esc_url($img_url) . '" alt="Squatch Creative"><div class="squatch-header-text"><h1>Squatch Brevo Mailer</h1><p>Send WordPress email through the Brevo API. No SMTP connection required.</p></div></div>';
	echo '<form method="post" action="options.php">';
	settings_fields('squatch_brevo_mailer');
	echo '<table class="form-table" role="presentation">';
	echo '<tr><th scope="row"><label for="squatch-brevo-api-key">Brevo API Key</label></th><td><input type="password" id="squatch-brevo-api-key" name="squatch_brevo_mailer_settings[api_key]" value="' . esc_attr($settings['api_key']) . '" class="regular-text" autocomplete="new-password"><p class="description">Your Brevo API v3 key.</p></td></tr>';
	echo '<tr><th scope="row"><label for="squatch-brevo-sender-email">Sender Email</label></th><td><input type="email" id="squatch-brevo-sender-email" name="squatch_brevo_mailer_settings[sender_email]" value="' . esc_attr($settings['sender_email']) . '" class="regular-text" required><p class="description">Must be a verified sender in Brevo. Used when an email does not specify a From address.</p></td></tr>';
	echo '<tr><th scope="row"><label for="squatch-brevo-sender-name">Sender Name</label></th><td><input type="text" id="squatch-brevo-sender-name" name="squatch_brevo_mailer_settings[sender_name]" value="' . esc_attr($settings['sender_name']) . '" class="regular-text"><p class="description">Used when an email does not specify a From name.</p></td></tr>';
	echo '</table>';
	submit_button('Save Settings');
	echo '</form>';
	echo '<hr>';
	echo '<h2>Send Test Email</h2>';
	echo '<p>Send a test email using <code>wp_mail()</code> to verify delivery.</p>';
	echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
	echo '<input type="hidden" name="action" value="squatch_brevo_mailer_test">';
	wp_nonce_field('squatch_brevo_mailer_test');
	echo '<table class="form-table" role="presentation">';
	echo '<tr><th scope="row"><label for="squatch-brevo-test-email">Recipient Email</label></th><td><input type="email" id="squatch-brevo-test-email" name="test_email" class="regular-text" required></td></tr>';
	echo '</table>';
	submit_button('Send Test Email', 'secondary');
	echo '</form>';
	echo '</div>';
}

add_action('admin_post_squatch_brevo_mailer_test', 'squatch_brevo_mailer_test');

function squatch_brevo_mailer_test() {
	if(!current_user_can('manage_options')) {
		wp_die('You do not have permission to send a test email.');
	}

	check_admin_referer('squatch_brevo_mailer_test');

	$email = isset($_POST['test_email']) ? sanitize_email($_POST['test_email']) : '';

	if(!is_email($email)) {
		wp_safe_redirect(add_query_arg('brevo_test', 'invalid', admin_url('tools.php?page=squatch-brevo-mailer')));
		exit;
	}

	$sent = wp_mail($email, 'Squatch Brevo Mailer Test', '<h2>Success!</h2><p>This is a test email sent using WordPress wp_mail().</p>', array('Content-Type: text/html; charset=UTF-8'));

	wp_safe_redirect(add_query_arg('brevo_test', $sent ? 'sent' : 'failed', admin_url('tools.php?page=squatch-brevo-mailer')));
	exit;
}

add_action('admin_notices', function() {
	$screen = get_current_screen();

	if(!$screen || $screen->id !== 'tools_page_squatch-brevo-mailer' || empty($_GET['brevo_test'])) {
		return;
	}

	$status = sanitize_key($_GET['brevo_test']);

	switch($status) {
		case 'sent':
			echo '<div class="notice notice-success is-dismissible"><p>Test email was accepted by the configured mail handler.</p></div>';
			break;
		case 'failed':
			echo '<div class="notice notice-error is-dismissible"><p>Test email could not be sent. Check the WordPress or Brevo error log.</p></div>';
			break;
		case 'invalid':
			echo '<div class="notice notice-error is-dismissible"><p>Please enter a valid recipient email address.</p></div>';
			break;
	}
});

add_action('admin_head', function() {
	$screen = get_current_screen();

	if($screen && $screen->id === 'tools_page_squatch-brevo-mailer') {
		echo '<style>
			.squatch-plugin-header{display:flex;gap:18px;align-items:center;padding:18px 0}
			.squatch-plugin-header img{display:block;margin:0;width:54px;height:54px;background:#000;border-radius:50%;padding:2px}
			.squatch-header-text *{margin:0!important;padding:0!important}
			#footer-thankyou img{height:28px;vertical-align:middle}
		</style>';
	}
});

add_filter('admin_footer_text', function($footer_text) {
	$screen = get_current_screen();

	if($screen && $screen->id === 'tools_page_squatch-brevo-mailer') {
		$img_url = plugin_dir_url(__FILE__) . 'assets/built-by-squatch.svg';
		return '<span id="footer-thankyou"><a href="https://squatchcreative.com" title="Built By Squatch Creative" target="_blank"><img src="' . esc_url($img_url) . '" alt="Built By Squatch Creative"></a></span>';
	}

	return $footer_text;
});

add_filter('pre_wp_mail', 'squatch_brevo_mailer_send', 10, 2);
function squatch_brevo_mailer_send($return, $atts) {
	$settings = get_option('squatch_brevo_mailer_settings', array());

	if(empty($settings['api_key']) || empty($settings['sender_email'])) {
		return null;
	}

	$headers = squatch_brevo_mailer_parse_headers(isset($atts['headers']) ? $atts['headers'] : array());
	$to = squatch_brevo_mailer_parse_addresses(isset($atts['to']) ? $atts['to'] : array());

	if(empty($to)) {
		error_log('Squatch Brevo Mailer: No valid recipient address was provided.');
		return false;
	}

	$sender = array(
		'email' => $settings['sender_email'],
		'name' => !empty($settings['sender_name']) ? $settings['sender_name'] : get_bloginfo('name')
	);

	if(!empty($headers['from'])) {
		$sender = $headers['from'];
	}

	$payload = array(
		'sender' => $sender,
		'to' => $to,
		'subject' => isset($atts['subject']) ? (string) $atts['subject'] : '',
		'htmlContent' => isset($atts['message']) ? (string) $atts['message'] : ''
	);

	if(!empty($headers['cc'])) {
		$payload['cc'] = $headers['cc'];
	}

	if(!empty($headers['bcc'])) {
		$payload['bcc'] = $headers['bcc'];
	}

	if(!empty($headers['reply_to'])) {
		$payload['replyTo'] = $headers['reply_to'];
	}

	if(!empty($headers['content_type']) && stripos($headers['content_type'], 'text/plain') !== false) {
		unset($payload['htmlContent']);
		$payload['textContent'] = isset($atts['message']) ? (string) $atts['message'] : '';
	}

	if(!empty($atts['attachments'])) {
		$attachments = squatch_brevo_mailer_parse_attachments($atts['attachments']);

		if(!empty($attachments)) {
			$payload['attachment'] = $attachments;
		}
	}

	$response = wp_remote_post('https://api.brevo.com/v3/smtp/email', array(
		'timeout' => 30,
		'headers' => array(
			'accept' => 'application/json',
			'api-key' => $settings['api_key'],
			'content-type' => 'application/json'
		),
		'body' => wp_json_encode($payload)
	));

	if(is_wp_error($response)) {
		error_log('Squatch Brevo Mailer: ' . $response->get_error_message());
		return false;
	}

	$status_code = wp_remote_retrieve_response_code($response);

	if($status_code < 200 || $status_code >= 300) {
		error_log('Squatch Brevo Mailer: Brevo API returned HTTP ' . $status_code . ': ' . wp_remote_retrieve_body($response));
		return false;
	}

	return true;
}

function squatch_brevo_mailer_parse_headers($headers) {
	$parsed = array(
		'from' => null,
		'cc' => array(),
		'bcc' => array(),
		'reply_to' => null,
		'content_type' => ''
	);

	if(!is_array($headers)) {
		$headers = preg_split('/\r\n|\r|\n/', (string) $headers);
	}

	foreach($headers as $header) {
		if(is_array($header)) {
			continue;
		}

		$parts = explode(':', $header, 2);

		if(count($parts) !== 2) {
			continue;
		}

		$name = strtolower(trim($parts[0]));
		$value = trim($parts[1]);

		switch($name) {
			case 'from':
				$addresses = squatch_brevo_mailer_parse_addresses($value);
				if(!empty($addresses[0])) {
					$parsed['from'] = $addresses[0];
				}
				break;
			case 'cc':
				$parsed['cc'] = array_merge($parsed['cc'], squatch_brevo_mailer_parse_addresses($value));
				break;
			case 'bcc':
				$parsed['bcc'] = array_merge($parsed['bcc'], squatch_brevo_mailer_parse_addresses($value));
				break;
			case 'reply-to':
				$addresses = squatch_brevo_mailer_parse_addresses($value);
				if(!empty($addresses[0])) {
					$parsed['reply_to'] = $addresses[0];
				}
				break;
			case 'content-type':
				$parsed['content_type'] = $value;
				break;
		}
	}

	return $parsed;
}

function squatch_brevo_mailer_parse_addresses($addresses) {
	if(is_string($addresses)) {
		$addresses = preg_split('/,(?=(?:[^"]*"[^"]*")*[^"]*$)/', $addresses);
	}

	if(!is_array($addresses)) {
		$addresses = array($addresses);
	}

	$parsed = array();

	foreach($addresses as $address) {
		if(is_array($address)) {
			continue;
		}

		$address = trim($address);

		if(preg_match('/^(.*?)<([^<>]+)>$/', $address, $matches)) {
			$name = trim(trim($matches[1]), '"');
			$email = sanitize_email(trim($matches[2]));
		} else {
			$name = '';
			$email = sanitize_email($address);
		}

		if(is_email($email)) {
			$item = array('email' => $email);

			if($name !== '') {
				$item['name'] = sanitize_text_field($name);
			}

			$parsed[] = $item;
		}
	}

	return $parsed;
}

function squatch_brevo_mailer_parse_attachments($attachments) {
	if(!is_array($attachments)) {
		$attachments = array($attachments);
	}

	$parsed = array();

	foreach($attachments as $attachment) {
		if(!is_string($attachment) || !is_readable($attachment)) {
			continue;
		}

		$content = file_get_contents($attachment);

		if($content === false) {
			continue;
		}

		$parsed[] = array(
			'name' => basename($attachment),
			'content' => base64_encode($content)
		);
	}

	return $parsed;
}
