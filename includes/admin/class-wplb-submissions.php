<?php
if (!defined('ABSPATH')) exit;

require_once __DIR__ . '/class-wplb-submissions-ajax-handler.php';
require_once __DIR__ . '/class-wplb-submissions-html-renderer.php';
require_once __DIR__ . '/class-wplb-submissions-data-handler.php';
require_once __DIR__ . '/class-wplb-submissions-filter-handler.php';
require_once __DIR__ . '/class-wplb-submissions-csv-exporter.php';

class WPLB_Submissions
{
	public static $POSTS_PER_PAGE;
	public static $SUBMISSIONS_PER_PAGE;
	const NONCE_ACTION = 'wplb_submissions_nonce';
	public static $ajax_response;

	public static function init()
	{
		if (!self::$ajax_response) {
			self::$ajax_response = new WPLB_Ajax_Response();
		}
		self::$POSTS_PER_PAGE = max(1, intval(get_option('wplb_posts_per_page', 10)));
		self::$SUBMISSIONS_PER_PAGE = max(1, intval(get_option('wplb_submissions_per_page', 10)));

		WPLB_Submissions_Ajax_Handler::init();

		add_action('admin_menu', [__CLASS__, 'add_submissions_page']);
		add_action('admin_enqueue_scripts', [__CLASS__, 'enqueue_admin_assets']);
		add_action('wp_ajax_wplb_get_submissions_page', ['WPLB_Submissions_Ajax_Handler', 'handle_ajax']);
		add_action('wp_ajax_wplb_get_form_submissions', ['WPLB_Submissions_Ajax_Handler', 'handle_ajax']);
		add_action('wp_ajax_wplb_delete_submission', ['WPLB_Submissions_Ajax_Handler', 'ajax_delete_submission']);
		add_action('wp_ajax_wplb_export_csv', ['WPLB_Submissions_Ajax_Handler', 'ajax_export_csv']);
		add_action('wp_ajax_wplb_delete_multiple_submissions', ['WPLB_Submissions_Ajax_Handler', 'ajax_delete_multiple_submissions']);
		add_action('wp_ajax_wplb_delete_all_submissions', ['WPLB_Submissions_Ajax_Handler', 'ajax_delete_all_submissions']);
	}
	public static function enqueue_admin_assets($hook)
	{
		if ($hook !== 'toplevel_page_wplb_form_submissions') return;

		wp_enqueue_style('wplb-bootstrap-css');

		wp_enqueue_style(
			'wplb-admin-css',
			WPLB_PLUGIN_URL . 'assets/css/wplb-admin.css',
			[],
			'1.0'
		);
		

		wp_enqueue_script(
			'wplb-admin-js',
			WPLB_PLUGIN_URL . 'src/wplb-admin.js',
			['jquery'],
			'1.0',
			true
		);

		wp_localize_script('wplb-admin-js', 'WPLB', [
			'ajaxUrl'          => admin_url('admin-ajax.php'),
			'nonce'            => wp_create_nonce(self::NONCE_ACTION),
			'confirmDelete'    => esc_js(__('Are you sure you want to delete this submission?', 'formlight')),
			'confirmDeleteAll' => esc_js(__('Are you sure you want to delete all submissions for this form?', 'formlight')),
			'failedDelete'     => esc_js(__('Failed to delete submission.', 'formlight')),
			'failedDeleteAll'  => esc_js(__('Failed to delete all submissions.', 'formlight')),
			'noRowsSelected'   => esc_js(__('No rows selected.', 'formlight')),
			'loadingError'     => esc_js(__('Error loading submissions.', 'formlight')),
			'failedExport'     => esc_js(__('Failed to export CSV.', 'formlight')),
		]);
	}

	public static function add_submissions_page()
	{
		add_menu_page(
			__('FormLight', 'formlight'),
			__('FormLight', 'formlight'),
			'manage_options',
			'wplb_form_submissions',
			[__CLASS__, 'render_submissions_page'],
			'dashicons-feedback',
			25
		);
	}

	public static function render_submissions_page()
	{
		if (!current_user_can('manage_options')) wp_die(esc_html__('No permission', 'formlight'));

		global $wpdb;

		echo '<div id="wplb-subs-wrapper" class="wrap">';
		echo '<h1>' . esc_html__('FormLight Entries', 'formlight') . '</h1>';
		echo '<div class="mb-3 d-flex align-items-center gap-2 flex-wrap">';

		// Fetch only posts/pages that have submissions
		$post_ids = $wpdb->get_col(
			"SELECT DISTINCT post_id
	        FROM {$wpdb->postmeta}
	        WHERE meta_key LIKE 'wplb_form_submission_%'"
		);

		if (!empty($post_ids)) {
			$posts = get_posts([
				'post_type'      => ['post', 'page'],
				'post__in'       => $post_ids,
				'posts_per_page' => -1,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'post_status'    => 'any',
			]);

			echo '<select id="wplb-post-selector" class="regular-text">';
			echo '<option value="">' . esc_html__('Select a page or post', 'formlight') . '</option>';
			foreach ($posts as $post) {
				echo '<option value="' . esc_attr($post->ID) . '">' . esc_html($post->post_title ?: __('(No title)', 'formlight')) . '</option>';
			}
			echo '</select>';
		}
		echo '<a href="' . esc_url(admin_url('admin.php?page=wplb_settings')) . '" class="button button-primary">' . esc_html__('Go to Settings', 'formlight') . '</a>';
		echo '</div>'; // .wrap > div
		echo '<div id="wplb-submissions-container" class="mt-3"></div>';
		echo '</div>';
	}
}

WPLB_Submissions::init();
