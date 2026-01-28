<?php
if (!defined('ABSPATH')) exit;

class WPLB_Submissions_Data_Handler
{
    public static function get_form_type_by_form_id(int $post_id, string $form_id): ?string
    {
        global $wpdb;

        $meta_key_like = $wpdb->esc_like('wplb_form_submission_' . $form_id . '_') . '%';

        $row = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key LIKE %s LIMIT 1",
                $post_id,
                $meta_key_like
            ),
            ARRAY_A
        );

        if (!$row) {
            return null;
        }

        $meta_value = maybe_unserialize($row['meta_value']);

        return is_array($meta_value) && isset($meta_value['form_type'])
            ? $meta_value['form_type']
            : null;
    }

    public static function get_form_ids_for_post($post_id)
    {
        global $wpdb;
        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT meta_key, meta_value FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key LIKE %s",
                $post_id,
                $wpdb->esc_like('wplb_form_submission_') . '%'
            ),
            ARRAY_A
        );

        $forms = [];

        foreach ($rows as $row) {
            $meta_key_str = $row['meta_key'];
            $meta_value = maybe_unserialize($row['meta_value']);

            if (preg_match('/^wplb_form_submission_([a-zA-Z0-9\-]+[a-zA-Z0-9\-_]*)_/', $meta_key_str, $matches)) {
                $form_id = $matches[1];
                $form_type = is_array($meta_value) && isset($meta_value['form_type'])
                    ? $meta_value['form_type']
                    : null;

                $forms[$form_id] = $form_type;
            }
        }

        ksort($forms, SORT_STRING);
        return $forms;
    }

    public static function normalize_field_keys($subs)
    {
        $field_keys = [];
        foreach ($subs as $s) {
            if (!empty($s['data']) && is_array($s['data'])) {
                foreach ($s['data'] as $k => $v) {
                    if ($k !== 'form_id' && $k !== 'form_data') {
                        $field_keys[] = $k;
                    }
                }
            }
        }

        $field_keys = array_values(array_unique($field_keys));
       // sort($field_keys, SORT_STRING);

        return $field_keys;
    }
}