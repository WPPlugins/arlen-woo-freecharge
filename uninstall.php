<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @package ArlenWooFreecharge
 */

defined('WP_UNINSTALL_PLUGIN') || exit;

delete_option('woocommerce_freecharge_settings');
delete_site_option('woocommerce_freecharge_settings');
