<?php
if (!defined('ABSPATH')) exit;

class Worknoon_Chat_Admin {
    public static function init() {
        add_action('admin_menu', array(__CLASS__, 'add_settings_page'));
        add_action('admin_init', array(__CLASS__, 'register_settings'));
    }

    public static function add_settings_page() {
        add_options_page(
            __('Worknoon Chat Settings', 'worknoon-chat'),
            __('Worknoon Chat', 'worknoon-chat'),
            'manage_options',
            'worknoon-chat',
            array(__CLASS__, 'render_settings_page')
        );
    }

    public static function register_settings() {
        register_setting('worknoon_chat_settings', 'worknoon_chat_backend_url');
        register_setting('worknoon_chat_settings', 'worknoon_chat_widget_enabled');
        register_setting('worknoon_chat_settings', 'worknoon_chat_widget_position');
        register_setting('worknoon_chat_settings', 'worknoon_chat_primary_color');
    }

    public static function render_settings_page() {
        if (!current_user_can('manage_options')) return;
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            <form action="options.php" method="post">
                <?php settings_fields('worknoon_chat_settings'); ?>
                <table class="form-table">
                    <tr>
                        <th scope="row"><label for="worknoon_chat_backend_url">Backend URL</label></th>
                        <td>
                            <input type="url" id="worknoon_chat_backend_url" name="worknoon_chat_backend_url"
                                   value="<?php echo esc_attr(get_option('worknoon_chat_backend_url', 'http://localhost:5000')); ?>"
                                   class="regular-text" />
                            <p class="description">The URL of your Worknoon Chat Node.js backend.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Enable Widget</th>
                        <td>
                            <label>
                                <input type="checkbox" name="worknoon_chat_widget_enabled" value="1"
                                       <?php checked(get_option('worknoon_chat_widget_enabled', '1'), '1'); ?> />
                                Show floating chat widget on all pages
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="worknoon_chat_widget_position">Widget Position</label></th>
                        <td>
                            <select id="worknoon_chat_widget_position" name="worknoon_chat_widget_position">
                                <option value="bottom-right" <?php selected(get_option('worknoon_chat_widget_position'), 'bottom-right'); ?>>Bottom Right</option>
                                <option value="bottom-left" <?php selected(get_option('worknoon_chat_widget_position'), 'bottom-left'); ?>>Bottom Left</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="worknoon_chat_primary_color">Primary Color</label></th>
                        <td>
                            <input type="color" id="worknoon_chat_primary_color" name="worknoon_chat_primary_color"
                                   value="<?php echo esc_attr(get_option('worknoon_chat_primary_color', '#3b82f6')); ?>" />
                        </td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }
}

Worknoon_Chat_Admin::init();
