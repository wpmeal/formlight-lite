<?php
if (!defined('ABSPATH')) exit;

class WPLB_Updater
{
    private static string $update_url   = WPLB_UPDATE_URL . 'wplb.json';
    private static ?object $update_data = null;

    /**
     * Initialize updater hooks
     */
    public static function init(): void {
        add_action('admin_notices', [__CLASS__, 'show_update_notice']);
        add_action('wp_ajax_wplb_dismiss_notice', [__CLASS__, 'dismiss_notice']);
        add_action('admin_enqueue_scripts', [__CLASS__, 'enqueue_admin_scripts']);
    }

    /**
     * Setter for update data (useful for testing)
     */
    public static function set_update_data(?object $data): void {
        self::$update_data = $data;
    }

    /**
     * Retrieve update data from remote JSON or cache
     */
    public static function get_update_data(): ?object {
        if (self::$update_data !== null) {
            return self::$update_data;
        }

        $response = self::wp_remote_get(self::$update_url);
        if (is_wp_error($response)) return null;

        $body = self::wp_remote_retrieve_body($response);
        if (!$body) return null;

        $data = json_decode($body);
        if (!$data || !isset($data->new_version)) return null;

        self::$update_data = $data;
        return $data;
    }

    protected static function get_plugin_data(string $file): array {
        return get_plugin_data($file, false, false);
    }

    protected static function wp_remote_get(string $url) {
        return wp_remote_get($url, ['timeout' => 10]);
    }

    protected static function wp_remote_retrieve_body($response) {
        return wp_remote_retrieve_body($response);
    }

    /**
     * Show pro upgrade notice in admin
     */
    public static function show_update_notice(): void {
        if (!current_user_can('manage_options')) {
            return;
        }

        // Check if user has dismissed the notice
        $user_id = get_current_user_id();
        $dismissed = get_user_meta($user_id, 'wplb_pro_notice_dismissed', true);
        if ($dismissed) {
            return;
        }

        // Only show on FormLight pages
        $screen = get_current_screen();
        if ($screen->id !== 'toplevel_page_wplb_form_submissions') {
            return;
        }

        $data = self::get_update_data();
        if (!$data || !isset($data->pro_notice)) {
            // Fallback to static notice if remote data unavailable
            self::show_static_pro_notice();
            return;
        }

        // Show dynamic pro upgrade notice from remote JSON
        $notice = $data->pro_notice;
        $notice_id = 'wplb_pro_notice';

        echo '<div class="notice notice-info is-dismissible" id="' . esc_attr($notice_id) . '" data-notice-id="' . esc_attr($notice_id) . '">';
        if (!empty($notice->title)) {
            echo '<p><strong>' . esc_html($notice->title) . '</strong></p>';
        }
        if (!empty($notice->message)) {
            echo '<p>' . esc_html($notice->message) . '</p>';
        }
        if (!empty($notice->features) && is_array($notice->features)) {
            echo '<ul style="list-style-type: disc; margin-left: 20px;">';
            foreach ($notice->features as $feature) {
                echo '<li>' . esc_html($feature) . '</li>';
            }
            echo '</ul>';
        }
        if (!empty($notice->button_text) && !empty($notice->button_url)) {
            echo '<p><a href="' . esc_url($notice->button_url) . '" target="_blank" class="button button-primary">' . esc_html($notice->button_text) . '</a></p>';
        }
        echo '</div>';

        // Add JavaScript for dismissal
        self::add_dismiss_script($notice_id);
    }

    /**
     * Fallback static pro notice
     */
    private static function show_static_pro_notice(): void {
        $notice_id = 'wplb_pro_notice_static';
        echo '<div class="notice notice-info is-dismissible" id="' . esc_attr($notice_id) . '" data-notice-id="' . esc_attr($notice_id) . '">';
        echo '<p><strong>' . esc_html__('🚀 Upgrade to FormLight Pro!', 'formlight') . '</strong></p>';
        echo '<p>' . esc_html__('Unlock premium features:', 'formlight') . '</p>';
        echo '<ul style="list-style-type: disc; margin-left: 20px;">';
        echo '<li>' . esc_html__('Email notifications', 'formlight') . '</li>';
        echo '<li>' . esc_html__('Advanced payment gateways (Stripe, PayPal)', 'formlight') . '</li>';
        echo '<li>' . esc_html__('Third-party integrations (Mailchimp, Zapier)', 'formlight') . '</li>';
        echo '<li>' . esc_html__('Premium form templates', 'formlight') . '</li>';
        echo '<li>' . esc_html__('Priority support', 'formlight') . '</li>';
        echo '<li>' . esc_html__('Business and developer licenses available', 'formlight') . '</li>';
        echo '</ul>';
        echo '<p><a href="' . esc_url(WPLB_UPDATE_URL) . '" target="_blank" class="button button-primary">' . esc_html__('Upgrade Now', 'formlight') . '</a></p>';
        echo '</div>';
        self::add_dismiss_script($notice_id);
    }

    /**
     * Handle AJAX notice dismissal
     */
    public static function dismiss_notice(): void {
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized');
        }

        check_ajax_referer('wplb_dismiss_notice', 'nonce');

        $notice_id = sanitize_text_field(wp_unslash($_POST['notice_id'] ?? ''));
        if ($notice_id === 'wplb_pro_notice' || $notice_id === 'wplb_pro_notice_static') {
            $user_id = get_current_user_id();
            update_user_meta($user_id, 'wplb_pro_notice_dismissed', true);
        }

        wp_send_json_success();
    }

    /**
     * Enqueue admin scripts for notice dismissal
     */
    public static function enqueue_admin_scripts(): void {
        $screen = get_current_screen();
        if ($screen->id !== 'toplevel_page_wplb_form_submissions') {
            return;
        }

        // Check if notice is shown
        $user_id = get_current_user_id();
        $dismissed = get_user_meta($user_id, 'wplb_pro_notice_dismissed', true);
        if ($dismissed) {
            return;
        }

        wp_enqueue_script('jquery');
        
        $script = "
        jQuery(document).ready(function($) {
            $(document).on('click', '.notice.is-dismissible[data-notice-id^=\"wplb_pro_notice\"] .notice-dismiss', function() {
                var noticeId = $(this).closest('.notice').data('notice-id');
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'wplb_dismiss_notice',
                        notice_id: noticeId,
                        nonce: '" . wp_create_nonce('wplb_dismiss_notice') . "'
                    }
                });
            });
        });
        ";
        
        wp_add_inline_script('jquery', $script);
    }

    /**
     * Add JavaScript for notice dismissal
     */
    private static function add_dismiss_script(string $notice_id): void {
        // Script is now handled by enqueue_admin_scripts()
        // This method is kept for backward compatibility but does nothing
    }
}

WPLB_Updater::init();
