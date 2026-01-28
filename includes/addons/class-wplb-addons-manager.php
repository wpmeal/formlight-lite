<?php
if (!defined('ABSPATH')) exit;

class WPLB_Addons_Manager {
    private static array $addons = [];
    private static array $form_types = [];
    private static array $form_fields = [];
    protected static string $option_key = 'wplb_addon_states';
    protected static string $addons_store_url = WPLB_UPDATE_URL .'formlight-addons.json';
    protected static array $remote_addons = []; // <-- store fetched remote addons
    public static $ajax_response;



    public static function init() {
        if(!self::$ajax_response){
            self::$ajax_response = new WPLB_Ajax_Response();
        }

        add_action('admin_menu', [__CLASS__, 'add_submenu_page']);
        add_action('admin_post_wplb_toggle_addon', [__CLASS__, 'handle_toggle_addon']);
        add_action('admin_enqueue_scripts', [__CLASS__, 'enqueue_addons_styles']);

    }

    public static function register_addon(WPLB_Addon_Base $addon): void {
        $slug = $addon->get_slug();     
   
        if (isset(self::$addons[$slug])) {
            WPLB_Helper::log_error('FormLight: WPLB_Addons_Manager', "Duplicate addon registration: {$slug}");
            return;
        }
           // Get saved activation state
        $states = get_option(self::$option_key, []);
        $active = $states[$slug] ?? true;

        self::$addons[$slug] = [
            'slug'        => $slug,
            'form_type'   => $addon->get_form_type(),
            'fields'      => $addon->get_default_fields(),
            'active'      => $active,
            'name'        => $addon->get_name(),
            'description' => $addon->get_description(),
            'version'     => $addon->get_version(),
            'category'    => $addon->get_category(),
            'author'      => $addon->get_author(),
            'icon'        => $addon->get_icon(),
        ];

        self::$form_types[$addon->get_form_type()]  = $addon->get_form_type();
        self::$form_fields[$addon->get_form_type()] = $addon->get_default_fields();
    }

    // ────────────── Admin submenu ──────────────
    public static function add_submenu_page() {
        add_submenu_page(
            'wplb_form_submissions',
            __('FormLight Addons', 'formlight'),
            __('Addons', 'formlight'),
            'manage_options',
            'wplb_addons',
            [__CLASS__, 'render_addons_page']
        );
    }
 /**
     * Fetch remote addons from JSON store
     */
    public static function fetch_remote_addons(): array {
        if (!empty(self::$remote_addons)) {
            return self::$remote_addons; // return cached result
        }

        $response = wp_remote_get(self::$addons_store_url, ['timeout' => 10]);

        if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
            return [];
        }

        $addons = json_decode(wp_remote_retrieve_body($response), true);

        if (!is_array($addons)) {
            return [];
        }

        // Remove addons already registered
        $registered_slugs = array_keys(self::$addons);
        $addons = array_filter($addons, function($addon) use ($registered_slugs) {
            return !in_array($addon['slug'], $registered_slugs, true);
        });

        self::$remote_addons = $addons; // store for later use
        return $addons;
    }

    public static function get_remote_addons(): array {
        return self::$remote_addons ?: self::fetch_remote_addons();
    }

    private static function render_addons_table($addons, $is_installed = false) {
        if (empty($addons)) {
            if ($is_installed) {
                echo '<table class="table table-striped"><tbody><tr><td colspan="8">' . esc_html__('No addons installed yet.', 'formlight') . '</td></tr></tbody></table>';
            }
            return;
        }
        echo '<table class="table table-striped">';
        echo '<thead><tr>';
        echo '<th>' . esc_html__('Icon', 'formlight') . '</th>';
        echo '<th>' . esc_html__('Name', 'formlight') . '</th>';
        echo '<th>' . esc_html__('Description', 'formlight') . '</th>';
        echo '<th>' . esc_html__('Category', 'formlight') . '</th>';
        echo '<th>' . esc_html__('Version', 'formlight') . '</th>';
        echo '<th>' . esc_html__('Author', 'formlight') . '</th>';
        if ($is_installed) {
            echo '<th>' . esc_html__('Status', 'formlight') . '</th>';
        }
        echo '<th>' . esc_html__('Action', 'formlight') . '</th>';
        echo '</tr></thead>';
        echo '<tbody>';
        foreach ($addons as $addon) {
            echo '<tr>';
            echo '<td data-label="' . esc_html__('Icon', 'formlight') . '"><span class="dashicons ' . esc_attr($addon['icon']) . '"></span></td>';
            echo '<td data-label="' . esc_html__('Name', 'formlight') . '"><strong>' . esc_html($addon['name']) . '</strong></td>';
            echo '<td data-label="' . esc_html__('Description', 'formlight') . '">' . esc_html($addon['description']) . '</td>';
            echo '<td data-label="' . esc_html__('Category', 'formlight') . '">' . esc_html(ucfirst($addon['category'])) . '</td>';
            echo '<td data-label="' . esc_html__('Version', 'formlight') . '">' . esc_html($addon['version']) . '</td>';
            echo '<td data-label="' . esc_html__('Author', 'formlight') . '">' . esc_html($addon['author']) . '</td>';
            if ($is_installed) {
                $active = !empty($addon['active']);
                echo '<td data-label="' . esc_html__('Status', 'formlight') . '">';
                if ($active) {
                    echo '<span style="color:green;">' . esc_html__('Active', 'formlight') . '</span>';
                } else {
                    echo '<span style="color:red;">' . esc_html__('Inactive', 'formlight') . '</span>';
                }
                echo '</td>';
            }
            echo '<td data-label="' . esc_html__('Action', 'formlight') . '">';
            if ($is_installed) {
                $active = !empty($addon['active']);
                echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
                wp_nonce_field('wplb_toggle_addon_' . $addon['slug']);
                echo '<input type="hidden" name="action" value="wplb_toggle_addon">';
                echo '<input type="hidden" name="addon_slug" value="' . esc_attr($addon['slug']) . '">';
                echo '<input type="hidden" name="new_state" value="' . ($active ? '0' : '1') . '">';
                echo '<button type="submit" class="button ' . ($active ? 'button-secondary' : 'button-primary') . '">';
                echo $active ? esc_html__('Deactivate', 'formlight') : esc_html__('Activate', 'formlight');
                echo '</button>';
                echo '</form>';
            } else {
                $button_text = !empty($addon['action']) ? $addon['action'] : esc_html__('Get It', 'formlight');
                if (!empty($addon['download_url'])) {
                    echo '<a href="' . esc_url($addon['download_url']) . '" target="_blank" class="button button-primary">' . esc_html($button_text) . '</a>';
                } else {
                    echo '<span>-</span>';
                }
            }
            echo '</td>';
            echo '</tr>';
        }
        echo '</tbody></table>';
    }
    // ────────────── Render Addons page ──────────────
  public static function render_addons_page() {
   if (!current_user_can('manage_options')) return;

   $addons        = self::get_all_addons();
   $remote_addons = self::get_remote_addons();

   echo '<div id="wplb-addons-list-container" class="container-fluid">';
   echo '<h1>' . esc_html__('FormLight Addons', 'formlight') . '</h1>';
   echo '<a href="' . esc_url(admin_url('admin.php?page=wplb_settings')) . '" class="button button-primary">';
   echo esc_html__('Go to Settings', 'formlight');
   echo '</a>';
   echo '<p>' . esc_html__('Manage installed FormLight addons and integrations.', 'formlight') . '</p>';

   echo '<!-- ───────── Installed Addons ───────── -->';
   echo '<h2>' . esc_html__('Installed Addons', 'formlight') . '</h2>';
   echo '<div class="table-responsive">';
   self::render_addons_table($addons, true);
   echo '</div>';

   echo '<!-- ───────── Remote / Available Addons ───────── -->';
   if (!empty($remote_addons)) {
       echo '<h2>' . esc_html__('Available Addons', 'formlight') . '</h2>';
       echo '<div class="table-responsive">';
       self::render_addons_table($remote_addons, false);
       echo '</div>';
   }
   echo '</div>';
}


    // ────────────── Handle activation toggle ──────────────
public static function handle_toggle_addon(): void {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Unauthorized.', 'formlight'));
    }

    // Verify nonce for security
    $slug = sanitize_text_field(wp_unslash($_POST['addon_slug'] ?? ''));
    self::check_admin_referer('wplb_toggle_addon_' . $slug);

    // Sanitize input
    $new_state = sanitize_text_field(wp_unslash($_POST['new_state'] ?? ''));

    if (empty($slug)) {
        wp_die(esc_html__('Invalid addon slug.', 'formlight'));
    }

    WPLB_Helper::log_info('FormLight: WPLB_Addons_Manager', "Toggling addon '{$slug}' to state '{$new_state}'.");

    // Retrieve saved states or default to empty array
    $states = get_option(self::$option_key, []);

    // Ensure a default state exists for the addon
    if (!array_key_exists($slug, $states)) {
        $states[$slug] = true; // default active
    }

    // Update state based on submitted value
    $states[$slug] = $new_state === '1';

    // Persist updated states
    update_option(self::$option_key, $states);

    // Redirect back to the Addons admin page
    wp_safe_redirect(admin_url('admin.php?page=wplb_addons'));
    exit;
}


    // ────────────── Getters ──────────────
    public static function get_form_types(): array {
        return self::$form_types;
    }

    public static function get_form_fields(string $form_type): array {
        return self::$form_fields[$form_type] ?? [];
    }

    public static function get_all_addons(): array {
        return self::$addons;
    }
    public static function get_active_addons(): array {
        return array_filter(self::$addons, function($addon) {
            return !empty($addon['active']);
        });
    }

    public static function get_addon(string $slug): ?array {
        return self::$addons[$slug] ?? null;
    }
    public static function check_admin_referer($action){
           return  check_admin_referer($action);
    }

    public static function enqueue_addons_styles($hook) {
        if ($hook === 'formlight_page_wplb_addons') {
            wp_enqueue_style('wplb-bootstrap-css');
            wp_enqueue_style('wplb-addons', WPLB_PLUGIN_URL . 'assets/css/wplb-addons.css', ['wplb-bootstrap-css'], '1.0');
        }
    }
}

WPLB_Addons_Manager::init();