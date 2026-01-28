<?php
if (!defined('ABSPATH')) exit;

class WPLB_Settings
{
	public static $fields;

	public static function init() {
		add_action('admin_menu', [__CLASS__, 'add_settings_page']);
		add_action('admin_init', [__CLASS__, 'register_settings']);
	}

	public static function activate() {
		$fields = WPLB_Helper::load_translated_json('settings-fields.json');
		if ($fields) {
			foreach ($fields as $field) {
				$name = $field['name'] ?? '';
				if ($name && isset($field['default']) && !get_option($name)) {
					update_option($name, $field['default']);
				}
			}
		}
	}

	public static function add_settings_page() {
		add_options_page(
			__('FormLight Settings', 'formlight'),
			__('FormLight', 'formlight'),
			'manage_options',
			'wplb_settings',
			[__CLASS__, 'render_settings_page']
		);
	}

	public static function render_settings_page() {
		?>
		<div id="wplb-settings-container" class="wrap">
			<h1><?php echo esc_html__('FormLight Settings', 'formlight'); ?></h1>
			<form method="post" action="options.php">
				<?php
				settings_fields('wplb_settings_group');
				do_settings_sections('wplb_settings');
				submit_button();
				?>
			</form>
		</div>
		<?php
	}

	public static function register_settings() {

	  $fields = self::$fields ?? WPLB_Helper::load_translated_json('settings-fields.json');
	     self::$fields = $fields; // cache it
	     if (!$fields) return;

		// Group fields by category
		$categories = [];
		foreach ($fields as $field) {
			$category = $field['category'] ?? 'general';
			if (!isset($categories[$category])) {
				$categories[$category] = [];
			}
			$categories[$category][] = $field;
		}

		// Define category labels
		$category_labels = [
			'general' => __('General Settings', 'formlight'),
			'email' => __('Email Notifications', 'formlight'),
			'google_sheets' => __('Google Sheets Integration', 'formlight'),
			'mailchimp' => __('Mailchimp Integration', 'formlight'),
			'zapier' => __('Zapier Integration', 'formlight'),
			'stripe' => __('Stripe Payment Gateway', 'formlight'),
			'paypal' => __('PayPal Payment Gateway', 'formlight'),
			'files' => __('File Upload Settings', 'formlight'),
			'plugin' => __('Plugin Management', 'formlight'),
		];

		$premium_categories = ['email']; // Only disable email in lite version, keep addon settings for upgrade prompts

		foreach ($categories as $category => $category_fields) {
			if (in_array($category, $premium_categories)) {
				continue; // Skip email category in lite version
			}

			$section_id = 'wplb_' . $category . '_section';
			$section_title = $category_labels[$category] ?? ucfirst($category) . ' Settings';

			add_settings_section(
				$section_id,
				$section_title,
				function() use ($category) {
					$descriptions = [
						'general' => esc_html__('Configure general plugin settings.', 'formlight'),
						'files' => esc_html__('Configure file upload settings.', 'formlight'),
						'plugin' => esc_html__('Configure plugin management settings.', 'formlight'),
					];
					echo '<p>' . esc_html($descriptions[$category] ?? esc_html__('Configure settings.', 'formlight')) . '</p>';
				},
				'wplb_settings'
			);

			foreach ($category_fields as $field) {
				$name        = $field['name'] ?? '';
				$label       = $field['label'] ?? $name;
				$type        = $field['type'] ?? 'text';
				$description = $field['description'] ?? '';

				if ($name === '') continue;

				register_setting('wplb_settings_group', $name, ['sanitize_callback' => 'sanitize_text_field']);

				add_settings_field(
					$name,
					esc_html($label),
					function() use ($name, $type, $description, $field) {
						$value = get_option($name, $field['default'] ?? '');

						if ($type === 'textarea') {
							echo "<textarea name='" . esc_attr($name) . "' rows='10' cols='70' class='large-text code'>" . esc_textarea($value) . "</textarea>";
						} elseif ($type === 'checkbox') {
							echo "<label><input type='checkbox' name='" . esc_attr($name) . "' value='1' " . checked(1, $value, false) . "> " . esc_html($description) . "</label>";
						} else {
							echo "<input type='" . esc_attr($type) . "' name='" . esc_attr($name) . "' value='" . esc_attr($value) . "' class='regular-text'>";
							if ($description !== '') {
								echo "<p class='description'>" . esc_html($description) . "</p>";
							}
						}
					},
					'wplb_settings',
					$section_id
				);
			}
		}
	}
}

WPLB_Settings::init();
