<?php
if (!defined('ABSPATH')) exit;

class WPLB_Form_Handler
{
	public $ajax_response;
	public function __construct()
	{
		if (empty($this->ajax_response)) {
			$this->ajax_response = new WPLB_Ajax_Response();
		}

		// Custom forms
		add_action('wp_ajax_nopriv_wplb_custom_form', [$this, 'handle_custom_form']);
		add_action('wp_ajax_wplb_custom_form', [$this, 'handle_custom_form']);

		// Third-party forms
		add_action('wp_ajax_nopriv_wplb_thirdparty_form', [$this, 'handle_thirdparty_form']);
		add_action('wp_ajax_wplb_thirdparty_form', [$this, 'handle_thirdparty_form']);

		// File uploads
		add_action('wp_ajax_wplb_upload_file', [$this, 'wplb_upload_file']);
		add_action('wp_ajax_nopriv_wplb_upload_file', [$this, 'wplb_upload_file']);

		// Finalize submission
		add_action('wp_ajax_wplb_finalize_submission', [$this, 'wplb_handle_finalize_submission']);
		add_action('wp_ajax_nopriv_wplb_finalize_submission', [$this, 'wplb_handle_finalize_submission']);
	}

	// ------------------- UTILITY -------------------
	protected function json_success(array $data)
	{
		return $this->ajax_response->success($data);
		// echo wp_json_encode(array_merge(['success' => true], $data));
		// wp_die();

	}

	protected function json_error(array $data)
	{
		return $this->ajax_response->error($data);
		// echo wp_json_encode(array_merge(['success' => false], $data));
		// wp_die();
	}

	protected function handle_save_form_ajax($response)
	{
		echo wp_json_encode($response);
		wp_die();
	}

	protected function check_ajax_ref($action, $name)
	{
		check_ajax_referer($action, $name);
	}



	// ------------------- CUSTOM FORM -------------------
	public function handle_custom_form()
	{
		$this->check_ajax_ref('wplb_nonce', 'nonce');

		$post_id = intval(wp_unslash($_POST['post_id'] ?? 0));
		$processed_data = [];

		foreach ($_POST as $name => $value) {
			if (in_array($name, ['action', 'nonce', 'post_id', 'submit', 'form_type'], true)) {
				continue;
			}

			$processed_data[$name] = is_array($value) ? array_map('sanitize_text_field', $value) : sanitize_text_field($value);
		}

		$save_result = $this->save_form_submission('custom_form', $post_id, $processed_data);

		$this->handle_save_form_ajax($save_result);
	}

	// ------------------- THIRD-PARTY FORM -------------------
	public function handle_thirdparty_form()
	{
		$this->check_ajax_ref('wplb_nonce', 'nonce');

		$form_type = sanitize_text_field(wp_unslash($_POST['form_type'] ?? ''));
		$post_id   = intval(wp_unslash($_POST['post_id'] ?? 0));

		$mapped_data = [];
		foreach ($_POST as $key => $value) {
			if (!in_array($key, ['action', 'form_data', 'form_type', 'post_id', 'nonce', 'submit', 'formData'], true)) {
				$mapped_data[$key] = sanitize_text_field($value);
			}
		}

		$save_result = $this->save_form_submission($form_type, $post_id, $mapped_data);

		if (!$save_result['success']) {
			$this->handle_save_form_ajax($save_result);
		}

		$response = apply_filters('wplb_thirdparty_submission', $save_result, $form_type, $post_id, $mapped_data);
		$res = self::update_submission($post_id, $save_result, $response);

		$this->handle_save_form_ajax($response);
	}

	// ------------------- FILE UPLOAD -------------------
	protected function do_upload($file, $overrides)
	{
		return wp_handle_upload($file, $overrides);
	}

	public function wplb_upload_file()
	{
		$this->check_ajax_ref('wplb_nonce', 'nonce');

		if (!is_user_logged_in() || !current_user_can('upload_files')) {
			return $this->json_error([
				'message' => __('You do not have permission to upload files.', 'formlight'),
				'status'  => 403
			]);
		}

		if (empty($_FILES['file'])) {
			return $this->json_error([
				'message' => __('No file uploaded', 'formlight'),
				'status'  => 400
			]);
		}

		$file = [
			'name'     => sanitize_file_name(wp_unslash($_FILES['file']['name'] ?? '')),
			'type'     => sanitize_mime_type(wp_unslash($_FILES['file']['type'] ?? '')),
			'tmp_name' => $_FILES['file']['tmp_name'] ?? '',
			'error'    => absint($_FILES['file']['error'] ?? 0),
			'size'     => absint($_FILES['file']['size'] ?? 0),
		];

		$allowed_option = get_option('wplb_allowed_file_types', false);
		if (!$allowed_option) {
			$allowed_option = 'image/jpeg,image/png,application/pdf';
		}
		$allowed_types = array_map('trim', explode(',', $allowed_option));
		$allowed_types = array_map('strtolower', $allowed_types);
		if (!in_array($file['type'], $allowed_types, true)) {
			return $this->json_error([
				'message' => __('File type not allowed', 'formlight'),
				'status'  => 415
			]);
		}

		$movefile = $this->do_upload($file, ['test_form' => false]);

		if ($movefile && !isset($movefile['error'])) {
			$filename = $movefile['file'];
			$filetype = wp_check_filetype(basename($filename), null);

			$attachment = [
				'guid'           => $movefile['url'],
				'post_mime_type' => $filetype['type'],
				'post_title'     => sanitize_file_name(basename($filename)),
				'post_content'   => '',
				'post_status'    => 'inherit',
			];

			$attach_id  = wp_insert_attachment($attachment, $filename);
			$attach_data = wp_generate_attachment_metadata($attach_id, $filename);
			wp_update_attachment_metadata($attach_id, $attach_data);

			return $this->json_success([
				'message'  => __('File uploaded successfully', 'formlight'),
				'response' => [
					'file_url'      => $movefile['url'],
					'file_path'     => $movefile['file'],
					'attachment_id' => $attach_id
				],
				'status'   => 200
			]);
		}

		return $this->json_error([
			'message' => $movefile['error'] ?? __('Unknown error', 'formlight'),
			'status'  => 500
		]);
	}

	// ------------------- FINALIZE SUBMISSION -------------------
	public function wplb_handle_finalize_submission()
	{
		$this->check_ajax_ref('wplb_nonce', 'nonce');

		$post_id      = intval(wp_unslash($_POST['post_id'] ?? 0));
		$db_meta_key  =  "wplb_form_submission_" . sanitize_text_field(wp_unslash($_POST['form_id'] ?? '')) . "_" . sanitize_text_field(wp_unslash($_POST['meta_key'] ?? ''));
		$final_result = isset($_POST['final_result']) && is_array($_POST['final_result'])
			? array_map('sanitize_text_field', wp_unslash($_POST['final_result']))
			: [];
		$success = self::update_form_submission($post_id, $db_meta_key, $final_result);
		if ($success) {
			return $this->json_success([
				'message' => __('Submission updated successfully', 'formlight')
			]);
		}

		return $this->json_error([
			'message' => __('No pending submission found or missing data', 'formlight')
		]);
	}

	// ------------------- FORM SAVE & UPDATE -------------------
	public function save_form_submission($form_type, $post_id, $data, $api_response = null)
	{
		if (!$post_id || !get_post($post_id)) {
			return ['success' => false, 'message' => __('Invalid Post ID', 'formlight'), 'status' => 400];
		}

		if (empty($data)) {
			return ['success' => false, 'message' => __('Form data is empty', 'formlight'), 'status' => 400];
		}

		$form_id = !empty($data['form_id']) ? sanitize_text_field($data['form_id']) : null;

		if (!$form_id) {
			return ['success' => false, 'message' => __('Missing form_id in form data', 'formlight'), 'status' => 400];
		}

		$user_id = get_current_user_id();
		$metaKey = ($user_id ? "user-{$user_id}-" : "guest-") . time();

		$submission = [
			'form_id'    => $form_id,
			'meta_key'   => $metaKey,
			'form_type'  => $form_type,
			'post_id'    => $post_id,
			'user_id'    => $user_id,
			'data'       => $data,
			'api_result' => $api_response,
			'submitted'  => current_time('mysql'),
		];

		$unique_meta_key = 'wplb_form_submission_' . $form_id . '_' . $metaKey;
		$saved = add_post_meta($post_id, $unique_meta_key, $submission);

		if (!$saved) {
			return ['success' => false, 'message' => __('Failed to save form submission', 'formlight'), 'status' => 500];
		}

		return ['success' => true, 'message' => __('Form submitted successfully!', 'formlight'), 'response' => ['form_data' => $data, 'save' => $submission], 'status' => 200];
	}

	public static function update_form_submission(int $post_id, string $db_meta_key, $api_response): bool
	{
		if (!is_array($api_response)) {
			$api_response = ['status' => $api_response, 'message' => ''];
		}
		if (!$post_id || empty($db_meta_key) || empty($api_response)) {
			WPLB_Helper::log_error('FormHandler', "update_form_submission: Invalid input - post_id: {$post_id}, meta_key: {$db_meta_key}");
			return false;
		}

		$submission = get_post_meta($post_id, $db_meta_key, true);
		if (empty($submission)) {
			WPLB_Helper::log_error('FormHandler', "update_form_submission: No existing submission found for post_id {$post_id} and meta_key {$db_meta_key}");
			return false;
		}

		$submission['api_result'] = $api_response;
		$result = update_post_meta($post_id, $db_meta_key, $submission);

		if ($result === false) {
			WPLB_Helper::log_error('FormHandler', "update_form_submission: Failed to update post meta for post_id {$post_id} and meta_key {$db_meta_key}");
			return false;
		}

		return true;
	}



	public static function update_submission(int $post_id, array $save_result, array $api_response): bool
	{
		$meta_key    = $save_result['response']['save']['meta_key'] ?? '';
		$form_id     = $save_result['response']['save']['form_id'] ?? '';
		$api_result  = $api_response['response']['api_result'] ?? null;
		$db_meta_key = 'wplb_form_submission_' . $form_id . '_' . $meta_key;

		if (empty($meta_key) || empty($form_id) || empty($api_result)) {
			WPLB_Helper::log_error('FormHandler', 'update_submission: Invalid arguments detected');
			return false;
		}

		return self::update_form_submission($post_id, $db_meta_key, $api_result);
	}
}

// Initialize AJAX handlers
new WPLB_Form_Handler();
