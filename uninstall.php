<?php
/**
 * Uninstall PostEx Order Tracking
 *
 * Deletes all the plugin data when the plugin is uninstalled.
 *
 * @package PostEx_Order_Tracking
 */

// If uninstall not called from WordPress, exit
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Define option name constant (matches main plugin file)
define('POSTEX_OPTION_API_TOKEN', 'postex_api_token');

/**
 * Clean up plugin data
 */
function postex_cleanup_plugin_data() {
    // Delete plugin options
    delete_option(POSTEX_OPTION_API_TOKEN);

    // Delete any transients (if we add them in the future)
    delete_transient('postex_api_cache');

    // Note: This plugin doesn't create custom tables or post types,
    // but if it did in the future, cleanup code would go here
}

// Run cleanup
postex_cleanup_plugin_data();