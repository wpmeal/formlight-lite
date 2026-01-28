<?php
/*
Plugin Name: FormLight
Description: FormLight Lite is a lightweight and easy-to-use drag-and-drop form builder for WordPress. Create custom forms with seamless integrations (available in FormLight Pro).
Version: 1.0.8
Author: wphope
Author URI: https://wpmeal.com
License: GPL v2 or later
Text Domain: formlight
*/

if (!defined('ABSPATH')) exit;

// Define constants
define('WPLB_PLUGIN_FILE', __FILE__);
define('WPLB_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('WPLB_PLUGIN_URL', plugin_dir_url(__FILE__));
define('WPLB_PLUGIN_BASENAME', plugin_basename(__DIR__));
define('WPLB_UPDATE_URL', 'https://wpmeal.com/formlight/'); 



// Include Composer autoload
if (file_exists(WPLB_PLUGIN_DIR . 'vendor/autoload.php')) {
	require_once WPLB_PLUGIN_DIR . 'vendor/autoload.php';
}

// Utilities
require_once WPLB_PLUGIN_DIR . 'includes/utilities/class-wplb-ajax-response.php';
require_once WPLB_PLUGIN_DIR . 'includes/utilities/class-wplb-helper.php';


// Admin
if (is_admin()) {
	require_once WPLB_PLUGIN_DIR . 'includes/admin/class-wplb-settings.php';
	require_once WPLB_PLUGIN_DIR . 'includes/admin/class-wplb-submissions.php';
	require_once WPLB_PLUGIN_DIR . 'includes/admin/class-wplb-updater.php';
}



// Frontend
require_once WPLB_PLUGIN_DIR . 'includes/frontend/class-wplb-form-handler.php';


// Addons
require_once WPLB_PLUGIN_DIR . 'includes/addons/interface-wplb-addon.php';
require_once WPLB_PLUGIN_DIR . 'includes/addons/class-wplb-addon-base.php';
require_once WPLB_PLUGIN_DIR . 'includes/addons/class-wplb-addons-manager.php';

// Blocks
require_once WPLB_PLUGIN_DIR . 'includes/blocks/class-wplb-form-builder-block.php';

function wplb_initialize_addons(): array {
    if (!class_exists('WPLB_Addon_Base')) {
        return [];
    }

    $addon_classes = [
        // Premium addons removed for lite version
    ];

    foreach ($addon_classes as $class) {
        if (class_exists($class)) {
            new $class();
        }
    }

    if (class_exists('WPLB_Addons_Manager') && class_exists('WPLB_Form_Builder_Block')) {
        $addons = WPLB_Addons_Manager::get_active_addons();
        WPLB_Form_Builder_Block::setAddons($addons);
        return $addons; // ✅ return structured addons
    }

    return [];
}

add_action('init', fn() => wplb_initialize_addons(), 98);

// Plugin activation hook
register_activation_hook(__FILE__, function() {
    WPLB_Settings::activate();
});

