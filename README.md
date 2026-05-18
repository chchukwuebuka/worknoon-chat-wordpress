# Worknoon Chat - WordPress Plugin

A custom WordPress plugin that seamlessly integrates the Worknoon Real-Time Chat system into any WordPress eCommerce platform or WooCommerce store.

## ✨ Features

- **Floating Chat Widget**: A beautiful, responsive floating chat widget that appears on all pages.
- **Shortcode Embed**: Embed the chat interface anywhere using the `[worknoon_chat]` shortcode.
- **Seamless Authentication**: Automatically authenticates logged-in WordPress users with the Node.js chat backend using JWTs. Automatically registers new WordPress users on the backend if they don't exist.
- **Custom Post Type**: Tracks chat sessions directly in the WordPress admin under "Chat Sessions".
- **REST API Integration**: Provides secure endpoints (`/wp-json/worknoon-chat/v1/...`) to bridge the frontend widget with the Node.js backend.
- **Customizable**: Change the backend URL, widget position, and primary color from the WordPress admin settings.

## 📁 Plugin Structure

```
worknoon-chat-wordpress/
├── worknoon-chat.php               # Main plugin file
├── README.md                       # Documentation
├── includes/
│   ├── class-chat-cpt.php          # Registers 'chat_session' Custom Post Type
│   ├── class-chat-rest.php         # Custom REST API endpoints for frontend-backend bridge
│   ├── class-chat-widget.php       # Shortcode implementation
│   └── class-chat-admin.php        # WordPress Admin Settings page
├── assets/
│   ├── css/
│   │   ├── chat-widget.css         # Styling for the frontend widget
│   │   └── chat-admin.css          # Styling for the admin settings page
│   └── js/
│       └── chat-widget.js          # Socket.IO connection and UI logic
└── templates/
    └── chat-widget.php             # HTML template for the floating widget
```

## 🚀 Setup & Installation

1. **Clone the repository** into your WordPress plugins folder:
   ```bash
   cd /path/to/wordpress/wp-content/plugins/
   git clone https://github.com/yourusername/worknoon-chat-wordpress.git
   ```

2. **Activate the Plugin**:
   - Go to your WordPress Admin dashboard.
   - Navigate to **Plugins > Installed Plugins**.
   - Find "Worknoon Chat" and click **Activate**.

3. **Configure Settings**:
   - Navigate to **Settings > Worknoon Chat**.
   - Set the **Backend URL** to point to your running Node.js backend (e.g., `http://localhost:5000`).
   - Customize the widget position and primary color.

## 🔗 How it Works

1. **Initialization**: When the plugin is activated, it enqueues `socket.io-client` from a CDN and custom CSS/JS.
2. **Authentication**: If a WordPress user is logged in, the widget sends a request to the custom WordPress REST API (`/auth`). The PHP backend proxies this to the Node.js server to log in or register the user and retrieve a JWT.
3. **Connection**: The frontend JavaScript uses this JWT to establish a secure Socket.IO connection directly with the Node.js server.
4. **Messaging**: Messages are sent via Socket.IO for real-time delivery and saved in the MongoDB database by the Node.js backend.
5. **Session Tracking**: When a conversation starts, a POST request is sent to the WordPress REST API to create a `chat_session` Custom Post Type, allowing site admins to track activity within WordPress.

## 🛠️ Usage

### Floating Widget
By default, the floating widget is enabled and will appear in the bottom corner of all pages.

### Shortcode Embed
You can embed the chat directly into a page or post using the shortcode:
```text
[worknoon_chat height="600" show_header="true"]
```

## 📄 License

GPL v2 or later
