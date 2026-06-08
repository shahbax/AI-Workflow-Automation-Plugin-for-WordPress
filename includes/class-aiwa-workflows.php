<?php
if (!defined('ABSPATH')) {
    exit;
}

class AIWA_Workflows {
    public static function init() {
        add_action('publish_post', array(__CLASS__, 'on_post_published'), 10, 2);
        add_action('user_register', array(__CLASS__, 'on_user_registered'), 10, 1);
        add_action('woocommerce_new_order', array(__CLASS__, 'on_woocommerce_order'), 10, 1);
    }

    public static function triggers() {
        return array(
            'manual' => __('Manual Run', 'ai-workflow-automation'),
            'post_published' => __('New Post Published', 'ai-workflow-automation'),
            'user_registered' => __('New User Registered', 'ai-workflow-automation'),
            'woocommerce_order' => __('WooCommerce Order Created', 'ai-workflow-automation'),
        );
    }

    public static function actions() {
        return array(
            'ai_generate_log' => __('Generate AI Output + Save Log', 'ai-workflow-automation'),
            'ai_post_meta' => __('Generate AI Output + Save to Post Meta', 'ai-workflow-automation'),
            'admin_email' => __('Send Admin Email Notification', 'ai-workflow-automation'),
            'webhook' => __('Send Webhook', 'ai-workflow-automation'),
        );
    }

    public static function create($data) {
        global $wpdb;
        $table = $wpdb->prefix . 'aiwa_workflows';
        $now = current_time('mysql');

        $inserted = $wpdb->insert(
            $table,
            array(
                'name' => sanitize_text_field($data['name'] ?? 'Untitled Workflow'),
                'trigger_key' => sanitize_key($data['trigger_key'] ?? 'manual'),
                'action_key' => sanitize_key($data['action_key'] ?? 'ai_generate_log'),
                'prompt' => sanitize_textarea_field($data['prompt'] ?? ''),
                'status' => sanitize_key($data['status'] ?? 'active'),
                'settings' => wp_json_encode(self::sanitize_workflow_settings($data['settings'] ?? array())),
                'created_at' => $now,
                'updated_at' => $now,
            ),
            array('%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s')
        );

        if (!$inserted) {
            return new WP_Error('aiwa_create_failed', __('Unable to create workflow.', 'ai-workflow-automation'));
        }

        return self::get(absint($wpdb->insert_id));
    }

    public static function update($id, $data) {
        global $wpdb;
        $table = $wpdb->prefix . 'aiwa_workflows';
        $id = absint($id);

        $updated = $wpdb->update(
            $table,
            array(
                'name' => sanitize_text_field($data['name'] ?? 'Untitled Workflow'),
                'trigger_key' => sanitize_key($data['trigger_key'] ?? 'manual'),
                'action_key' => sanitize_key($data['action_key'] ?? 'ai_generate_log'),
                'prompt' => sanitize_textarea_field($data['prompt'] ?? ''),
                'status' => sanitize_key($data['status'] ?? 'active'),
                'settings' => wp_json_encode(self::sanitize_workflow_settings($data['settings'] ?? array())),
                'updated_at' => current_time('mysql'),
            ),
            array('id' => $id),
            array('%s', '%s', '%s', '%s', '%s', '%s', '%s'),
            array('%d')
        );

        if ($updated === false) {
            return new WP_Error('aiwa_update_failed', __('Unable to update workflow.', 'ai-workflow-automation'));
        }

        return self::get($id);
    }

    public static function delete($id) {
        global $wpdb;
        $table = $wpdb->prefix . 'aiwa_workflows';
        return (bool) $wpdb->delete($table, array('id' => absint($id)), array('%d'));
    }

    public static function all($limit = 50) {
        global $wpdb;
        $table = $wpdb->prefix . 'aiwa_workflows';
        $limit = max(1, min(100, absint($limit)));
        $rows = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$table} ORDER BY id DESC LIMIT %d", $limit), ARRAY_A);
        return array_map(array(__CLASS__, 'format_workflow'), $rows ?: array());
    }

    public static function get($id) {
        global $wpdb;
        $table = $wpdb->prefix . 'aiwa_workflows';
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", absint($id)), ARRAY_A);
        return $row ? self::format_workflow($row) : null;
    }

    public static function get_by_trigger($trigger_key) {
        global $wpdb;
        $table = $wpdb->prefix . 'aiwa_workflows';
        $rows = $wpdb->get_results(
            $wpdb->prepare("SELECT * FROM {$table} WHERE trigger_key = %s AND status = 'active' ORDER BY id DESC", sanitize_key($trigger_key)),
            ARRAY_A
        );
        return array_map(array(__CLASS__, 'format_workflow'), $rows ?: array());
    }

    public static function run($workflow_id, $context = array()) {
        $workflow = self::get($workflow_id);
        if (!$workflow) {
            return new WP_Error('aiwa_not_found', __('Workflow not found.', 'ai-workflow-automation'));
        }

        return self::execute($workflow, $context);
    }

    private static function execute($workflow, $context = array()) {
        $prompt = !empty($workflow['prompt']) ? $workflow['prompt'] : 'Analyze this workflow event and provide a concise business summary.';
        $ai_output = null;

        if (in_array($workflow['action_key'], array('ai_generate_log', 'ai_post_meta'), true)) {
            $ai_output = AIWA_AI_Service::generate($prompt, $context);
            if (is_wp_error($ai_output)) {
                AIWA_Logger::add('ai_error', $ai_output->get_error_message(), array('workflow' => $workflow, 'context' => $context), $workflow['id']);
                return $ai_output;
            }
        }

        switch ($workflow['action_key']) {
            case 'ai_post_meta':
                if (!empty($context['post_id'])) {
                    update_post_meta(absint($context['post_id']), '_aiwa_ai_output', $ai_output);
                }
                AIWA_Logger::add('workflow_ran', 'AI output saved to post meta.', array('output' => $ai_output, 'context' => $context), $workflow['id']);
                break;

            case 'admin_email':
                $admin_email = get_option('admin_email');
                wp_mail($admin_email, 'AI Workflow Notification: ' . $workflow['name'], "A workflow was triggered.\n\nContext:\n" . print_r($context, true));
                AIWA_Logger::add('workflow_ran', 'Admin email notification sent.', array('context' => $context), $workflow['id']);
                break;

            case 'webhook':
                $url = esc_url_raw($workflow['settings']['webhook_url'] ?? '');
                if ($url) {
                    $response = wp_remote_post($url, array(
                        'timeout' => 15,
                        'headers' => array('Content-Type' => 'application/json'),
                        'body' => wp_json_encode(array('workflow' => $workflow, 'context' => $context, 'ai_output' => $ai_output)),
                    ));
                    AIWA_Logger::add('workflow_ran', is_wp_error($response) ? $response->get_error_message() : 'Webhook sent.', array('context' => $context), $workflow['id']);
                }
                break;

            case 'ai_generate_log':
            default:
                AIWA_Logger::add('workflow_ran', 'AI output generated.', array('output' => $ai_output, 'context' => $context), $workflow['id']);
                break;
        }

        return array('success' => true, 'output' => $ai_output);
    }

    public static function run_trigger($trigger_key, $context = array()) {
        $workflows = self::get_by_trigger($trigger_key);
        $results = array();
        foreach ($workflows as $workflow) {
            $results[] = self::execute($workflow, $context);
        }
        return $results;
    }

    public static function on_post_published($post_id, $post) {
        if (wp_is_post_revision($post_id) || $post->post_status !== 'publish') {
            return;
        }
        self::run_trigger('post_published', array(
            'post_id' => absint($post_id),
            'title' => get_the_title($post_id),
            'url' => get_permalink($post_id),
            'excerpt' => wp_strip_all_tags(get_the_excerpt($post_id)),
        ));
    }

    public static function on_user_registered($user_id) {
        $user = get_userdata($user_id);
        self::run_trigger('user_registered', array(
            'user_id' => absint($user_id),
            'email' => $user ? $user->user_email : '',
            'display_name' => $user ? $user->display_name : '',
        ));
    }

    public static function on_woocommerce_order($order_id) {
        if (!function_exists('wc_get_order')) {
            return;
        }
        $order = wc_get_order($order_id);
        if (!$order) {
            return;
        }
        self::run_trigger('woocommerce_order', array(
            'order_id' => absint($order_id),
            'total' => $order->get_total(),
            'currency' => $order->get_currency(),
            'customer_email' => $order->get_billing_email(),
        ));
    }

    private static function sanitize_workflow_settings($settings) {
        $settings = is_array($settings) ? $settings : array();
        return array(
            'webhook_url' => isset($settings['webhook_url']) ? esc_url_raw($settings['webhook_url']) : '',
        );
    }

    private static function format_workflow($workflow) {
        $workflow['id'] = absint($workflow['id']);
        $decoded = json_decode($workflow['settings'], true);
        $workflow['settings'] = is_array($decoded) ? $decoded : array();
        return $workflow;
    }
}
