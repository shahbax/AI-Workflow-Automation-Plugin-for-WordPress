<?php
if (!defined('ABSPATH')) {
    exit;
}

class AIWA_Logger {
    public static function add($event_type, $message, $context = array(), $workflow_id = null) {
        $settings = AIWA_Settings::get();
        if (empty($settings['enable_logs'])) {
            return false;
        }

        global $wpdb;
        $table = $wpdb->prefix . 'aiwa_logs';

        return $wpdb->insert(
            $table,
            array(
                'workflow_id' => $workflow_id ? absint($workflow_id) : null,
                'event_type' => sanitize_key($event_type),
                'message' => sanitize_textarea_field($message),
                'context' => wp_json_encode($context),
                'created_at' => current_time('mysql'),
            ),
            array('%d', '%s', '%s', '%s', '%s')
        );
    }

    public static function latest($limit = 20) {
        global $wpdb;
        $table = $wpdb->prefix . 'aiwa_logs';
        $limit = max(1, min(100, absint($limit)));

        $rows = $wpdb->get_results(
            $wpdb->prepare("SELECT * FROM {$table} ORDER BY id DESC LIMIT %d", $limit),
            ARRAY_A
        );

        return array_map(array(__CLASS__, 'format_log'), $rows ?: array());
    }

    public static function clear_old_logs() {
        global $wpdb;
        $table = $wpdb->prefix . 'aiwa_logs';
        $wpdb->query($wpdb->prepare("DELETE FROM {$table} WHERE created_at < %s", gmdate('Y-m-d H:i:s', strtotime('-30 days'))));
    }

    private static function format_log($log) {
        $log['id'] = absint($log['id']);
        $log['workflow_id'] = $log['workflow_id'] ? absint($log['workflow_id']) : null;
        $decoded = json_decode($log['context'], true);
        $log['context'] = is_array($decoded) ? $decoded : array();
        return $log;
    }
}

add_action('aiwa_daily_cleanup', array('AIWA_Logger', 'clear_old_logs'));
