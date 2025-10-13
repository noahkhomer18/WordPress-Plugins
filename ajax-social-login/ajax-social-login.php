<?php
/**
 * Plugin Name: AJAX Social Login
 * Plugin URI: https://github.com/noahkhomer18/WordPress-Plugins
 * Description: Login and register for site users using social accounts (Google, Facebook, etc) without page reloads via AJAX.
 * Version: 1.0.0
 * Author: Noah
 * License: GPL v2 or later
 * Text Domain: ajax-social-login
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('ASL_PLUGIN_URL', plugin_dir_url(__FILE__));
define('ASL_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('ASL_VERSION', '1.0.0');

class AJAXSocialLogin {
    
    private $options;
    
    public function __construct() {
        $this->options = get_option('asl_settings', array());
        add_action('init', array($this, 'init'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('wp_ajax_asl_social_login', array($this, 'social_login'));
        add_action('wp_ajax_nopriv_asl_social_login', array($this, 'social_login'));
        add_action('wp_ajax_asl_social_register', array($this, 'social_register'));
        add_action('wp_ajax_nopriv_asl_social_register', array($this, 'social_register'));
        add_action('wp_ajax_asl_get_providers', array($this, 'get_providers'));
        add_action('wp_ajax_nopriv_asl_get_providers', array($this, 'get_providers'));
        add_action('wp_ajax_asl_link_account', array($this, 'link_account'));
        add_action('wp_ajax_asl_unlink_account', array($this, 'unlink_account'));
        
        // Admin menu
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'admin_enqueue_scripts'));
        
        // User profile integration
        add_action('show_user_profile', array($this, 'user_profile_fields'));
        add_action('edit_user_profile', array($this, 'user_profile_fields'));
        add_action('personal_options_update', array($this, 'save_user_profile_fields'));
        add_action('edit_user_profile_update', array($this, 'save_user_profile_fields'));
    }
    
    public function init() {
        // Register settings
        register_setting('asl_settings', 'asl_settings', array($this, 'sanitize_settings'));
        
        // Add shortcode
        add_shortcode('social_login', array($this, 'render_social_login'));
        add_shortcode('social_register', array($this, 'render_social_register'));
    }
    
    public function enqueue_scripts() {
        wp_enqueue_script('asl-frontend', ASL_PLUGIN_URL . 'assets/frontend-script.js', array('jquery'), ASL_VERSION, true);
        wp_enqueue_style('asl-frontend', ASL_PLUGIN_URL . 'assets/frontend-style.css', array(), ASL_VERSION);
        
        wp_localize_script('asl-frontend', 'asl_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('asl_nonce'),
            'redirect_url' => $this->get_redirect_url()
        ));
    }
    
    public function admin_enqueue_scripts($hook) {
        if (strpos($hook, 'social-login') !== false) {
            wp_enqueue_script('asl-admin', ASL_PLUGIN_URL . 'assets/admin-script.js', array('jquery'), ASL_VERSION, true);
            wp_enqueue_style('asl-admin', ASL_PLUGIN_URL . 'assets/admin-style.css', array(), ASL_VERSION);
            
            wp_localize_script('asl-admin', 'asl_admin_ajax', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('asl_admin_nonce')
            ));
        }
    }
    
    public function add_admin_menu() {
        add_menu_page(
            'Social Login',
            'Social Login',
            'manage_options',
            'social-login',
            array($this, 'admin_page'),
            'dashicons-share',
            30
        );
    }
    
    public function admin_page() {
        $settings = $this->get_settings();
        
        if (isset($_POST['submit'])) {
            $this->save_settings();
            $settings = $this->get_settings();
        }
        ?>
        <div class="wrap">
            <h1>Social Login Settings</h1>
            
            <form method="post" action="">
                <?php wp_nonce_field('asl_settings', 'asl_nonce'); ?>
                
                <div class="asl-settings-grid">
                    <div class="asl-settings-section">
                        <h2>Google OAuth</h2>
                        <table class="form-table">
                            <tr>
                                <th scope="row">Client ID</th>
                                <td>
                                    <input type="text" name="google_client_id" value="<?php echo esc_attr($settings['google_client_id']); ?>" class="regular-text" />
                                    <p class="description">Google OAuth 2.0 Client ID</p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">Client Secret</th>
                                <td>
                                    <input type="password" name="google_client_secret" value="<?php echo esc_attr($settings['google_client_secret']); ?>" class="regular-text" />
                                    <p class="description">Google OAuth 2.0 Client Secret</p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">Redirect URI</th>
                                <td>
                                    <input type="url" name="google_redirect_uri" value="<?php echo esc_attr($settings['google_redirect_uri']); ?>" class="regular-text" />
                                    <p class="description">Must match the URI configured in Google Console</p>
                                </td>
                            </tr>
                        </table>
                    </div>
                    
                    <div class="asl-settings-section">
                        <h2>Facebook OAuth</h2>
                        <table class="form-table">
                            <tr>
                                <th scope="row">App ID</th>
                                <td>
                                    <input type="text" name="facebook_app_id" value="<?php echo esc_attr($settings['facebook_app_id']); ?>" class="regular-text" />
                                    <p class="description">Facebook App ID</p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">App Secret</th>
                                <td>
                                    <input type="password" name="facebook_app_secret" value="<?php echo esc_attr($settings['facebook_app_secret']); ?>" class="regular-text" />
                                    <p class="description">Facebook App Secret</p>
                                </td>
                            </tr>
                        </table>
                    </div>
                    
                    <div class="asl-settings-section">
                        <h2>General Settings</h2>
                        <table class="form-table">
                            <tr>
                                <th scope="row">Default Role</th>
                                <td>
                                    <select name="default_role">
                                        <option value="subscriber" <?php selected($settings['default_role'], 'subscriber'); ?>>Subscriber</option>
                                        <option value="contributor" <?php selected($settings['default_role'], 'contributor'); ?>>Contributor</option>
                                        <option value="author" <?php selected($settings['default_role'], 'author'); ?>>Author</option>
                                        <option value="editor" <?php selected($settings['default_role'], 'editor'); ?>>Editor</option>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">Auto-Link Accounts</th>
                                <td>
                                    <label>
                                        <input type="checkbox" name="auto_link" value="1" <?php checked($settings['auto_link'], 1); ?> />
                                        Automatically link accounts with matching email addresses
                                    </label>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">Require Email Verification</th>
                                <td>
                                    <label>
                                        <input type="checkbox" name="require_email_verification" value="1" <?php checked($settings['require_email_verification'], 1); ?> />
                                        Require email verification for new accounts
                                    </label>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">Redirect After Login</th>
                                <td>
                                    <input type="url" name="login_redirect" value="<?php echo esc_attr($settings['login_redirect']); ?>" class="regular-text" />
                                    <p class="description">URL to redirect to after successful login</p>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>
                
                <?php submit_button('Save Settings'); ?>
            </form>
            
            <div class="asl-test-section">
                <h2>Test Configuration</h2>
                <button id="test-google" class="button">Test Google OAuth</button>
                <button id="test-facebook" class="button">Test Facebook OAuth</button>
                <div id="test-results"></div>
            </div>
        </div>
        <?php
    }
    
    public function social_login() {
        check_ajax_referer('asl_nonce', 'nonce');
        
        $provider = sanitize_text_field($_POST['provider']);
        $access_token = sanitize_text_field($_POST['access_token']);
        $user_data = $_POST['user_data'];
        
        $result = $this->process_social_login($provider, $access_token, $user_data);
        
        wp_send_json($result);
    }
    
    public function social_register() {
        check_ajax_referer('asl_nonce', 'nonce');
        
        $provider = sanitize_text_field($_POST['provider']);
        $access_token = sanitize_text_field($_POST['access_token']);
        $user_data = $_POST['user_data'];
        
        $result = $this->process_social_register($provider, $access_token, $user_data);
        
        wp_send_json($result);
    }
    
    public function get_providers() {
        check_ajax_referer('asl_nonce', 'nonce');
        
        $providers = $this->get_available_providers();
        wp_send_json_success($providers);
    }
    
    public function link_account() {
        check_ajax_referer('asl_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error('User must be logged in');
        }
        
        $provider = sanitize_text_field($_POST['provider']);
        $access_token = sanitize_text_field($_POST['access_token']);
        $user_data = $_POST['user_data'];
        
        $result = $this->link_social_account(get_current_user_id(), $provider, $access_token, $user_data);
        
        wp_send_json($result);
    }
    
    public function unlink_account() {
        check_ajax_referer('asl_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error('User must be logged in');
        }
        
        $provider = sanitize_text_field($_POST['provider']);
        $result = $this->unlink_social_account(get_current_user_id(), $provider);
        
        wp_send_json($result);
    }
    
    public function render_social_login($atts) {
        $atts = shortcode_atts(array(
            'providers' => 'google,facebook',
            'style' => 'default',
            'show_labels' => 'true'
        ), $atts);
        
        $providers = explode(',', $atts['providers']);
        $show_labels = $atts['show_labels'] === 'true';
        
        ob_start();
        ?>
        <div class="asl-social-login" data-style="<?php echo esc_attr($atts['style']); ?>">
            <div class="asl-providers">
                <?php foreach ($providers as $provider): ?>
                <button class="asl-provider-btn asl-<?php echo esc_attr($provider); ?>" data-provider="<?php echo esc_attr($provider); ?>">
                    <span class="asl-provider-icon"></span>
                    <?php if ($show_labels): ?>
                    <span class="asl-provider-label">Login with <?php echo ucfirst($provider); ?></span>
                    <?php endif; ?>
                </button>
                <?php endforeach; ?>
            </div>
            <div class="asl-loading" style="display: none;">
                <div class="asl-spinner"></div>
                <p>Logging in...</p>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    public function render_social_register($atts) {
        $atts = shortcode_atts(array(
            'providers' => 'google,facebook',
            'style' => 'default',
            'show_labels' => 'true'
        ), $atts);
        
        $providers = explode(',', $atts['providers']);
        $show_labels = $atts['show_labels'] === 'true';
        
        ob_start();
        ?>
        <div class="asl-social-register" data-style="<?php echo esc_attr($atts['style']); ?>">
            <div class="asl-providers">
                <?php foreach ($providers as $provider): ?>
                <button class="asl-provider-btn asl-<?php echo esc_attr($provider); ?>" data-provider="<?php echo esc_attr($provider); ?>" data-action="register">
                    <span class="asl-provider-icon"></span>
                    <?php if ($show_labels): ?>
                    <span class="asl-provider-label">Register with <?php echo ucfirst($provider); ?></span>
                    <?php endif; ?>
                </button>
                <?php endforeach; ?>
            </div>
            <div class="asl-loading" style="display: none;">
                <div class="asl-spinner"></div>
                <p>Creating account...</p>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    public function user_profile_fields($user) {
        $linked_accounts = get_user_meta($user->ID, 'asl_linked_accounts', true);
        if (!is_array($linked_accounts)) {
            $linked_accounts = array();
        }
        ?>
        <h3>Social Login Accounts</h3>
        <table class="form-table">
            <tr>
                <th>Linked Accounts</th>
                <td>
                    <?php if (empty($linked_accounts)): ?>
                    <p>No social accounts linked.</p>
                    <?php else: ?>
                    <ul>
                        <?php foreach ($linked_accounts as $provider => $data): ?>
                        <li>
                            <strong><?php echo ucfirst($provider); ?>:</strong> 
                            <?php echo esc_html($data['name']); ?>
                            <button type="button" class="button asl-unlink-btn" data-provider="<?php echo esc_attr($provider); ?>">Unlink</button>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>
                </td>
            </tr>
        </table>
        <?php
    }
    
    public function save_user_profile_fields($user_id) {
        if (!current_user_can('edit_user', $user_id)) {
            return false;
        }
        
        // Handle unlinking accounts
        if (isset($_POST['asl_unlink_provider'])) {
            $provider = sanitize_text_field($_POST['asl_unlink_provider']);
            $this->unlink_social_account($user_id, $provider);
        }
    }
    
    private function process_social_login($provider, $access_token, $user_data) {
        // Verify the access token with the provider
        $verified_data = $this->verify_social_token($provider, $access_token);
        
        if (!$verified_data) {
            return array('success' => false, 'message' => 'Invalid access token');
        }
        
        // Find existing user by email
        $user = get_user_by('email', $verified_data['email']);
        
        if ($user) {
            // Check if account is already linked
            $linked_accounts = get_user_meta($user->ID, 'asl_linked_accounts', true);
            
            if (isset($linked_accounts[$provider])) {
                // Account already linked, log in
                wp_set_current_user($user->ID);
                wp_set_auth_cookie($user->ID);
                
                return array(
                    'success' => true,
                    'message' => 'Login successful',
                    'redirect_url' => $this->get_redirect_url()
                );
            } else {
                // Link the account
                $this->link_social_account($user->ID, $provider, $access_token, $verified_data);
                
                wp_set_current_user($user->ID);
                wp_set_auth_cookie($user->ID);
                
                return array(
                    'success' => true,
                    'message' => 'Account linked and login successful',
                    'redirect_url' => $this->get_redirect_url()
                );
            }
        } else {
            return array('success' => false, 'message' => 'No account found with this email address');
        }
    }
    
    private function process_social_register($provider, $access_token, $user_data) {
        // Verify the access token with the provider
        $verified_data = $this->verify_social_token($provider, $access_token);
        
        if (!$verified_data) {
            return array('success' => false, 'message' => 'Invalid access token');
        }
        
        // Check if user already exists
        $existing_user = get_user_by('email', $verified_data['email']);
        
        if ($existing_user) {
            return array('success' => false, 'message' => 'An account with this email already exists');
        }
        
        // Create new user
        $settings = $this->get_settings();
        $user_id = wp_create_user(
            $verified_data['username'],
            wp_generate_password(),
            $verified_data['email']
        );
        
        if (is_wp_error($user_id)) {
            return array('success' => false, 'message' => 'Failed to create user account');
        }
        
        // Set user role
        $user = new WP_User($user_id);
        $user->set_role($settings['default_role']);
        
        // Update user data
        wp_update_user(array(
            'ID' => $user_id,
            'first_name' => $verified_data['first_name'],
            'last_name' => $verified_data['last_name'],
            'display_name' => $verified_data['name']
        ));
        
        // Link social account
        $this->link_social_account($user_id, $provider, $access_token, $verified_data);
        
        // Log in the user
        wp_set_current_user($user_id);
        wp_set_auth_cookie($user_id);
        
        return array(
            'success' => true,
            'message' => 'Account created and login successful',
            'redirect_url' => $this->get_redirect_url()
        );
    }
    
    private function verify_social_token($provider, $access_token) {
        switch ($provider) {
            case 'google':
                return $this->verify_google_token($access_token);
            case 'facebook':
                return $this->verify_facebook_token($access_token);
            default:
                return false;
        }
    }
    
    private function verify_google_token($access_token) {
        $settings = $this->get_settings();
        
        $url = 'https://www.googleapis.com/oauth2/v2/userinfo?access_token=' . $access_token;
        $response = wp_remote_get($url);
        
        if (is_wp_error($response)) {
            return false;
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if (isset($data['id'])) {
            return array(
                'id' => $data['id'],
                'email' => $data['email'],
                'name' => $data['name'],
                'first_name' => $data['given_name'],
                'last_name' => $data['family_name'],
                'username' => sanitize_user($data['email']),
                'avatar' => $data['picture']
            );
        }
        
        return false;
    }
    
    private function verify_facebook_token($access_token) {
        $settings = $this->get_settings();
        
        $url = 'https://graph.facebook.com/me?fields=id,name,email,first_name,last_name,picture&access_token=' . $access_token;
        $response = wp_remote_get($url);
        
        if (is_wp_error($response)) {
            return false;
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if (isset($data['id'])) {
            return array(
                'id' => $data['id'],
                'email' => $data['email'],
                'name' => $data['name'],
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'username' => sanitize_user($data['email']),
                'avatar' => $data['picture']['data']['url']
            );
        }
        
        return false;
    }
    
    private function link_social_account($user_id, $provider, $access_token, $user_data) {
        $linked_accounts = get_user_meta($user_id, 'asl_linked_accounts', true);
        if (!is_array($linked_accounts)) {
            $linked_accounts = array();
        }
        
        $linked_accounts[$provider] = array(
            'id' => $user_data['id'],
            'name' => $user_data['name'],
            'email' => $user_data['email'],
            'linked_at' => current_time('mysql')
        );
        
        update_user_meta($user_id, 'asl_linked_accounts', $linked_accounts);
        
        return array('success' => true, 'message' => 'Account linked successfully');
    }
    
    private function unlink_social_account($user_id, $provider) {
        $linked_accounts = get_user_meta($user_id, 'asl_linked_accounts', true);
        
        if (isset($linked_accounts[$provider])) {
            unset($linked_accounts[$provider]);
            update_user_meta($user_id, 'asl_linked_accounts', $linked_accounts);
            return array('success' => true, 'message' => 'Account unlinked successfully');
        }
        
        return array('success' => false, 'message' => 'Account not found');
    }
    
    private function get_available_providers() {
        $settings = $this->get_settings();
        $providers = array();
        
        if (!empty($settings['google_client_id'])) {
            $providers['google'] = array(
                'name' => 'Google',
                'enabled' => true
            );
        }
        
        if (!empty($settings['facebook_app_id'])) {
            $providers['facebook'] = array(
                'name' => 'Facebook',
                'enabled' => true
            );
        }
        
        return $providers;
    }
    
    private function get_redirect_url() {
        $settings = $this->get_settings();
        
        if (!empty($settings['login_redirect'])) {
            return $settings['login_redirect'];
        }
        
        return home_url();
    }
    
    private function get_settings() {
        return wp_parse_args($this->options, array(
            'google_client_id' => '',
            'google_client_secret' => '',
            'google_redirect_uri' => '',
            'facebook_app_id' => '',
            'facebook_app_secret' => '',
            'default_role' => 'subscriber',
            'auto_link' => 1,
            'require_email_verification' => 0,
            'login_redirect' => ''
        ));
    }
    
    private function save_settings() {
        if (!wp_verify_nonce($_POST['asl_nonce'], 'asl_settings')) {
            wp_die('Security check failed');
        }
        
        $settings = array(
            'google_client_id' => sanitize_text_field($_POST['google_client_id']),
            'google_client_secret' => sanitize_text_field($_POST['google_client_secret']),
            'google_redirect_uri' => esc_url_raw($_POST['google_redirect_uri']),
            'facebook_app_id' => sanitize_text_field($_POST['facebook_app_id']),
            'facebook_app_secret' => sanitize_text_field($_POST['facebook_app_secret']),
            'default_role' => sanitize_text_field($_POST['default_role']),
            'auto_link' => isset($_POST['auto_link']) ? 1 : 0,
            'require_email_verification' => isset($_POST['require_email_verification']) ? 1 : 0,
            'login_redirect' => esc_url_raw($_POST['login_redirect'])
        );
        
        update_option('asl_settings', $settings);
        $this->options = $settings;
    }
    
    public function sanitize_settings($input) {
        return $input;
    }
}

// Initialize the plugin
new AJAXSocialLogin();
