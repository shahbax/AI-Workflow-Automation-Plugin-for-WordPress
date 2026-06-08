<?php
if (!defined('ABSPATH')) {
    exit;
}

class AIWA_Settings {
    const OPTION_KEY = 'aiwa_settings';

    public static function init() {
        add_action('admin_init', array(__CLASS__, 'register_settings'));
    }

    public static function register_settings() {
        register_setting('aiwa_settings_group', self::OPTION_KEY, array(
            'type' => 'array',
            'sanitize_callback' => array(__CLASS__, 'sanitize_settings'),
            'default' => self::defaults(),
        ));
    }

    public static function defaults() {
        return array(
            'provider' => 'openai_compatible',
            'api_key' => '',
            'model' => 'gpt-4o-mini',
            'endpoint' => 'https://api.openai.com/v1/chat/completions',
            'enable_logs' => 1,
        );
    }

    public static function get() {
        $settings = get_option(self::OPTION_KEY, self::defaults());
        return wp_parse_args(is_array($settings) ? $settings : array(), self::defaults());
    }

    public static function update($settings) {
        return update_option(self::OPTION_KEY, self::sanitize_settings($settings));
    }

    public static function sanitize_settings($settings) {
        $settings = is_array($settings) ? $settings : array();
        return array(
            'provider' => sanitize_key($settings['provider'] ?? 'openai_compatible'),
            'api_key' => sanitize_text_field($settings['api_key'] ?? ''),
            'model' => sanitize_text_field($settings['model'] ?? 'gpt-4o-mini'),
            'endpoint' => esc_url_raw($settings['endpoint'] ?? 'https://api.openai.com/v1/chat/completions'),
            'enable_logs' => !empty($settings['enable_logs']) ? 1 : 0,
        );
    }
}
