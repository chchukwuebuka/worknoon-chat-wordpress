<?php
/**
 * REST API Endpoints
 * ------------------
 * Custom WordPress REST API routes for the chat plugin.
 * These allow the frontend widget to communicate with WordPress
 * and proxy requests to the Node.js backend.
 *
 * Similar to Django REST Framework's APIView.
 */

if (!defined('ABSPATH')) {
    exit;
}

class Worknoon_Chat_REST {

    /**
     * Register REST API routes
     */
    public static function register_routes() {
        $namespace = 'worknoon-chat/v1';

        // Get plugin settings (public)
        register_rest_route($namespace, '/settings', array(
            'methods'             => 'GET',
            'callback'            => array(__CLASS__, 'get_settings'),
            'permission_callback' => '__return_true',
        ));

        // Authenticate WordPress user with the chat backend
        register_rest_route($namespace, '/auth', array(
            'methods'             => 'POST',
            'callback'            => array(__CLASS__, 'authenticate_user'),
            'permission_callback' => function () {
                return is_user_logged_in();
            },
        ));

        // Create a chat session (tracked in WordPress)
        register_rest_route($namespace, '/sessions', array(
            'methods'             => 'POST',
            'callback'            => array(__CLASS__, 'create_session'),
            'permission_callback' => function () {
                return is_user_logged_in();
            },
        ));

        // Get chat sessions
        register_rest_route($namespace, '/sessions', array(
            'methods'             => 'GET',
            'callback'            => array(__CLASS__, 'get_sessions'),
            'permission_callback' => function () {
                return is_user_logged_in();
            },
        ));

        // Update session status
        register_rest_route($namespace, '/sessions/(?P<id>\d+)', array(
            'methods'             => 'PUT',
            'callback'            => array(__CLASS__, 'update_session'),
            'permission_callback' => function () {
                return current_user_can('edit_posts');
            },
        ));
    }

    /**
     * Get plugin settings for the frontend widget
     */
    public static function get_settings($request) {
        return rest_ensure_response(array(
            'success'      => true,
            'backend_url'  => get_option('worknoon_chat_backend_url', 'http://localhost:5000'),
            'widget_enabled' => get_option('worknoon_chat_widget_enabled', '1'),
            'position'     => get_option('worknoon_chat_widget_position', 'bottom-right'),
            'primary_color' => get_option('worknoon_chat_primary_color', '#3b82f6'),
        ));
    }

    /**
     * Authenticate WordPress user with the Node.js chat backend
     * Registers/logs in the user on the backend and returns a JWT token
     */
    public static function authenticate_user($request) {
        $wp_user   = wp_get_current_user();
        $api_url   = get_option('worknoon_chat_backend_url', 'http://localhost:5000');
        $password  = 'wp_' . md5($wp_user->user_email . AUTH_SALT);

        // Try to login first
        $login_response = wp_remote_post($api_url . '/api/auth/login', array(
            'headers' => array('Content-Type' => 'application/json'),
            'body'    => wp_json_encode(array(
                'email'    => $wp_user->user_email,
                'password' => $password,
            )),
            'timeout' => 15,
        ));

        if (!is_wp_error($login_response)) {
            $body = json_decode(wp_remote_retrieve_body($login_response), true);
            if (isset($body['success']) && $body['success']) {
                return rest_ensure_response($body);
            }
        }

        // If login fails, register the user
        $register_response = wp_remote_post($api_url . '/api/auth/register', array(
            'headers' => array('Content-Type' => 'application/json'),
            'body'    => wp_json_encode(array(
                'name'     => $wp_user->display_name,
                'email'    => $wp_user->user_email,
                'password' => $password,
                'role'     => 'customer',
            )),
            'timeout' => 15,
        ));

        if (is_wp_error($register_response)) {
            return new WP_Error(
                'backend_error',
                'Could not connect to chat backend: ' . $register_response->get_error_message(),
                array('status' => 500)
            );
        }

        $body = json_decode(wp_remote_retrieve_body($register_response), true);
        return rest_ensure_response($body);
    }

    /**
     * Create a new chat session (WordPress post + backend conversation)
     */
    public static function create_session($request) {
        $wp_user = wp_get_current_user();

        // Create WordPress post to track the session
        $post_id = wp_insert_post(array(
            'post_type'   => 'chat_session',
            'post_title'  => sprintf('Chat: %s - %s', $wp_user->display_name, current_time('mysql')),
            'post_status' => 'publish',
        ));

        if (is_wp_error($post_id)) {
            return new WP_Error('create_failed', 'Failed to create chat session', array('status' => 500));
        }

        // Store meta data
        update_post_meta($post_id, '_worknoon_customer_name', $wp_user->display_name);
        update_post_meta($post_id, '_worknoon_customer_email', $wp_user->user_email);
        update_post_meta($post_id, '_worknoon_chat_status', 'active');

        // Store conversation ID if provided
        $conversation_id = $request->get_param('conversation_id');
        if ($conversation_id) {
            update_post_meta($post_id, '_worknoon_conversation_id', sanitize_text_field($conversation_id));
        }

        return rest_ensure_response(array(
            'success'  => true,
            'session'  => array(
                'id'              => $post_id,
                'customer_name'   => $wp_user->display_name,
                'customer_email'  => $wp_user->user_email,
                'status'          => 'active',
                'conversation_id' => $conversation_id,
            ),
        ));
    }

    /**
     * Get chat sessions for the current user
     */
    public static function get_sessions($request) {
        $wp_user = wp_get_current_user();

        $args = array(
            'post_type'      => 'chat_session',
            'posts_per_page' => 20,
            'orderby'        => 'date',
            'order'          => 'DESC',
            'meta_query'     => array(
                array(
                    'key'   => '_worknoon_customer_email',
                    'value' => $wp_user->user_email,
                ),
            ),
        );

        // Admins can see all sessions
        if (current_user_can('manage_options')) {
            unset($args['meta_query']);
        }

        $query    = new WP_Query($args);
        $sessions = array();

        foreach ($query->posts as $post) {
            $sessions[] = array(
                'id'              => $post->ID,
                'title'           => $post->post_title,
                'date'            => $post->post_date,
                'customer_name'   => get_post_meta($post->ID, '_worknoon_customer_name', true),
                'customer_email'  => get_post_meta($post->ID, '_worknoon_customer_email', true),
                'status'          => get_post_meta($post->ID, '_worknoon_chat_status', true),
                'conversation_id' => get_post_meta($post->ID, '_worknoon_conversation_id', true),
                'agent'           => get_post_meta($post->ID, '_worknoon_agent_name', true),
                'message_count'   => (int) get_post_meta($post->ID, '_worknoon_message_count', true),
            );
        }

        return rest_ensure_response(array(
            'success' => true,
            'count'   => count($sessions),
            'data'    => $sessions,
        ));
    }

    /**
     * Update a chat session status
     */
    public static function update_session($request) {
        $post_id = (int) $request['id'];
        $status  = $request->get_param('status');

        if ($status) {
            update_post_meta($post_id, '_worknoon_chat_status', sanitize_text_field($status));
        }

        $agent = $request->get_param('agent_name');
        if ($agent) {
            update_post_meta($post_id, '_worknoon_agent_name', sanitize_text_field($agent));
        }

        return rest_ensure_response(array(
            'success' => true,
            'message' => 'Session updated',
        ));
    }
}
