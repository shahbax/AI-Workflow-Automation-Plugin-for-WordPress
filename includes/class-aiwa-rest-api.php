<?php
if (!defined('ABSPATH')) {
    exit;
}

class AIWA_REST_API {
    const NAMESPACE = 'aiwa/v1';

    public static function init() {
        add_action('rest_api_init', array(__CLASS__, 'register_routes'));
    }

    public static function register_routes() {
        register_rest_route(self::NAMESPACE, '/bootstrap', array(
            'methods' => WP_REST_Server::READABLE,
            'callback' => array(__CLASS__, 'bootstrap'),
            'permission_callback' => array(__CLASS__, 'permissions'),
        ));

        register_rest_route(self::NAMESPACE, '/workflows', array(
            array(
                'methods' => WP_REST_Server::READABLE,
                'callback' => array(__CLASS__, 'get_workflows'),
                'permission_callback' => array(__CLASS__, 'permissions'),
            ),
            array(
                'methods' => WP_REST_Server::CREATABLE,
                'callback' => array(__CLASS__, 'create_workflow'),
                'permission_callback' => array(__CLASS__, 'permissions'),
            ),
        ));

        register_rest_route(self::NAMESPACE, '/workflows/(?P<id>\d+)', array(
            array(
                'methods' => WP_REST_Server::EDITABLE,
                'callback' => array(__CLASS__, 'update_workflow'),
                'permission_callback' => array(__CLASS__, 'permissions'),
            ),
            array(
                'methods' => WP_REST_Server::DELETABLE,
                'callback' => array(__CLASS__, 'delete_workflow'),
                'permission_callback' => array(__CLASS__, 'permissions'),
            ),
        ));

        register_rest_route(self::NAMESPACE, '/workflows/(?P<id>\d+)/run', array(
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => array(__CLASS__, 'run_workflow'),
            'permission_callback' => array(__CLASS__, 'permissions'),
        ));

        register_rest_route(self::NAMESPACE, '/ai/preview', array(
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => array(__CLASS__, 'ai_preview'),
            'permission_callback' => array(__CLASS__, 'permissions'),
        ));

        register_rest_route(self::NAMESPACE, '/settings', array(
            array(
                'methods' => WP_REST_Server::READABLE,
                'callback' => array(__CLASS__, 'get_settings'),
                'permission_callback' => array(__CLASS__, 'permissions'),
            ),
            array(
                'methods' => WP_REST_Server::EDITABLE,
                'callback' => array(__CLASS__, 'update_settings'),
                'permission_callback' => array(__CLASS__, 'permissions'),
            ),
        ));

        register_rest_route(self::NAMESPACE, '/logs', array(
            'methods' => WP_REST_Server::READABLE,
            'callback' => array(__CLASS__, 'get_logs'),
            'permission_callback' => array(__CLASS__, 'permissions'),
        ));
    }

    public static function permissions() {
        return current_user_can('manage_options');
    }

    public static function bootstrap() {
        return rest_ensure_response(array(
            'workflows' => AIWA_Workflows::all(),
            'settings' => self::safe_settings(),
            'logs' => AIWA_Logger::latest(10),
            'triggers' => AIWA_Workflows::triggers(),
            'actions' => AIWA_Workflows::actions(),
        ));
    }

    public static function get_workflows() {
        return rest_ensure_response(AIWA_Workflows::all());
    }

    public static function create_workflow(WP_REST_Request $request) {
        $created = AIWA_Workflows::create($request->get_json_params());
        if (is_wp_error($created)) {
            return $created;
        }
        return rest_ensure_response($created);
    }

    public static function update_workflow(WP_REST_Request $request) {
        $updated = AIWA_Workflows::update(absint($request['id']), $request->get_json_params());
        if (is_wp_error($updated)) {
            return $updated;
        }
        return rest_ensure_response($updated);
    }

    public static function delete_workflow(WP_REST_Request $request) {
        return rest_ensure_response(array('deleted' => AIWA_Workflows::delete(absint($request['id']))));
    }

    public static function run_workflow(WP_REST_Request $request) {
        $context = $request->get_json_params();
        $result = AIWA_Workflows::run(absint($request['id']), is_array($context) ? $context : array());
        if (is_wp_error($result)) {
            return $result;
        }
        return rest_ensure_response($result);
    }

    public static function ai_preview(WP_REST_Request $request) {
        $params = $request->get_json_params();
        $task = sanitize_key($params['task'] ?? 'general');
        $input = sanitize_textarea_field($params['input'] ?? '');
        $prompt = sanitize_textarea_field($params['prompt'] ?? 'Generate a useful business automation output.');
        $live = !empty($params['live']);

        if ($live) {
            $result = AIWA_AI_Service::generate($prompt, array('input' => $input, 'task' => $task));
            if (is_wp_error($result)) {
                return $result;
            }
            return rest_ensure_response(array('output' => $result));
        }

        return rest_ensure_response(array('output' => AIWA_AI_Service::demo_response($task, $input)));
    }

    public static function get_settings() {
        return rest_ensure_response(self::safe_settings());
    }

    public static function update_settings(WP_REST_Request $request) {
        $params = $request->get_json_params();
        $settings = AIWA_Settings::get();
        $params = is_array($params) ? $params : array();

        if (empty($params['api_key']) || $params['api_key'] === '********') {
            $params['api_key'] = $settings['api_key'];
        }

        AIWA_Settings::update($params);
        return rest_ensure_response(self::safe_settings());
    }

    public static function get_logs() {
        return rest_ensure_response(AIWA_Logger::latest(50));
    }

    private static function safe_settings() {
        $settings = AIWA_Settings::get();
        $settings['api_key'] = !empty($settings['api_key']) ? '********' : '';
        return $settings;
    }
}
