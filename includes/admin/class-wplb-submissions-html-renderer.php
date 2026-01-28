<?php
if (!defined('ABSPATH')) exit;

class WPLB_Submissions_HTML_Renderer
{
    public static function render_pagination($paged, $per_page, $total_items, $base_attrs = [])
    {
        $total_pages = max(1, ceil($total_items / $per_page));
        if ($total_pages <= 1) {
            return '';
        }

        $container_class = $base_attrs['class'] ?? 'wplb-pagination';
        $size_class      = '';

        if (!empty($base_attrs['size'])) {
            if ($base_attrs['size'] === 'sm') {
                $size_class = ' pagination-sm';
            } elseif ($base_attrs['size'] === 'lg') {
                $size_class = ' pagination-lg';
            }
        }

        $nav_class = '';
        if (strpos($container_class, 'wplb-posts-pagination') !== false) {
            $nav_class = ' justify-content-center';
        }

        ob_start();

        echo '<nav class="d-flex' . esc_attr($nav_class) . ' mt-5">';
        echo '<ul class="pagination flex-wrap' . esc_attr($size_class) . ' ' . esc_attr($container_class) . '">';

        for ($i = 1; $i <= $total_pages; $i++) {

            $active = ($i === $paged) ? ' active' : '';

            // Build attributes safely
            $attr_string = '';
            foreach ($base_attrs as $key => $val) {
                if (in_array($key, ['class', 'size', 'color'], true)) {
                    continue;
                }
                $attr_string .= ' data-' . esc_attr($key) . '="' . esc_attr($val) . '"';
            }

            // Add page number attribute
            $attr_string .= ' data-page="' . esc_attr($i) . '"';

            echo '<li class="page-item' . esc_attr($active) . '">';

            // IMPORTANT: Output attribute string safely → wp_kses_data
            echo '<a href="#" class="page-link" ' . wp_kses_data($attr_string) . '>' . esc_html($i) . '</a>';

            echo '</li>';
        }

        echo '</ul></nav>';

        return ob_get_clean();
    }


    public static function build_posts_html($posts)
    {
        global $wpdb;
        $auto_load_forms = [];
        ob_start();

        foreach ($posts as $post) {
            $forms = WPLB_Submissions_Data_Handler::get_form_ids_for_post($post->ID);
            if (empty($forms)) continue;

            foreach ($forms as $form_id => $form_type) {
                $dom_id = 'wplb-form-' . intval($post->ID) . '-' . esc_attr(urlencode($form_id));

                echo '<div class="wplb-form-block mb-3">';
                echo '<p class="mb-2">';
                echo '<a href="' . esc_url(get_permalink($post->ID)) . '" target="_blank">'
                    . esc_html($post->post_title ?: __('(No title)', 'formlight'))
                    . '</a>';
                echo ' <span class="text-muted">(' . esc_html__('ID', 'formlight') . ': ' . intval($post->ID) . ')</span> ';
                echo '<strong>' . esc_html__('Form ID', 'formlight') . ':</strong> <code>' . esc_html($form_id) . '</code>';
                if ($form_type) {
                    echo ' <strong class="text-muted">' . esc_html__('Type', 'formlight') . ':</strong><code>' . esc_html($form_type) . '</code>';
                }
                echo '</p>';

                echo '<div class="btn-group flex-wrap gap-2" role="group">';

                echo '<button class="button wplb-delete-selected" title="' . esc_attr__('Delete Selected', 'formlight') . '" data-post-id="' . intval($post->ID) . '" data-form-id="' . esc_attr($form_id) . '"><span class="dashicons dashicons-trash"></span></button>';

                echo '<button class="button wplb-delete-all" title="' . esc_attr__('Delete All', 'formlight') . '" data-post-id="' . intval($post->ID) . '" data-form-id="' . esc_attr($form_id) . '"><span class="dashicons dashicons-dismiss"></span></button>';

                echo '<button class="button wplb-export-csv" title="' . esc_attr__('Export CSV', 'formlight') . '" data-post-id="' . intval($post->ID) . '" data-form-id="' . esc_attr($form_id) . '"><span class="dashicons dashicons-download"></span></button>';

                echo '<button class="button wplb-refresh-table" title="' . esc_attr__('Refresh', 'formlight') . '" data-post-id="' . intval($post->ID) . '" data-form-id="' . esc_attr($form_id) . '"><span class="dashicons dashicons-update"></span></button>';

                echo '<input type="text" id="wplb-search-input-' . esc_attr($form_id) . '" placeholder="' . esc_attr__('Search', 'formlight') . '" />';

                echo '<button id="wplb-search-btn" class="button" title="' . esc_attr__('Search', 'formlight') . '" data-post-id="' . intval($post->ID) . '" data-form-id="' . esc_attr($form_id) . '"><span class="dashicons dashicons-search"></span></button>';

                echo   '</div>';

                echo '</div>';

                echo '<div id="' . esc_attr($dom_id) . '" class="mt-2"></div>';

                $auto_load_forms[] = [
                    'post_id' => intval($post->ID),
                    'form_id' => $form_id,
                    'form_type' => $form_type
                ];

                echo '</div>';
            }
        }

        return ['html' => ob_get_clean(), 'autoLoadForms' => $auto_load_forms];
    }

    public static function build_form_submissions_html($subs, $post_id, $form_id, $paged, $per_page, $total_form_subs)
    {
        ob_start();

        $field_keys = WPLB_Submissions_Data_Handler::normalize_field_keys($subs);
        $form_type = WPLB_Submissions_Data_Handler::get_form_type_by_form_id($post_id, $form_id);
        $field_keys = WPLB_Submissions_Filter_Handler::filter_register_entry_column($field_keys, $form_type);

        $table_id = 'wplb-table-' . intval($post_id) . '-' . esc_attr($form_id);

        echo '<div class="table-responsive">';
        echo '<table id="' . esc_attr($table_id) . '" class="table table-striped table-bordered table-hover align-middle" data-post-id="' . intval($post_id) . '" data-form-id="' . esc_attr($form_id) . '">';
        echo '<thead class="table-light"><tr>';
        echo '<th><input type="checkbox" class="wplb-select-all"></th>';
        echo '<th>' . esc_html__('User', 'formlight') . '</th>';
        echo '<th>' . esc_html__('Date', 'formlight') . '</th>';

        foreach ($field_keys as $key) {
            echo '<th class="d-none d-md-table-cell">' . esc_html($key) . '</th>';
        }

        echo '<th>' . esc_html__('Actions', 'formlight') . '</th>';
        echo '</tr></thead><tbody>';

        foreach ($subs as $sub) {
            echo '<tr>';
            echo '<td><input type="checkbox" class="wplb-row-checkbox" value="' . esc_attr($sub['db_meta_key']) . '"></td>';
            echo '<td>' . (!empty($sub['user_id'])
                ? '<a href="' . esc_url(admin_url("user-edit.php?user_id=" . intval($sub['user_id']))) . '" target="_blank">' . esc_html(get_userdata(intval($sub['user_id']))->user_login) . '</a>'
                : esc_html__('Guest', 'formlight')) . '</td>';
            echo '<td>' . esc_html($sub['submitted'] ?? '-') . '</td>';

            foreach ($field_keys as $key => $key_value) {
                $val = $sub['data'][$key_value] ?? '';
                $display_val = WPLB_Submissions_Filter_Handler::filter_entry_display($val, $sub, $key, $key_value);
                echo '<td class="d-none d-md-table-cell">' . esc_html($display_val) . '</td>';
            }
            $actions = [
                'delete' => '<form class="wplb-delete-form d-inline" method="post">'
                    . wp_nonce_field('wplb_delete_submission_nonce', '_wpnonce', true, false)
                    . '<input type="hidden" name="post_id" value="' . intval($post_id) . '">'
                    . '<input type="hidden" name="form_id" value="' . esc_attr($sub['__form_id']) . '">'
                    . '<input type="hidden" name="db_meta_key" value="' . esc_attr($sub['db_meta_key']) . '">'
                    . '<button type="submit" class="btn btn-outline-danger btn-icon-only ms-0" title="' . esc_attr__('Delete', 'formlight') . '">'
                    . '<span class="dashicons dashicons-trash"></span>'
                    . '</button>'
                    . '</form>'
            ];

            $actions = WPLB_Submissions_Filter_Handler::filter_entry_actions($actions, $sub);

            // Allowed HTML tags inside $actions array:
            $allowed = [
                'form' => [
                    'method' => true,
                    'class'  => true,
                ],
                'input' => [
                    'type'  => true,
                    'name'  => true,
                    'value' => true,
                    'class' => true,
                ],
                'a' => [
                    'href'   => true,
                    'class'  => true,
                    'title'  => true,
                    'target' => true,
                    'rel'    => true,
                    'data-*' => true,
                ],
                'button' => [
                    'class'  => true,
                    'title'  => true,
                    'type'   => true,
                    'data-*' => true,
                ],
                'span' => [
                    'class'  => true,
                ],
                'i' => [
                    'class' => true,
                ],
                'div' => [
                    'class' => true,
                ],
                'br' => [],
            ];

            echo '<td><div class="d-flex align-items-center gap-2 flex-wrap">'
                . wp_kses(implode(' ', $actions), $allowed)
                . '</div></td>';
            echo '</tr>';


            // API Result row
            if (!empty($sub['api_result'])) {
                echo '<tr id="api-result-' . esc_attr($sub['db_meta_key']) . '" class="d-none">';
                echo '<td colspan="' . intval(count($field_keys) + 4) . '">';
                echo '<div class="p-3 bg-light border rounded">';
                echo '<h6>' . esc_html__('API Result', 'formlight') . '</h6>';
                echo '<textarea readonly class="form-control" style="height:120px;">' . esc_textarea(wp_json_encode((array)$sub['api_result'], JSON_PRETTY_PRINT)) . '</textarea>';
                echo '</div>';
                echo '</td>';
                echo '</tr>';
            }

            echo '<tr class="d-md-none"><td colspan="' . intval(count($field_keys) + 4) . '">';
            echo '<div class="p-2 bg-light border rounded">';
            foreach ($field_keys as $key) {
                $val = $sub['data'][$key] ?? '';
                if (is_array($val)) $val = implode(', ', $val);
                echo '<div><strong>' . esc_html($key) . ':</strong> ' . esc_html($val) . '</div>';
            }
            echo '</div></td></tr>';
        }

        echo '</tbody></table></div>';
        echo wp_kses_post(
            self::render_pagination(
                $paged,
                intval($per_page),
                intval($total_form_subs),
                [
                    'class'   => 'wplb-form-pagination',
                    'size'    => 'sm',
                    'post-id' => intval($post_id),
                    'form-id' => esc_attr($form_id)
                ]
            )
        );


        return ob_get_clean();
    }
}
