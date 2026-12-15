<?php
/**
 * Plugin Name: Thalidzhokov Content Deletion Policies
 * Plugin URI: https://github.com/thalidzhokov/wp-content-deletion-policies
 * Description: Per post type deletion policies: logging, trash blocking, and permanent delete protection.
 * Version: 1.0.5
 * Author: Albert Thalidzhokov
 * Author URI: https://thalidzhokov.ru
 * Text Domain: thalidzhokov-content-deletion-policies
 * Requires at least: 6.0
 * Requires PHP: 8.0
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

defined('ABSPATH') || exit;

define('TCDP_VERSION', '1.0.5');
define('TCDP_FILE', __FILE__);
define('TCDP_DIR', plugin_dir_path(__FILE__));
define('TCDP_URL', plugin_dir_url(__FILE__));

require_once TCDP_DIR . 'includes/class-settings.php';
require_once TCDP_DIR . 'includes/class-logger.php';
require_once TCDP_DIR . 'includes/class-policy.php';
require_once TCDP_DIR . 'includes/class-guard.php';
require_once TCDP_DIR . 'includes/class-admin.php';
require_once TCDP_DIR . 'includes/class-plugin.php';

register_activation_hook(__FILE__, ['Delete_Guard\\Plugin', 'activate']);

add_action('plugins_loaded', static function (): void {
	Delete_Guard\Plugin::instance()->init();
});
