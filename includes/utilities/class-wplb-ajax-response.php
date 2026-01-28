<?php
if (!defined('ABSPATH')) exit;

class WPLB_Ajax_Response {
    public function success(array $data = []) {
        wp_send_json_success($data);
    }

    public function error(array $data = []) {
        wp_send_json_error($data);
    }

    public function verify_nonce(string $action, string $name): bool {
        return check_ajax_referer($action, $name, true);
    }
}
