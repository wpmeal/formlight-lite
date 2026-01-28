<?php
if (!defined('ABSPATH')) exit;

class WPLB_Submissions_CSV_Exporter
{
    public static function export_csv_string($post_id, $form_id = '')
    {
        global $wpdb;

        $submissions_raw = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key LIKE %s ORDER BY meta_id DESC",
                $post_id,
                'wplb_form_submission_' . $form_id . '_%'
            ),
            ARRAY_A
        );

        $subs = array_map(fn($row) => maybe_unserialize($row['meta_value']), $submissions_raw);
        if (empty($subs)) {
            return '';
        }

        $form_type = WPLB_Submissions_Data_Handler::get_form_type_by_form_id($post_id, $form_id);
        $field_keys = WPLB_Submissions_Data_Handler::normalize_field_keys($subs);
        $field_keys = WPLB_Submissions_Filter_Handler::filter_register_entry_column($field_keys, $form_type);

        $headers = array_merge([__('User/Guest', 'formlight'), __('Date', 'formlight')], $field_keys);

        $csv_lines = [];

        // Add headers
        $csv_lines[] = self::array_to_csv($headers);

        // Add data rows
        foreach ($subs as $sub) {
            $row = [
                !empty($sub['user_id'])
                    ? sprintf(/* translators: %d: user ID */ __('User #%d', 'formlight'), $sub['user_id'])
                    : __('Guest', 'formlight'),
                $sub['submitted'] ?? '-'
            ];

            foreach ($field_keys as $key => $key_val) {
                $val = $sub['data'][$key_val] ?? '';
                $row[] = WPLB_Submissions_Filter_Handler::filter_entry_display($val, $sub, $key, $key_val, $form_id, $post_id);
            }

            $csv_lines[] = self::array_to_csv($row);
        }

        return implode("\n", $csv_lines);
    }

    /**
     * Convert array to CSV string without file operations
     */
    private static function array_to_csv($array) {
        $escaped = [];
        foreach ($array as $field) {
            // Escape quotes and wrap in quotes if contains comma, quote, or newline
            $field = str_replace('"', '""', $field);
            if (strpos($field, ',') !== false || strpos($field, '"') !== false || strpos($field, "\n") !== false) {
                $field = '"' . $field . '"';
            }
            $escaped[] = $field;
        }
        return implode(',', $escaped);
    }
}