<?php
if (!defined('ABSPATH')) {
    exit;
}

class AIWA_Activator {
    public static function activate() {
        global $wpdb;

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $charset_collate = $wpdb->get_charset_collate();
        $workflows_table = $wpdb->prefix . 'aiwa_workflows';
        $logs_table = $wpdb->prefix . 'aiwa_logs';

        $sql_workflows = "CREATE TABLE {$workflows_table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            name varchar(190) NOT NULL,
            trigger_key varchar(100) NOT NULL,
            action_key varchar(100) NOT NULL,
            prompt text NULL,
            status varchar(20) NOT NULL DEFAULT 'active',
            settings longtext NULL,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY (id),
            KEY trigger_key (trigger_key),
            KEY status (status)
        ) {$charset_collate};";

        $sql_logs = "CREATE TABLE {$logs_table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            workflow_id bigint(20) unsigned NULL,
            event_type varchar(100) NOT NULL,
            message text NOT NULL,
            context longtext NULL,
            created_at datetime NOT NULL,
            PRIMARY KEY (id),
            KEY workflow_id (workflow_id),
            KEY event_type (event_type)
        ) {$charset_collate};";

        dbDelta($sql_workflows);
        dbDelta($sql_logs);

        add_option('aiwa_settings', array(
            'provider' => 'openai_compatible',
            'api_key' => '',
            'model' => 'gpt-4o-mini',
            'endpoint' => 'https://api.openai.com/v1/chat/completions',
            'enable_logs' => 1,
        ));

        if (!wp_next_scheduled('aiwa_daily_cleanup')) {
            wp_schedule_event(time(), 'daily', 'aiwa_daily_cleanup');
        }
    }

    public static function deactivate() {
        wp_clear_scheduled_hook('aiwa_daily_cleanup');
    }
}
