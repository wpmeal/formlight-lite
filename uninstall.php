<?php
/**
 * Uninstall FormLight Plugin
 *
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

require_once __DIR__ . '/includes/utilities/class-wplb-helper.php';

global $wpdb;

try {

    $wplb_delete_data = get_option('wplb_confirm_delete_data', false);
    WPLB_Helper::log_info('FormLight', 'Uninstall started. Delete flag: ' . ($wplb_delete_data ? 'true' : 'false'));

    if ($wplb_delete_data) {

        // Load field names from JSON so we know which options to delete
        $wplb_json_file = plugin_dir_path(__FILE__) . 'assets/json/settings-fields.json';

        if (file_exists($wplb_json_file)) {
            $wplb_json_content = file_get_contents($wplb_json_file);
            $wplb_fields = json_decode($wplb_json_content, true);

            if (json_last_error() === JSON_ERROR_NONE && is_array($wplb_fields)) {
                foreach ($wplb_fields as $wplb_field) {
                    if (!empty($wplb_field['name'])) {
                        if (delete_option($wplb_field['name'])) {
                            WPLB_Helper::log_info('FormLight', "Deleted option: {$wplb_field['name']}");
                        }
                    }
                }
            } else {
                throw new Exception('Invalid JSON in settings-fields.json');
            }
        } else {
            WPLB_Helper::log_error('FormLight', 'settings-fields.json not found.');
        }

        // Delete form submission meta
        $wplb_deleted = $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE %s",
                'wplb_form_submission_%'
            )
        );

        if ($wplb_deleted !== false) {
            WPLB_Helper::log_info('FormLight', "Deleted $wplb_deleted submission meta rows.");
        }

        // Cleanup confirmation flag
        if (delete_option('wplb_confirm_delete_data')) {
            WPLB_Helper::log_info('FormLight', 'Confirmation flag deleted.');
        }

        WPLB_Helper::log_info('FormLight', 'Uninstall completed successfully.');
    } else {
        WPLB_Helper::log_info('FormLight', 'Delete data flag not set. Skipping cleanup.');
    }

} catch (Throwable $e) {
    WPLB_Helper::log_error('FormLight', 'Uninstall ERROR: ' . $e->getMessage());
}
