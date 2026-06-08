<?php
if (!defined('ABSPATH')) {
    exit;
}

class AIWA_AI_Service {
    public static function generate($prompt, $context = array()) {
        $settings = AIWA_Settings::get();

        if (empty($settings['api_key'])) {
            return new WP_Error('aiwa_missing_api_key', __('AI API key is missing. Add it in AI Workflows > Settings.', 'ai-workflow-automation'));
        }

        $endpoint = !empty($settings['endpoint']) ? $settings['endpoint'] : 'https://api.openai.com/v1/chat/completions';
        $model = !empty($settings['model']) ? $settings['model'] : 'gpt-4o-mini';

        $system_message = 'You are an AI workflow assistant inside WordPress. Return concise, useful, business-focused output.';
        $user_message = trim($prompt . "\n\nContext:\n" . wp_json_encode($context));

        $response = wp_remote_post($endpoint, array(
            'timeout' => 30,
            'headers' => array(
                'Authorization' => 'Bearer ' . $settings['api_key'],
                'Content-Type' => 'application/json',
            ),
            'body' => wp_json_encode(array(
                'model' => $model,
                'messages' => array(
                    array('role' => 'system', 'content' => $system_message),
                    array('role' => 'user', 'content' => $user_message),
                ),
                'temperature' => 0.4,
            )),
        ));

        if (is_wp_error($response)) {
            return $response;
        }

        $code = wp_remote_retrieve_response_code($response);
        $body = json_decode(wp_remote_retrieve_body($response), true);

        if ($code < 200 || $code >= 300) {
            return new WP_Error('aiwa_ai_request_failed', __('AI request failed.', 'ai-workflow-automation'), array('status' => $code, 'body' => $body));
        }

        $content = $body['choices'][0]['message']['content'] ?? '';
        return sanitize_textarea_field($content);
    }

    public static function demo_response($task, $input = '') {
        $input = sanitize_textarea_field($input);
        switch ($task) {
            case 'lead_summary':
                return "Lead Summary: The user appears interested in a service. Recommended action: respond quickly with a clear next step.\n\nInput analyzed: {$input}";
            case 'seo_meta':
                return "SEO Meta Description: Smart AI workflow automation plugin for WordPress websites, built with React and secure WordPress APIs.";
            case 'social_caption':
                return "New on the blog: smarter workflows, faster execution, and AI-powered automation inside WordPress.";
            default:
                return "AI Preview Output: This is a demo response. Add your API key in settings to generate live AI output.";
        }
    }
}
