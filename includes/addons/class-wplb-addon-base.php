<?php
if (!defined('ABSPATH')) exit;

require_once __DIR__ . '/interface-wplb-addon.php';

/**
 * Base class for all WPLB Add-ons.
 * Provides unified hook behavior, form type handling, and logging utilities.
 */
abstract class WPLB_Addon_Base implements WPLB_Addon_Interface
{
    protected string $handled_form_type;
    protected string $slug;
    protected string $name;
    protected string $description;
    protected string $version;
    protected string $category;
    protected string $author;
    protected string $icon;
    protected array $columns = [];

    public function __construct(string $handled_form_type, array $meta = [])
    {
        $this->handled_form_type = $handled_form_type;
        $this->slug = $meta['slug'] ?? $handled_form_type;
        $this->name = $meta['name'] ?? ucfirst($meta['slug'] ?? $handled_form_type);
        $this->description = $meta['description'] ?? '';
        $this->version = $meta['version'] ?? '1.0.0';
        $this->category = $meta['category'] ?? __('General', 'formlight');
        $this->author = $meta['author'] ?? 'FormLight Team';
        $this->icon = $meta['icon'] ?? 'dashicons-admin-plugins';
        $states = get_option('wplb_addon_states', []);
        $active = $states[$this->slug] ?? true;

        if ($active) {
            $this->register_hooks();
        }

        WPLB_Addons_Manager::register_addon($this);
    }

    private function register_hooks(): void
    {
        add_filter('wplb_thirdparty_submission', [$this, 'maybe_process_submission'], 10, 4);
        add_filter('wplb_entry_display', [$this, 'filter_entry_display'], 10, 2);
        add_filter('wplb_register_entry_column', [$this, 'register_entry_columns'], 10, 2);
        add_filter('wplb_entry_actions', [$this, 'register_entry_actions'], 10, 2);
    }


    public function maybe_process_submission(array $save_result, string $form_type, int $post_id, array $data): array
    {
        if (trim(strtolower($form_type)) !== trim(strtolower($this->handled_form_type))) {
            return $save_result;
        }

        return $this->process_submission($post_id, $data, $save_result) ?? $save_result;
    }

    // ---- Filters / Actions (all follow the same pattern) ----

    public function filter_entry_display(array $args): array
    {
        if ($this->is_matching_form($args['entry']['form_type'] ?? '')) {
            return $this->process_entry_display($args);
        }
        return $args;
    }

    public function register_entry_columns(array $columns, string $form_type): array
    {
        if ($this->is_matching_form($form_type)) {
            $columns = $this->process_columns($columns);
        }
        return $columns;
    }

    public function register_entry_actions(array $actions, array $entry): array
    {
        // echo "<br>register_entry_actions: ". $entry['form_type'] ;

        if ($this->is_matching_form($entry['form_type'] ?? '')) {
            $actions = $this->process_entry_actions($actions, $entry);
        }
        return $actions;
    }

    // ---- "process_*" methods for child classes to override ----

    protected function process_entry_display(array $args): array
    {
        return $args;
    }

    protected function process_columns(array $columns): array
    {
        return $columns;
    }

    protected function process_entry_actions(array $actions, array $entry): array
    {
        return $actions;
    }

    // ---- Helper ----

    protected function is_matching_form(string $form_type): bool
    {
        return trim(strtolower($form_type)) === trim(strtolower($this->handled_form_type));
    }
    /**
     * Generate a standardized Bootstrap + Dashicons action button.
     *
     * @param string $type 'button' or 'link'
     * @param array $args {
     *   @type string $icon Dashicon class name (e.g., 'dashicons-external')
     *   @type string $title Tooltip / title text
     *   @type string $color Optional icon color (default #007cba)
     *   @type string $class Additional CSS classes
     *   @type string $url Only used when $type = 'link'
     *   @type string $data_attrs Optional HTML data attributes
     * }
     * @return string HTML markup for button
     */
    protected function render_action_icon(string $type, array $args): string
    {
        $icon   = esc_attr($args['icon'] ?? 'dashicons-admin-generic');
        $title  = esc_attr($args['title'] ?? '');
        $color  = esc_attr($args['color'] ?? '#007cba');
        $class  = esc_attr($args['class'] ?? 'btn-outline-secondary');
        $data   = $args['data_attrs'] ?? '';
        $url    = esc_url($args['url'] ?? '#');

        $icon_html = sprintf('<span class="dashicons %s" style="color:%s;"></span>', $icon, $color);

        $base_classes = 'btn btn-icon-only btn-sm ' . $class;

        if ($type === 'link') {
            return sprintf(
                '<a href="%1$s" target="_blank" class="%2$s" title="%3$s">%4$s</a>',
                $url,
                $base_classes,
                $title,
                $icon_html
            );
        }

        // Default: button
        return sprintf(
            '<button class="%1$s" title="%2$s" %3$s>%4$s</button>',
            $base_classes,
            $title,
            $data,
            $icon_html
        );
    }

    // ---- Abstract methods for child addons ----

    abstract public function process_submission(int $post_id, array $data, array $save_result): ?array;



    abstract public function get_default_fields(): array;

    // ---- Getters ----

    public function get_form_type(): string
    {
        return $this->handled_form_type;
    }
    public function get_slug(): string
    {
        return $this->slug;
    }
    public function get_name(): string
    {
        return $this->name;
    }
    public function get_description(): string
    {
        return $this->description;
    }
    public function get_version(): string
    {
        return $this->version;
    }
    public function get_category(): string
    {
        return $this->category;
    }
    public function get_author(): string
    {
        return $this->author;
    }
    public function get_icon(): string
    {
        return $this->icon;
    }

    // ---- Logging ----

    protected function log_info(string $message): void
    {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            // Debug logging removed for production
            return;
        }
    }

    protected function log_error(string $message): void
    {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            // Debug logging removed for production
            return;
        }
    }
}
