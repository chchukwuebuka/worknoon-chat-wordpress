<?php
/**
 * Plugin Name: Worknoon Chat
 * Plugin URI: https://github.com/yourusername/worknoon-chat-wordpress
 * Description: Real-time chat widget for eCommerce platforms. Integrates with the Worknoon Chat backend to enable customer-to-agent, buyer-to-designer, and buyer-to-merchant conversations.
 * Version: 1.0.0
 * Author: Worknoon
 * Author URI: https://worknoon.com
 * License: GPL v2 or later
 * Text Domain: worknoon-chat
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Plugin constants
define('WORKNOON_CHAT_VERSION', '1.0.0');
define('WORKNOON_CHAT_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('WORKNOON_CHAT_PLUGIN_URL', plugin_dir_url(__FILE__));

/**
 * Main Plugin Class
 * -----------------
 * Initializes all plugin components.
 * Similar to Django's AppConfig — sets up the plugin on load.
 */
class Worknoon_Chat {

    private static $instance = null;

    /**
     * Singleton pattern — ensures only one instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor — hooks into WordPress
     */
    private function __construct() {
        // Load plugin files
        $this->includes();

        // Initialize components
        add_action('init', array($this, 'init'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_assets'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
        add_action('wp_footer', array($this, 'render_floating_widget'));

        // Register activation/deactivation hooks
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
    }

    /**
     * Include required files
     */
    private function includes() {
        require_once WORKNOON_CHAT_PLUGIN_DIR . 'includes/class-chat-cpt.php';
        require_once WORKNOON_CHAT_PLUGIN_DIR . 'includes/class-chat-rest.php';
        require_once WORKNOON_CHAT_PLUGIN_DIR . 'includes/class-chat-widget.php';
        require_once WORKNOON_CHAT_PLUGIN_DIR . 'includes/class-chat-admin.php';
    }

    /**
     * Initialize plugin components
     */
    public function init() {
        // Register Custom Post Type
        Worknoon_Chat_CPT::register();

        // Register shortcode: [worknoon_chat]
        Worknoon_Chat_Widget::register_shortcode();

        // Initialize REST API endpoints
        add_action('rest_api_init', array('Worknoon_Chat_REST', 'register_routes'));
    }

    /**
     * Enqueue frontend CSS and JS
     */
    public function enqueue_frontend_assets() {
        // Chat widget CSS
        wp_enqueue_style(
            'worknoon-chat-widget',
            WORKNOON_CHAT_PLUGIN_URL . 'assets/css/chat-widget.css',
            array(),
            WORKNOON_CHAT_VERSION
        );

        // Socket.IO client library (from CDN)
        wp_enqueue_script(
            'socket-io',
            'https://cdn.socket.io/4.7.5/socket.io.min.js',
            array(),
            '4.7.5',
            true
        );

        // Chat widget JS
        wp_enqueue_script(
            'worknoon-chat-widget',
            WORKNOON_CHAT_PLUGIN_URL . 'assets/js/chat-widget.js',
            array('jquery', 'socket-io'),
            WORKNOON_CHAT_VERSION,
            true
        );

        // Pass settings to JavaScript
        $backend_url = get_option('worknoon_chat_backend_url', 'http://localhost:5000');
        wp_localize_script('worknoon-chat-widget', 'worknoonChat', array(
            'backendUrl'  => $backend_url,
            'apiUrl'      => $backend_url . '/api',
            'ajaxUrl'     => admin_url('admin-ajax.php'),
            'nonce'       => wp_create_nonce('worknoon_chat_nonce'),
            'pluginUrl'   => WORKNOON_CHAT_PLUGIN_URL,
            'isLoggedIn'  => is_user_logged_in(),
            'currentUser' => $this->get_current_wp_user(),
        ));
    }

    /**
     * Enqueue admin assets
     */
    public function enqueue_admin_assets($hook) {
        if ('settings_page_worknoon-chat' !== $hook) {
            return;
        }
        wp_enqueue_style(
            'worknoon-chat-admin',
            WORKNOON_CHAT_PLUGIN_URL . 'assets/css/chat-admin.css',
            array(),
            WORKNOON_CHAT_VERSION
        );
    }

    /**
     * Render floating chat widget in the footer
     */
    public function render_floating_widget() {
        $enabled = get_option('worknoon_chat_widget_enabled', '1');
        if ($enabled !== '1') {
            return;
        }
        include WORKNOON_CHAT_PLUGIN_DIR . 'templates/chat-widget.php';
    }

    /**
     * Get current WordPress user data for the chat
     */
    private function get_current_wp_user() {
        if (!is_user_logged_in()) {
            return null;
        }
        $user = wp_get_current_user();
        return array(
            'wp_id'  => $user->ID,
            'name'   => $user->display_name,
            'email'  => $user->user_email,
            'avatar' => get_avatar_url($user->ID, array('size' => 96)),
        );
    }

    /**
     * Plugin activation — set default options
     */
    public function activate() {
        // Set default settings
        add_option('worknoon_chat_backend_url', 'http://localhost:5000');
        add_option('worknoon_chat_widget_enabled', '1');
        add_option('worknoon_chat_widget_position', 'bottom-right');
        add_option('worknoon_chat_primary_color', '#3b82f6');

        // Register CPT and flush rewrite rules
        Worknoon_Chat_CPT::register();
        flush_rewrite_rules();
    }

    /**
     * Plugin deactivation
     */
    public function deactivate() {
        flush_rewrite_rules();
    }
}

// Initialize the plugin
Worknoon_Chat::get_instance();
