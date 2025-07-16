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

// Delete options
delete_option('postex_api_token');

// You can add more cleanup here if needed in future versions
// For example, if you store any transients or custom post types