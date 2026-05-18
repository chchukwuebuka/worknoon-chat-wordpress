<?php
/**
 * Custom Post Type: Chat Session
 * ------------------------------
 * Registers a 'chat_session' custom post type in WordPress.
 * Similar to Django's Model — defines a new content type.
 *
 * This allows chat sessions to be tracked and managed
 * through the WordPress admin panel.
 */

if (!defined('ABSPATH')) {
    exit;
}

class Worknoon_Chat_CPT {

    /**
     * Register the Chat Session custom post type
     */
    public static function register() {
        $labels = array(
            'name'               => __('Chat Sessions', 'worknoon-chat'),
            'singular_name'      => __('Chat Session', 'worknoon-chat'),
            'menu_name'          => __('Chat Sessions', 'worknoon-chat'),
            'add_new'            => __('Add New', 'worknoon-chat'),
            'add_new_item'       => __('Add New Chat Session', 'worknoon-chat'),
            'edit_item'          => __('Edit Chat Session', 'worknoon-chat'),
            'view_item'          => __('View Chat Session', 'worknoon-chat'),
            'all_items'          => __('All Sessions', 'worknoon-chat'),
            'search_items'       => __('Search Sessions', 'worknoon-chat'),
            'not_found'          => __('No chat sessions found', 'worknoon-chat'),
            'not_found_in_trash' => __('No chat sessions in trash', 'worknoon-chat'),
        );

        $args = array(
            'labels'             => $labels,
            'public'             => false,
            'publicly_queryable' => false,
            'show_ui'            => true,
            'show_in_menu'       => true,
            'query_var'          => true,
            'rewrite'            => array('slug' => 'chat-session'),
            'capability_type'    => 'post',
            'has_archive'        => false,
            'hierarchical'       => false,
            'menu_position'      => 25,
            'menu_icon'          => 'dashicons-format-chat',
            'supports'           => array('title', 'custom-fields'),
            'show_in_rest'       => true,
        );

        register_post_type('chat_session', $args);

        // Register custom meta fields
        self::register_meta_fields();
    }

    /**
     * Register meta fields for chat sessions
     */
    private static function register_meta_fields() {
        // Customer name
        register_post_meta('chat_session', '_worknoon_customer_name', array(
            'type'         => 'string',
            'single'       => true,
            'show_in_rest' => true,
            'sanitize_callback' => 'sanitize_text_field',
        ));

        // Customer email
        register_post_meta('chat_session', '_worknoon_customer_email', array(
            'type'         => 'string',
            'single'       => true,
            'show_in_rest' => true,
            'sanitize_callback' => 'sanitize_email',
        ));

        // Chat status: active, closed, pending
        register_post_meta('chat_session', '_worknoon_chat_status', array(
            'type'         => 'string',
            'single'       => true,
            'show_in_rest' => true,
            'default'      => 'active',
            'sanitize_callback' => 'sanitize_text_field',
        ));

        // Backend conversation ID (links to Node.js backend)
        register_post_meta('chat_session', '_worknoon_conversation_id', array(
            'type'         => 'string',
            'single'       => true,
            'show_in_rest' => true,
            'sanitize_callback' => 'sanitize_text_field',
        ));

        // Agent assigned
        register_post_meta('chat_session', '_worknoon_agent_name', array(
            'type'         => 'string',
            'single'       => true,
            'show_in_rest' => true,
            'sanitize_callback' => 'sanitize_text_field',
        ));

        // Message count
        register_post_meta('chat_session', '_worknoon_message_count', array(
            'type'         => 'integer',
            'single'       => true,
            'show_in_rest' => true,
            'default'      => 0,
        ));
    }
}
