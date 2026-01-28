<?php
if (!defined('ABSPATH')) exit;

class WPLB_Submissions_Filter_Handler
{
    public static function filter_register_entry_column($field_keys, $form_type)
    {
        return apply_filters('wplb_register_entry_column', $field_keys, $form_type);
    }

    public static function filter_entry_display($val, $sub, $key, $key_value)
    {
        $args = ['key'  => is_int($key) ? $key_value : $key, 'value' => $val, 'entry' => $sub];
        $filtered = apply_filters('wplb_entry_display', $args);

        if (is_array($filtered) && array_key_exists('value', $filtered)) {
            $filtered = $filtered['value'];
        }

        if (is_array($filtered)) {
            $flatten = function ($arr) use (&$flatten) {
                $result = [];
                foreach ($arr as $v) {
                    $result[] = is_array($v) ? implode(', ', $flatten($v)) : $v;
                }
                return $result;
            };
            $filtered = implode(', ', $flatten($filtered));
        }

        return $filtered;
    }

    public static function filter_entry_actions($actions, $entry)
    {
        return apply_filters('wplb_entry_actions', $actions, $entry);
    }
}