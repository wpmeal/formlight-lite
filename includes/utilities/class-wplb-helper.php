<?php

if (!defined('ABSPATH')) exit;

class WPLB_Helper
{
    /**
     * Send a POST request and handle response
     *
     * @param string $url
     * @param array  $args
     * @param array  $save_result
     * @return array
     */
    public static function send_request(string $url, array $args, array $save_result = []): array
    {
        $decoded = null;
        $body = null;

        try {
            $response = wp_remote_post($url, $args);

            if (is_wp_error($response)) {
                throw new Exception($response->get_error_message());
            }

            $status  = wp_remote_retrieve_response_code($response);
            $body    = wp_remote_retrieve_body($response);
            $decoded = json_decode($body, true);

            if ($status >= 200 && $status < 300) {
                return [
                    'success'  => true,
                    'message'  => __('Form processed successfully', 'formlight'),
                    'status'   => $status,
                    'response' => [
                        'api_result' => is_array($decoded) ? $decoded : ['raw' => $body],
                        'save'       => $save_result['response']['save'] ?? ''
                    ],
                ];
            }

            $error_message = self::extract_error_message($decoded);
            throw new Exception($error_message);
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => __('Request failed', 'formlight'),
                'status'  => 0,
                'error'   => $e->getMessage(),
                'response' => [
                    'api_result' => is_array($decoded)
                        ? $decoded
                        : ['raw' => $body ?? __('No response', 'formlight')],
                    'save' => $save_result['response']['save'] ?? null
                ]
            ];
        }
    }

    /**
     * Extract the most relevant error message from decoded API response
     *
     * @param array|null $decoded
     * @return string
     */
    public static function extract_error_message(?array $decoded): string
    {
        if (!$decoded) {
            return __('Unknown error', 'formlight');
        }

        return $decoded['error']['message']
            ?? $decoded['detail']
            ?? $decoded['message']
            ?? $decoded['error_description']
            ?? $decoded['title']
            ?? $decoded['description']
            ?? $decoded['reason']
            ?? $decoded['error_message']
            ?? __('Unknown error', 'formlight');
    }

    /**
     * Load a JSON file from plugin assets and translate labels/descriptions
     *
     * @param string $json_file Relative path from plugin root, e.g., 'assets/json/settings-fields.json'
     * @return array Translated JSON as PHP array
     */
    public static function load_translated_json($json_file)
    {
        $json_path = WPLB_PLUGIN_DIR . 'assets/json/' . $json_file;

        if (!file_exists($json_path)) {
            self::log_error("WPLB_Helper", "WPLB JSON file not found: " . $json_path);
            return [];
        }

        $json_data = file_get_contents($json_path);
        $data = json_decode($json_data, true);

        if (!$data) {
            self::log_error("WPLB_Helper", "WPLB Invalid JSON in: " . $json_path);
            return [];
        }

        // Recursively translate label & description
        $translate_recursive = function (&$array) use (&$translate_recursive) {
            foreach ($array as $key => &$value) {
                if (is_array($value)) {
                    $translate_recursive($value);
                } elseif (in_array($key, ['label', 'description'])) {
                    $value = sanitize_text_field($value); // fallback
                }
            }
        };

        $translate_recursive($data);

        // Optional: translate types if present
        if (!empty($data['types']) && is_array($data['types'])) {
            foreach ($data['types'] as $k => $v) {
                $data['types'][$k] =  sanitize_text_field($v);
            }
        }

        return $data;
    }
    public function wp_send_mail($user_email, $subject, $message, $headers)
    {
        try {
            return wp_mail($user_email, $subject, $message, $headers);
        } catch (Exception $e) {
            self::log_error("WPLB_Helper", 'WPLB Send Email Failed: ' . $e->getMessage());
            return false;
        }
    }
    public static function log_info(string $referer, string $message): void
    {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            // Debug logging removed for production
        }
    }

    public static function log_error(string $referer, string $message): void
    {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            // Debug logging removed for production
        }
    }
}
