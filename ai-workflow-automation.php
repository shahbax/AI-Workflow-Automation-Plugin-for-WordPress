<?php
/**
 * Plugin Name: AI Workflow Automation for WordPress
 * Plugin URI:  https://github.com/shahbaze94/ai-workflow-automation-for-wordpress
 * Description: React-based WordPress plugin for AI-powered workflow automation, content assistance, smart logs, and webhook-ready business workflows.
 * Version:     1.0.0
 * Author:      Shahbaz Elahi
 * Author URI:  https://github.com/shahbaze94
 * Text Domain: ai-workflow-automation
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if (!defined('ABSPATH')) {
    exit;
}

define('AIWA_VERSION', '1.0.0');
define('AIWA_FILE', __FILE__);
define('AIWA_PATH', plugin_dir_path(__FILE__));
define('AIWA_URL', plugin_dir_url(__FILE__));
define('AIWA_BASENAME', plugin_basename(__FILE__));

require_once AIWA_PATH . 'includes/class-aiwa-activator.php';
require_once AIWA_PATH . 'includes/class-aiwa-settings.php';
require_once AIWA_PATH . 'includes/class-aiwa-logger.php';
require_once AIWA_PATH . 'includes/class-aiwa-ai-service.php';
require_once AIWA_PATH . 'includes/class-aiwa-workflows.php';
require_once AIWA_PATH . 'includes/class-aiwa-rest-api.php';
require_once AIWA_PATH . 'includes/class-aiwa-admin.php';

register_activation_hook(__FILE__, array('AIWA_Activator', 'activate'));
register_deactivation_hook(__FILE__, array('AIWA_Activator', 'deactivate'));

function aiwa_bootstrap_plugin() {
    AIWA_Settings::init();
    AIWA_Workflows::init();
    AIWA_REST_API::init();
    AIWA_Admin::init();
}
add_action('plugins_loaded', 'aiwa_bootstrap_plugin');
