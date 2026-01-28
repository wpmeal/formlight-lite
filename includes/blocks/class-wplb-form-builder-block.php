<?php
if (!defined('ABSPATH')) exit;

/**
 * Class WPLB_Form_Builder_Block
 * Handles registration of the FormLight Builder block,
 * including editor scripts and rendering on the frontend.
 */
class WPLB_Form_Builder_Block
{
	// Addons manager
	private static array $addons = [];

	/**
	 * Initialize the block by hooking into WordPress.
	 */
	public static function init()
	{
		add_action('init', [__CLASS__, 'register_block'], 99);
	}

	/**
	 * Register the form builder block and its scripts.
	 */
	public static function register_block()
	{
		// Register styles
		foreach (self::get_styles() as $handle => $args) {
			wp_register_style($handle, $args['src'], $args['deps'], $args['ver']);
		}

		// Register scripts
		foreach (self::get_scripts() as $handle => $args) {
			wp_register_script($handle, $args['src'], $args['deps'], $args['ver'], true);
		}

		// Localizations
		self::localize_scripts();


		// Register the block type
		register_block_type('wplb/form-builder', [
			'editor_script'   => 'wplb-form-builder-block',
			'editor_style'    => 'wplb-form-builder-editor-style',
			'render_callback' => [__CLASS__, 'render_block'],
			'supports'        => [
				//'align'  => true,
				'anchor' => true,
				'className' => true,
				'color' => [
					'background' => true,
					'text' => true,
					'gradients' => true,
				],
				'style' => true,
				'lock' => true,
			],
			'attributes'      => [
				'formData'        => ['type' => 'string', 'default' => '[]'],
				'formType'        => ['type' => 'string', 'default' => 'custom'],
				'formId'          => ['type' => 'string', 'default' => ''],
				'className'       => ['type' => 'string', 'default' => ''],
				'anchor'          => ['type' => 'string', 'default' => ''],
				'align'           => ['type' => 'string', 'default' => ''],
				'backgroundColor' => ['type' => 'string'],
				'textColor'       => ['type' => 'string'],
				'gradient'        => ['type' => 'string'],
				'style'           => ['type' => 'object'],
				'lock'            => ['type' => 'object'],
			],
		]);
	}


	/**
	 * Render the block output on the frontend.
	 *
	 * @param array $attributes Block attributes
	 * @return string HTML markup for the block
	 */
	public static function render_block($attributes)
	{
		$form_type        = $attributes['formType'] ?? 'custom';
		$form_data        = $attributes['formData'] ?? '[]';
		$form_id          = $attributes['formId'] ?? '';
		$class_name       = $attributes['className'] ?? '';
		$anchor           = $attributes['anchor'] ?? '';
		$align            = $attributes['align'] ?? '';
		$background_color = $attributes['backgroundColor'] ?? '';
		$text_color       = $attributes['textColor'] ?? '';
		$gradient         = $attributes['gradient'] ?? '';
		$style            = $attributes['style'] ?? [];
		$post_id          = get_the_ID() ?: 0;

		// Build ID
		$id = $anchor ?: $form_id;

		// Build classes
		$classes = 'wp-block-wplb-form-builder';
		if ($class_name) {
			$classes .= ' ' . $class_name;
		}
		if ($align) {
			$classes .= ' align' . $align;
		}

		// Build inline styles
		$styles = [];
		if ($background_color) {
			$value = preg_match('/^#|rgb|var\(/', $background_color) ? $background_color : 'var(--' . $background_color . ')';
			$styles[] = 'background-color: ' . esc_attr($value);
		}
		if ($text_color) {
			$value = preg_match('/^#|rgb|var\(/', $text_color) ? $text_color : 'var(--' . $text_color . ')';
			$styles[] = 'color: ' . esc_attr($value);
		}
		if ($gradient) {
			$value = preg_match('/^#|rgb|var\(|linear-gradient|radial-gradient/', $gradient) ? $gradient : 'var(--' . $gradient . ')';
			$styles[] = 'background: ' . esc_attr($value);
		}
		if (is_array($style)) {
			foreach ($style as $prop => $val) {
				if (is_scalar($val)) {
					$styles[] = esc_attr($prop) . ': ' . esc_attr($val);
				}
			}
		}
		$style_str = implode('; ', $styles);

		// Enqueue frontend scripts & styles
		self::enqueue_frontend_assets();

		return sprintf(
			'<div id="%1$s" class="%2$s" style="%3$s" data-form-type="%4$s" data-form-data="%5$s" data-post-id="%6$d" data-form-id="%7$s"></div>',
			esc_attr($id),
			esc_attr($classes),
			$style_str,
			esc_attr($form_type),
			esc_attr($form_data),
			intval($post_id),
			esc_attr($form_id)
		);
	}
	private static function enqueue_frontend_assets(): void
	{
		// Styles
		wp_enqueue_style('wplb-bootstrap-css');
		wp_enqueue_style('wplb-jquery-ui-css');
		wp_enqueue_style('wplb-quill-css');
		wp_enqueue_style('wplb-form-builder-css');

		// Scripts
		wp_enqueue_script('wplb-tinymce');
		wp_enqueue_script('wplb-quill-js');
		wp_enqueue_script('wplb-form-render-js');
		wp_enqueue_script('wplb-utils-js');
		wp_enqueue_script('wplb-form-handler-js');

		// Localizations
		self::localize_scripts();
	}

	private static function get_styles(): array
	{
		return [
			'wplb-bootstrap-css' => [
				'src' => WPLB_PLUGIN_URL . 'assets/css/bootstrap.min.css',
				'deps' => [],
				'ver' => '5.3.3',
			],
			'wplb-jquery-ui-css' => [
				'src' =>  WPLB_PLUGIN_URL . 'assets/css/jquery-ui.min.css',
				'deps' => [],
				'ver' => '1.13.2',
			],
			'wplb-quill-css' => [
				'src' => WPLB_PLUGIN_URL . 'assets/css/form-builder/vendor/quill/quill.snow.css',
				'deps' => [],
				'ver' => '1.3.7',
			],
			'wplb-form-builder-css' => [
				'src' => WPLB_PLUGIN_URL . 'assets/css/form-builder/form-builder.min.css',
				'deps' => ['wplb-quill-css'],
				'ver' => filemtime(WPLB_PLUGIN_DIR . 'assets/css/form-builder/form-builder.min.css'),
			],
			'wplb-form-builder-editor-style' => [
				'src' => WPLB_PLUGIN_URL . 'assets/css/wplb-editor.css',
				'deps' => ['wplb-form-builder-css', 'wplb-bootstrap-css', 'wplb-jquery-ui-css'],
				'ver' => filemtime(WPLB_PLUGIN_DIR . 'assets/css/wplb-editor.css'),
			],
		];
	}

	private static function get_scripts(): array
	{
		return [
			'wplb-tinymce' => [
				'src' => WPLB_PLUGIN_URL . 'assets/js/form-builder/vendor/tinymce/tinymce.min.js',
				'deps' => [],
				'ver' => '7.5.1',
			],
			'wplb-quill-js' => [
				'src' => WPLB_PLUGIN_URL . 'assets/js/form-builder/vendor/quill/quill.min.js',
				'deps' => [],
				'ver' => '1.3.7',
			],
			'wplb-form-render-js' => [
				'src' => WPLB_PLUGIN_URL . 'assets/js/form-builder/form-render.min.js',
				'deps' => ['jquery', 'wplb-tinymce', 'wplb-quill-js'],
				'ver' => filemtime(WPLB_PLUGIN_DIR . 'assets/js/form-builder/form-render.min.js'),
			],
			'wplb-form-builder-js' => [
				'src' => WPLB_PLUGIN_URL . 'assets/js/form-builder/form-builder.min.js',
				'deps' => ['jquery', 'wplb-tinymce', 'wplb-quill-js'],
				'ver' => filemtime(WPLB_PLUGIN_DIR . 'assets/js/form-builder/form-builder.min.js'),
			],
			'wplb-form-builder-manager' => [
				'src' => WPLB_PLUGIN_URL . 'src/wplb-form-builder-manager.js',
				'deps' => ['wp-i18n', 'jquery', 'wplb-form-render-js', 'wplb-form-builder-js'],
				'ver' => filemtime(WPLB_PLUGIN_DIR . 'src/wplb-form-builder-manager.js'),
			],
			'wplb-utils-js' => [
				'src' => WPLB_PLUGIN_URL . 'src/wplb-utils.js',
				'deps' => ['wp-i18n', 'jquery', 'wplb-form-render-js'],
				'ver' => filemtime(WPLB_PLUGIN_DIR . 'src/wplb-utils.js'),
			],
			'wplb-form-handler-js' => [
				'src' => WPLB_PLUGIN_URL . 'src/wplb-form-handler.js',
				'deps' => ['wplb-utils-js'],
				'ver' => filemtime(WPLB_PLUGIN_DIR . 'src/wplb-form-handler.js'),
			],
			'wplb-form-builder-block' => [
				'src' => WPLB_PLUGIN_URL . 'src/wplb-form-builder-block.js',
				'deps' => ['wp-blocks', 'react', 'wp-i18n', 'wp-block-editor', 'wp-element', 'wp-editor', 'wp-components', 'wplb-form-builder-manager'],
				'ver' => filemtime(WPLB_PLUGIN_DIR . 'src/wplb-form-builder-block.js'),
			],
		];
	}
	private static function localize_scripts(): void
	{

		// Utils
		wp_localize_script('wplb-utils-js', 'wplb_ajax', [
			'plugin_url'      => WPLB_PLUGIN_URL,
			'admin_url'       => admin_url(),
			'current_user_id' => get_current_user_id(),
			'ajax_url'        => admin_url('admin-ajax.php'),
			'nonce'           => wp_create_nonce('wplb_nonce'),
			'strings' => [
				'locale'                => get_locale(),
				'submitting'            => __('Submitting...', 'formlight'),
				'fileUploadFailed'      => __('File upload failed: ', 'formlight'),
				'unknownError'          => __('Unknown error', 'formlight'),
				'somethingWentWrong'    => __('Something went wrong. Please try again.', 'formlight'),
				'successMessageDefault' => __('Form submitted successfully!', 'formlight'),
				'stripeNotReady'        => __('Stripe not ready for this form', 'formlight'),
				'paymentFailed'         => __('Payment failed: ', 'formlight'),
				'paymentSuccess'        => __('Payment successful!', 'formlight'),
				'paypalApproveMissing'  => __('PayPal approval link not found.', 'formlight'),
				'paypalLinksMissing'    => __('No PayPal links returned.', 'formlight'),
			],
		]);

		// Form Handler
		wp_localize_script('wplb-form-handler-js', 'wplb_ajax', [
			'plugin_url'      => WPLB_PLUGIN_URL,
			'admin_url'       => admin_url(),
			'current_user_id' => get_current_user_id(),
			'ajax_url'        => admin_url('admin-ajax.php'),
			'nonce'           => wp_create_nonce('wplb_nonce'),
			'strings' => [
				'locale'                => get_locale(),
				'submitting'            => __('Submitting...', 'formlight'),
				'fileUploadFailed'      => __('File upload failed: ', 'formlight'),
				'unknownError'          => __('Unknown error', 'formlight'),
				'somethingWentWrong'    => __('Something went wrong. Please try again.', 'formlight'),
				'successMessageDefault' => __('Form submitted successfully!', 'formlight'),
				'redirecting'          => __('Redirecting...', 'formlight'),
				'stripeNotReady'        => __('Stripe not ready for this form', 'formlight'),
				'paymentFailed'         => __('Payment failed: ', 'formlight'),
				'paymentSuccess'        => __('Payment successful!', 'formlight'),
				'paypalApproveMissing'  => __('PayPal approval link not found.', 'formlight'),
				'paypalLinksMissing'    => __('No PayPal links returned.', 'formlight'),
			],
		]);

		// Manager
		wp_localize_script('wplb-form-builder-manager', 'WPLBManagerStrings', [
			'locale' => get_locale(),
			'previewPlaceholder' => __('Select a Form Type to see live preview', 'formlight'),
			'emptyPlaceholder'   => __('Drag a field from the right to this area', 'formlight'),
			'translations' => [
				'definitions' => WPLb_Helper::load_translated_json('wplb-form-fields.json'),
				'addons'      => self::$addons,
			],
		]);

		// Block AJAX + translations
		wp_localize_script('wplb-form-builder-block', 'wplb_ajax', [
			'rest_url'   => esc_url(rest_url()),
			'plugin_url' => WPLB_PLUGIN_URL,
			'ajax_url'   => admin_url('admin-ajax.php'),
			'nonce'      => wp_create_nonce('wplb_nonce'),
			'locale'     => get_locale(),
			'strings'    => [
				'preview_placeholder' => __("Select a Form Type or Template to see live preview", 'formlight'),
				'form_type'           => __("Form Type", 'formlight'),
				'select_template'     => __("Select from Template", 'formlight'),
				'none'                => __("— None —", 'formlight'),
				'form_preview'        => __("Form Preview", 'formlight'),
				'site_editor_notice'  => __("Not editable here. Edit this block in a post or page editor.", 'formlight'),
				'widgets_editor_notice' => __("This block is not available in the widgets editor.", 'formlight'),
				'mobile_preview_notice' => __("Tablet/Mobile Preview Mode - Desktop required to edit forms", 'formlight'),
				'description' => __("Lightweight drag-and-drop form builder. Create custom forms with seamless integrations (available in FormLight Pro).", 'formlight'),
			],
		]);
	}



	/**
	 * Setter addons manager data.
	 */
	public static function setAddons(array $addons): void
	{
		self::$addons = $addons;
	}
	/**
	 * Getter addons manager data.
	 */
	public static function getAddons(): array
	{
		return self::$addons;
	}
}

// Initialize the block
WPLB_Form_Builder_Block::init();

