<?php
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Keep user data by default for portfolio/demo safety.
// To delete all plugin data on uninstall, set this constant to true before uninstalling.
if (defined('AIWA_DELETE_DATA') && AIWA_DELETE_DATA) {
    global $wpdb;
    delete_option('aiwa_settings');
    $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}aiwa_workflows");
    $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}aiwa_logs");
}
