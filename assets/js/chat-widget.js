/**
 * Worknoon Chat Widget — Frontend JavaScript
 * -------------------------------------------
 * Handles the floating chat widget and embedded shortcode chat.
 * Connects to the Node.js backend via Socket.IO for real-time messaging.
 */

(function ($) {
  "use strict";

  // Plugin settings passed from PHP via wp_localize_script
  const config = window.worknoonChat || {};
  let socket = null;
  let chatToken = null;
  let chatUser = null;
  let conversationId = null;
  let isOpen = false;

  /**
   * Initialize the widget when DOM is ready
   */
  $(document).ready(function () {
    // Bind floating widget button
    $(".worknoon-chat-trigger").on("click", toggleChatWindow);
    $(".wn-close-btn").on("click", toggleChatWindow);

    // Bind send buttons (floating + embedded)
    $("#wn-float-send").on("click", function () {
      sendMessage("float");
    });
    $("#wn-embed-send").on("click", function () {
      sendMessage("embed");
    });

    // Enter key to send
    $("#wn-float-input").on("keypress", function (e) {
      if (e.which === 13) sendMessage("float");
    });
    $("#wn-embed-input").on("keypress", function (e) {
      if (e.which === 13) sendMessage("embed");
    });

    // Auto-authenticate if user is logged in
    if (config.isLoggedIn && config.currentUser) {
      authenticateWithBackend();
    }
  });

  /**
   * Toggle floating chat window open/closed
   */
  function toggleChatWindow() {
    const $window = $(".worknoon-chat-window");
    isOpen = !isOpen;

    if (isOpen) {
      $window.addClass("open");
      // Clear unread badge
      $(".worknoon-chat-trigger .wn-badge").hide();
      // Focus input
      setTimeout(function () {
        $("#wn-float-input").focus();
      }, 300);
    } else {
      $window.removeClass("open");
    }
  }

  /**
   * Authenticate with the Node.js backend through WordPress REST API
   * This creates/logs in the user on the chat backend
   */
  function authenticateWithBackend() {
    $.ajax({
      url: config.apiUrl + "/auth/login",
      type: "POST",
      contentType: "application/json",
      data: JSON.stringify({
        email: config.currentUser.email,
        password: "wp_" + md5(config.currentUser.email),
      }),
      success: function (response) {
        if (response.success) {
          chatToken = response.data.token;
          chatUser = response.data.user;
          connectSocket();
        }
      },
      error: function () {
        // Try registering if login fails
        registerWithBackend();
      },
    });
  }

  /**
   * Register user on the backend
   */
  function registerWithBackend() {
    $.ajax({
      url: config.apiUrl + "/auth/register",
      type: "POST",
      contentType: "application/json",
      data: JSON.stringify({
        name: config.currentUser.name,
        email: config.currentUser.email,
        password: "wp_" + md5(config.currentUser.email),
        role: "customer",
      }),
      success: function (response) {
        if (response.success) {
          chatToken = response.data.token;
          chatUser = response.data.user;
          connectSocket();
        }
      },
      error: function (xhr) {
        console.error("Worknoon Chat: Authentication failed", xhr.responseText);
      },
    });
  }

  /**
   * Connect to Socket.IO server
   */
  function connectSocket() {
    if (!chatToken || typeof io === "undefined") return;

    socket = io(config.backendUrl, {
      auth: { token: chatToken },
      transports: ["websocket", "polling"],
    });

    socket.on("connect", function () {
      console.log("Worknoon Chat: Connected to server");
    });

    // Listen for incoming messages
    socket.on("message:received", function (message) {
      if (message.conversation === conversationId) {
        appendMessage(message, message.sender._id !== chatUser._id);
      }

      // Show unread badge if chat window is closed
      if (!isOpen && message.sender._id !== chatUser._id) {
        $(".worknoon-chat-trigger .wn-badge").show().text("!");
      }
    });

    // Typing indicators
    socket.on("typing:start", function (data) {
      if (data.conversationId === conversationId) {
        showTypingIndicator();
      }
    });

    socket.on("typing:stop", function (data) {
      if (data.conversationId === conversationId) {
        hideTypingIndicator();
      }
    });

    socket.on("disconnect", function () {
      console.log("Worknoon Chat: Disconnected");
    });
  }

  /**
   * Send a message
   * @param {string} mode - "float" or "embed"
   */
  function sendMessage(mode) {
    var inputId = mode === "float" ? "#wn-float-input" : "#wn-embed-input";
    var text = $(inputId).val().trim();

    if (!text) return;

    // If no conversation yet, create one via API
    if (!conversationId) {
      startConversation(text, mode);
      return;
    }

    // Send via socket
    if (socket && socket.connected) {
      socket.emit("message:send", {
        conversationId: conversationId,
        content: text,
        type: "text",
      });
    }

    // Clear input
    $(inputId).val("").focus();
  }

  /**
   * Start a new conversation
   * Creates a conversation with the first available agent
   */
  function startConversation(initialMessage, mode) {
    // First, find an agent to chat with
    $.ajax({
      url: config.apiUrl + "/users?role=agent",
      type: "GET",
      headers: { Authorization: "Bearer " + chatToken },
      success: function (response) {
        var agents = response.data || [];
        var agentId = agents.length > 0 ? agents[0]._id : null;

        if (!agentId) {
          appendSystemMessage("No support agents available. Please try later.");
          return;
        }

        // Create conversation
        $.ajax({
          url: config.apiUrl + "/conversations",
          type: "POST",
          contentType: "application/json",
          headers: { Authorization: "Bearer " + chatToken },
          data: JSON.stringify({ participantId: agentId }),
          success: function (convResponse) {
            conversationId = convResponse.data._id;

            // Join socket room
            if (socket) {
              socket.emit("join:room", conversationId);
            }

            // Now send the initial message
            if (socket && socket.connected) {
              socket.emit("message:send", {
                conversationId: conversationId,
                content: initialMessage,
                type: "text",
              });
            }

            // Clear input
            var inputId = mode === "float" ? "#wn-float-input" : "#wn-embed-input";
            $(inputId).val("").focus();

            // Track session in WordPress
            trackSession(conversationId);
          },
        });
      },
    });
  }

  /**
   * Track the chat session in WordPress via REST API
   */
  function trackSession(convId) {
    $.ajax({
      url: "/wp-json/worknoon-chat/v1/sessions",
      type: "POST",
      contentType: "application/json",
      headers: { "X-WP-Nonce": config.nonce },
      data: JSON.stringify({ conversation_id: convId }),
    });
  }

  /**
   * Append a message to the chat area
   */
  function appendMessage(message, isReceived) {
    var msgClass = isReceived ? "received" : "sent";
    var time = new Date(message.createdAt).toLocaleTimeString([], {
      hour: "2-digit",
      minute: "2-digit",
    });

    var html =
      '<div class="wn-message ' + msgClass + '">' +
        '<div class="wn-message-text">' + escapeHtml(message.content) + '</div>' +
        '<div class="wn-message-time">' + time + '</div>' +
      '</div>';

    // Append to both floating and embedded chat areas
    $("#wn-float-messages, #wn-embed-messages").append(html);

    // Remove welcome message
    $(".wn-welcome-msg").hide();

    // Scroll to bottom
    scrollToBottom();
  }

  /**
   * Append a system message
   */
  function appendSystemMessage(text) {
    var html = '<div class="wn-message received"><div class="wn-message-text">' + text + '</div></div>';
    $("#wn-float-messages, #wn-embed-messages").append(html);
    scrollToBottom();
  }

  /**
   * Show typing indicator
   */
  function showTypingIndicator() {
    if ($("#wn-typing").length) return;
    var html =
      '<div id="wn-typing" class="wn-typing">' +
        '<div class="wn-typing-dot"></div>' +
        '<div class="wn-typing-dot"></div>' +
        '<div class="wn-typing-dot"></div>' +
      '</div>';
    $("#wn-float-messages, #wn-embed-messages").append(html);
    scrollToBottom();
  }

  /**
   * Hide typing indicator
   */
  function hideTypingIndicator() {
    $("#wn-typing").remove();
  }

  /**
   * Scroll chat area to bottom
   */
  function scrollToBottom() {
    $(".wn-messages-area").each(function () {
      this.scrollTop = this.scrollHeight;
    });
  }

  /**
   * Escape HTML to prevent XSS
   */
  function escapeHtml(text) {
    var div = document.createElement("div");
    div.textContent = text;
    return div.innerHTML;
  }

  /**
   * Simple MD5 hash (for generating consistent passwords)
   */
  function md5(str) {
    var hash = 0;
    for (var i = 0; i < str.length; i++) {
      var char = str.charCodeAt(i);
      hash = (hash << 5) - hash + char;
      hash = hash & hash;
    }
    return Math.abs(hash).toString(16).padStart(8, "0");
  }
})(jQuery);
