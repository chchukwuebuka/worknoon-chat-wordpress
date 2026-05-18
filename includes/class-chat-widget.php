<?php
if (!defined('ABSPATH')) exit;

class Worknoon_Chat_Widget {
    public static function register_shortcode() {
        add_shortcode('worknoon_chat', array(__CLASS__, 'render_shortcode'));
    }

    public static function render_shortcode($atts) {
        $atts = shortcode_atts(array('height' => '600', 'show_header' => 'true'), $atts);
        $height = intval($atts['height']);
        $color = get_option('worknoon_chat_primary_color', '#3b82f6');

        ob_start();
        ?>
        <div id="worknoon-chat-embed" class="worknoon-chat-embed" style="height:<?php echo $height; ?>px; --wn-primary:<?php echo esc_attr($color); ?>;">
        <?php if (!is_user_logged_in()) : ?>
            <div class="wn-login-prompt">
                <div class="wn-login-icon">💬</div>
                <h3>Sign in to Chat</h3>
                <p>Log in to start a conversation.</p>
                <a href="<?php echo esc_url(wp_login_url(get_permalink())); ?>" class="wn-btn-primary">Log In</a>
            </div>
        <?php else : ?>
            <div class="wn-chat-container" data-mode="embed">
                <?php if ($atts['show_header'] === 'true') : ?>
                <div class="wn-chat-header">
                    <div class="wn-header-info">
                        <div class="wn-header-avatar">W</div>
                        <div><h4>Worknoon Support</h4><span class="wn-status-text">Online</span></div>
                    </div>
                </div>
                <?php endif; ?>
                <div class="wn-messages-area" id="wn-embed-messages">
                    <div class="wn-welcome-msg"><p>👋 Hi <strong><?php echo esc_html(wp_get_current_user()->display_name); ?></strong>! How can we help?</p></div>
                </div>
                <div class="wn-input-area">
                    <input type="text" id="wn-embed-input" class="wn-message-input" placeholder="Type a message..." autocomplete="off" />
                    <button id="wn-embed-send" class="wn-send-btn" title="Send">&#10148;</button>
                </div>
            </div>
        <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
}
