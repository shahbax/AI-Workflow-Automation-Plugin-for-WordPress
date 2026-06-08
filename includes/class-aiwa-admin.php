<?php
if (!defined('ABSPATH')) {
    exit;
}

class AIWA_Admin {
    public static function init() {
        add_action('admin_menu', array(__CLASS__, 'register_menu'));
        add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue_assets'));
        add_filter('plugin_action_links_' . AIWA_BASENAME, array(__CLASS__, 'settings_link'));
    }

    public static function register_menu() {
        add_menu_page(
            __('AI Workflows', 'ai-workflow-automation'),
            __('AI Workflows', 'ai-workflow-automation'),
            'manage_options',
            'aiwa-dashboard',
            array(__CLASS__, 'render_app'),
            'dashicons-superhero-alt',
            56
        );
    }

    public static function enqueue_assets($hook) {
        if ($hook !== 'toplevel_page_aiwa-dashboard') {
            return;
        }

        wp_enqueue_style('aiwa-admin', AIWA_URL . 'assets/css/admin.css', array(), AIWA_VERSION);
        wp_enqueue_script(
            'aiwa-admin',
            AIWA_URL . 'assets/js/admin.js',
            array('wp-element', 'wp-api-fetch', 'wp-components', 'wp-i18n'),
            AIWA_VERSION,
            true
        );

        wp_localize_script('aiwa-admin', 'AIWA_ADMIN', array(
            'root' => esc_url_raw(rest_url('aiwa/v1')),
            'nonce' => wp_create_nonce('wp_rest'),
            'siteName' => get_bloginfo('name'),
            'author' => 'Shahbaz Elahi',
        ));
    }

    public static function render_app() {
        echo '<div class="wrap aiwa-wrap"><div id="aiwa-root"><div class="aiwa-loading">Loading AI Workflow Automation...</div></div></div>';
    }

    public static function settings_link($links) {
        $settings_link = '<a href="' . esc_url(admin_url('admin.php?page=aiwa-dashboard')) . '">' . esc_html__('Dashboard', 'ai-workflow-automation') . '</a>';
        array_unshift($links, $settings_link);
        return $links;
    }
}
