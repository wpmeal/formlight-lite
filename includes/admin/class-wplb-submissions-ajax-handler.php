<?php
if (!defined('ABSPATH')) exit;

class WPLB_Submissions_Ajax_Handler
{
    private static $ajax_response;

    public static function init()
    {
        if (!self::$ajax_response) {
            self::$ajax_response = new WPLB_Ajax_Response();
        }
    }

    public static function handle_ajax()
    {
        if (!current_user_can('manage_options')) {
            self::$ajax_response->error(['message' => esc_html__('No permission', 'formlight')]);
        }

        self::$ajax_response->verify_nonce(WPLB_Submissions::NONCE_ACTION, 'nonce');

        $action = sanitize_text_field(wp_unslash($_POST['action'] ?? ''));

        if ($action === 'wplb_get_submissions_page') {
            self::ajax_get_submissions_page();
        } elseif ($action === 'wplb_get_form_submissions') {
            self::ajax_get_form_submissions();
        } else {
            self::$ajax_response->error(['message' => esc_html__('Invalid action', 'formlight')]);
        }
    }

    private static function ajax_get_submissions_page()
    {
        global $wpdb;

        $paged = max(1, intval(wp_unslash($_POST['paged'] ?? 1)));
        $posts_per_page = WPLB_Submissions::$POSTS_PER_PAGE;
        $post_id = intval(wp_unslash($_POST['post_id'] ?? 0));

        if ($post_id > 0) {
            $post_ids = [$post_id];
        } else {
            $post_ids = $wpdb->get_col($wpdb->prepare(
                "SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key LIKE %s",
                'wplb_form_submission_%'
            ));
        }

        if (empty($post_ids)) {
            self::$ajax_response->success([
                'posts_html'      => '<p>' . esc_html__('No submissions found.', 'formlight') . '</p>',
                'pagination_html' => ''
            ]);
        }

        $query = new WP_Query([
            'post_type'      => ['post', 'page'],
            'posts_per_page' => $posts_per_page,
            'paged'          => $paged,
            'post__in'       => $post_ids,
            'orderby'        => 'post_date',
            'order'          => 'DESC',
            'no_found_rows'  => false,
        ]);

        $posts = $query->posts;
        $response = WPLB_Submissions_HTML_Renderer::build_posts_html($posts);

        $pagination_html = WPLB_Submissions_HTML_Renderer::render_pagination(
            $paged,
            $posts_per_page,
            $query->found_posts,
            ['class' => 'wplb-posts-pagination']
        );

        self::$ajax_response->success([
            'posts_html'      => $response['html'],
            'pagination_html' => $pagination_html,
            'autoLoadForms'   => $response['autoLoadForms']
        ]);
    }

    private static function ajax_get_form_submissions()
    {
        global $wpdb;

        $post_id = intval(wp_unslash($_POST['post_id'] ?? 0));
        $form_id = sanitize_text_field(wp_unslash($_POST['form_id'] ?? ''));
        $paged   = max(1, intval(wp_unslash($_POST['paged'] ?? 1)));
        $per_page = WPLB_Submissions::$SUBMISSIONS_PER_PAGE;
        $search_term = trim(sanitize_text_field(wp_unslash($_POST['search'] ?? '')));

        if ($post_id === 0 || $form_id === '') {
            self::$ajax_response->error(['message' => esc_html__('Invalid request', 'formlight')]);
        }

        // Get all submissions for the form
        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT meta_value, meta_key
                 FROM {$wpdb->postmeta}
                 WHERE post_id = %d AND meta_key LIKE %s
                 ORDER BY meta_id DESC",
                $post_id,
                'wplb_form_submission_' . $form_id . '_%'
            ),
            ARRAY_A
        );

        $all_subs = [];
        foreach ($rows as $row) {
            $sub = maybe_unserialize($row['meta_value']);
            if (!is_array($sub)) $sub = ['data' => [], 'submitted' => '-'];
            $sub['db_meta_key'] = $row['meta_key'];
            $sub['__form_id']   = $form_id;
            $all_subs[] = $sub;
        }
        // Filter by search term if provided
        if ($search_term !== '') {
            $filtered_subs = array_filter($all_subs, function ($sub) use ($search_term) {
                return self::search_in_submission($sub, $search_term);
            });
        } else {
            $filtered_subs = $all_subs;
        }

        $total_form_subs = count($filtered_subs);

        if ($total_form_subs === 0) {
            self::$ajax_response->success(['html' => '<p>' . esc_html__('No submissions for this form.', 'formlight') . '</p>']);
        }

        // Apply pagination
        $offset = ($paged - 1) * $per_page;
        $subs = array_slice($filtered_subs, $offset, $per_page);

        $html = WPLB_Submissions_HTML_Renderer::build_form_submissions_html($subs, $post_id, $form_id, $paged, $per_page, $total_form_subs);
        self::$ajax_response->success(['html' => $html]);
    }

    private static function search_in_submission($sub, $search_term)
    {
        // Search in submitted date
        if (stripos($sub['submitted'] ?? '', $search_term) !== false) {
            return true;
        }

        // Search recursively in data array
        if (isset($sub['data']) && is_array($sub['data'])) {
            if (self::search_in_array($sub['data'], $search_term)) {
                return true;
            }
        }

        // Search in all other submission values (like form_type, api_result, etc.)
        foreach ($sub as $key => $value) {
            if ($key === 'data' || $key === 'submitted') {
                continue; // Already searched these
            }

            if (is_string($value) && stripos($value, $search_term) !== false) {
                return true;
            } elseif (is_array($value)) {
                if (self::search_in_array($value, $search_term)) {
                    return true;
                }
            }
        }

        return false;
    }

    private static function search_in_array($array, $search_term)
    {
        foreach ($array as $value) {
            if (is_array($value)) {
                if (self::search_in_array($value, $search_term)) {
                    return true;
                }
            } elseif (is_string($value) && stripos($value, $search_term) !== false) {
                return true;
            }
        }
        return false;
    }

    public static function ajax_export_csv()
    {
        if (!current_user_can('manage_options')) {
            self::$ajax_response->error(['message' => esc_html__('No permission', 'formlight')]);
        }

        self::$ajax_response->verify_nonce(WPLB_Submissions::NONCE_ACTION, 'nonce');

        $post_id = intval(wp_unslash($_POST['post_id'] ?? 0));
        $form_id = sanitize_text_field(wp_unslash($_POST['form_id'] ?? ''));

        if ($post_id === 0 || $form_id === '') {
            self::$ajax_response->error(['message' => esc_html__('Invalid request', 'formlight')]);
        }

        $csv = WPLB_Submissions_CSV_Exporter::export_csv_string($post_id, $form_id);
        if ($csv === '') {
            self::$ajax_response->error(['message' => esc_html__('No submissions to export.', 'formlight')]);
        }

        $filename = 'submissions-' . preg_replace('/[^A-Za-z0-9\-_]/', '_', $form_id) . '.csv';
        self::$ajax_response->success(['filename' => $filename, 'csv' => $csv]);
    }

    public static function ajax_delete_submission()
    {
        if (!current_user_can('manage_options')) {
            self::$ajax_response->error(['message' => esc_html__('No permission', 'formlight')]);
        }

        self::$ajax_response->verify_nonce(WPLB_Submissions::NONCE_ACTION, 'nonce');

        $post_id = intval(wp_unslash($_POST['post_id'] ?? 0));
        $db_meta_key = sanitize_text_field(wp_unslash($_POST['db_meta_key'] ?? ''));

        if ($post_id === 0 || $db_meta_key === '' || strpos($db_meta_key, 'wplb_form_submission_') !== 0) {
            self::$ajax_response->error(['message' => esc_html__('Invalid request', 'formlight')]);
        }

        $deleted = delete_post_meta($post_id, $db_meta_key);
        if ($deleted) {
            self::$ajax_response->success(['message' => esc_html__('Submission deleted.', 'formlight')]);
        } else {
            self::$ajax_response->error(['message' => esc_html__('Failed to delete submission.', 'formlight')]);
        }
    }

    public static function ajax_delete_multiple_submissions()
    {
        if (!current_user_can('manage_options')) {
            self::$ajax_response->error(['message' => esc_html__('No permission', 'formlight')]);
        }

        self::$ajax_response->verify_nonce(WPLB_Submissions::NONCE_ACTION, 'nonce');

        $post_id = intval(wp_unslash($_POST['post_id'] ?? 0));
        $raw_keys = isset($_POST['db_meta_keys'])
            ? array_map('sanitize_text_field', wp_unslash((array) $_POST['db_meta_keys']))
            : [];
        $keys = array_map('sanitize_key', (array) $raw_keys);

        if ($post_id === 0 || !is_array($keys) || empty($keys)) {
            self::$ajax_response->error(['message' => esc_html__('Invalid request', 'formlight')]);
        }

        $deleted_count = 0;
        foreach ($keys as $k) {
            $k = sanitize_text_field($k);
            if (strpos($k, 'wplb_form_submission_') === 0) {
                if (delete_post_meta($post_id, $k)) {
                    $deleted_count++;
                }
            }
        }

        /* translators: %d: number of submissions deleted */
        self::$ajax_response->success(['message' => sprintf(_n('%d submission deleted.', '%d submissions deleted.', $deleted_count, 'formlight'), $deleted_count)]);
    }

    public static function ajax_delete_all_submissions()
    {
        if (!current_user_can('manage_options')) {
            self::$ajax_response->error(['message' => esc_html__('No permission', 'formlight')]);
        }

        self::$ajax_response->verify_nonce(WPLB_Submissions::NONCE_ACTION, 'nonce');

        $post_id = intval(wp_unslash($_POST['post_id'] ?? 0));
        $form_id = sanitize_text_field(wp_unslash($_POST['form_id'] ?? ''));

        if ($post_id === 0 || $form_id === '') {
            self::$ajax_response->error(['message' => esc_html__('Invalid request', 'formlight')]);
        }

        global $wpdb;
        $deleted = $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$wpdb->postmeta} WHERE post_id=%d AND meta_key LIKE %s",
                $post_id,
                'wplb_form_submission_' . $form_id . '_%'
            )
        );

        /* translators: %d: number of submissions deleted */
        self::$ajax_response->success(['message' => sprintf(_n('%d submission deleted.', '%d submissions deleted.', $deleted, 'formlight'), $deleted)]);
    }
}
