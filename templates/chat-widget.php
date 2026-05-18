<?php
/**
 * Floating Chat Widget Template
 * Rendered in the WordPress footer on every page.
 */
if (!defined('ABSPATH')) exit;

$position = get_option('worknoon_chat_widget_position', 'bottom-right');
$color    = get_option('worknoon_chat_primary_color', '#3b82f6');
$pos_class = ($position === 'bottom-left') ? 'position-left' : '';
?>

<!-- Floating Chat Button -->
<button class="worknoon-chat-trigger <?php echo esc_attr($pos_class); ?>"
        style="background: <?php echo esc_attr($color); ?>;"
        aria-label="Open chat">
    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
    </svg>
    <span class="wn-badge" style="display:none;">!</span>
</button>

<!-- Floating Chat Window -->
<div class="worknoon-chat-window <?php echo esc_attr($pos_class); ?>" style="--wn-primary: <?php echo esc_attr($color); ?>;">
    <!-- Header -->
    <div class="wn-chat-header" style="background: <?php echo esc_attr($color); ?>;">
        <div class="wn-header-info">
            <div class="wn-header-avatar">W</div>
            <div>
                <h4 style="margin:0;font-size:15px;font-weight:600;">Worknoon Support</h4>
                <span class="wn-status-text">We typically reply in minutes</span>
            </div>
        </div>
        <button class="wn-close-btn" aria-label="Close chat">&times;</button>
    </div>

    <!-- Messages -->
    <div class="wn-messages-area" id="wn-float-messages">
        <?php if (is_user_logged_in()) : ?>
            <div class="wn-welcome-msg">
                <p>👋 Hi <strong><?php echo esc_html(wp_get_current_user()->display_name); ?></strong>!</p>
                <p>How can we help you today?</p>
            </div>
        <?php else : ?>
            <div class="wn-login-prompt">
                <div class="wn-login-icon">💬</div>
                <h3>Sign in to Chat</h3>
                <p>Please log in to start a conversation.</p>
                <a href="<?php echo esc_url(wp_login_url(get_permalink())); ?>" class="wn-btn-primary">Log In</a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Input (only for logged-in users) -->
    <?php if (is_user_logged_in()) : ?>
    <div class="wn-input-area">
        <input type="text"
               id="wn-float-input"
               class="wn-message-input"
               placeholder="Type a message..."
               autocomplete="off" />
        <button id="wn-float-send" class="wn-send-btn" style="background:<?php echo esc_attr($color); ?>;" title="Send">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M22 2L11 13M22 2L15 22L11 13M22 2L2 9L11 13"/>
            </svg>
        </button>
    </div>
    <?php endif; ?>
</div>
