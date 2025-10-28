<?php
/**
 * Plugin Name: WooCommerce API Rate Limiter
 * Plugin URI: https://github.com/your-repo/wc-api-rate-limiter
 * Description: Control and limit API call frequency to improve WooCommerce backend performance and reduce server load.
 * Version: 1.0.0
 * Author: Your Name
 * License: GPL v2 or later
 * Text Domain: wc-api-rate-limiter
 * Domain Path: /languages
 * Requires at least: 5.0
 * Tested up to: 6.4
 * Requires PHP: 7.4
 * WC requires at least: 5.0
 * WC tested up to: 8.5
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('WC_API_RATE_LIMITER_VERSION', '1.0.0');
define('WC_API_RATE_LIMITER_PLUGIN_FILE', __FILE__);
define('WC_API_RATE_LIMITER_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('WC_API_RATE_LIMITER_PLUGIN_URL', plugin_dir_url(__FILE__));

/**
 * Main WooCommerce API Rate Limiter Class
 */
class WC_API_Rate_Limiter {
    
    private static $instance = null;
    private $rate_limits = array();
    private $api_calls_log = array();
    
    /**
     * Get singleton instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        add_action('init', array($this, 'init'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('wp_ajax_wcarl_test_rate_limit', array($this, 'test_rate_limit'));
        add_action('wp_ajax_wcarl_clear_logs', array($this, 'clear_logs'));
        
        // Hook into WooCommerce API calls
        add_action('woocommerce_api_request', array($this, 'check_rate_limit'), 10, 2);
        add_action('rest_api_init', array($this, 'init_rest_rate_limiting'));
        
        // Admin scripts and styles
        add_action('admin_enqueue_scripts', array($this, 'admin_scripts'));
        
        // Load default settings
        $this->load_default_settings();
    }
    
    /**
     * Initialize plugin
     */
    public function init() {
        // Load text domain
        load_plugin_textdomain('wc-api-rate-limiter', false, dirname(plugin_basename(__FILE__)) . '/languages');
        
        // Load settings
        $this->load_settings();
    }
    
    /**
     * Load default settings
     */
    private function load_default_settings() {
        $defaults = array(
            'enabled' => true,
            'rate_limits' => array(
                'wc_api' => array(
                    'requests_per_minute' => 60,
                    'requests_per_hour' => 1000,
                    'burst_limit' => 10
                ),
                'rest_api' => array(
                    'requests_per_minute' => 100,
                    'requests_per_hour' => 2000,
                    'burst_limit' => 20
                ),
                'admin_ajax' => array(
                    'requests_per_minute' => 30,
                    'requests_per_hour' => 500,
                    'burst_limit' => 5
                )
            ),
            'blocked_ips' => array(),
            'whitelisted_ips' => array(),
            'log_api_calls' => true,
            'auto_cleanup_logs' => true,
            'cleanup_days' => 7
        );
        
        if (!get_option('wcarl_settings')) {
            update_option('wcarl_settings', $defaults);
        }
    }
    
    /**
     * Load settings
     */
    private function load_settings() {
        $this->settings = get_option('wcarl_settings', array());
        $this->rate_limits = isset($this->settings['rate_limits']) ? $this->settings['rate_limits'] : array();
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_submenu_page(
            'woocommerce',
            __('API Rate Limiter', 'wc-api-rate-limiter'),
            __('API Rate Limiter', 'wc-api-rate-limiter'),
            'manage_woocommerce',
            'wc-api-rate-limiter',
            array($this, 'admin_page')
        );
    }
    
    /**
     * Admin page
     */
    public function admin_page() {
        if (isset($_POST['submit']) && wp_verify_nonce($_POST['wcarl_nonce'], 'wcarl_settings')) {
            $this->save_settings();
        }
        
        $settings = $this->settings;
        $api_stats = $this->get_api_statistics();
        
        include WC_API_RATE_LIMITER_PLUGIN_DIR . 'templates/admin-page.php';
    }
    
    /**
     * Save settings
     */
    private function save_settings() {
        $settings = array(
            'enabled' => isset($_POST['enabled']) ? (bool) $_POST['enabled'] : false,
            'rate_limits' => array(
                'wc_api' => array(
                    'requests_per_minute' => intval($_POST['wc_api_rpm']),
                    'requests_per_hour' => intval($_POST['wc_api_rph']),
                    'burst_limit' => intval($_POST['wc_api_burst'])
                ),
                'rest_api' => array(
                    'requests_per_minute' => intval($_POST['rest_api_rpm']),
                    'requests_per_hour' => intval($_POST['rest_api_rph']),
                    'burst_limit' => intval($_POST['rest_api_burst'])
                ),
                'admin_ajax' => array(
                    'requests_per_minute' => intval($_POST['admin_ajax_rpm']),
                    'requests_per_hour' => intval($_POST['admin_ajax_rph']),
                    'burst_limit' => intval($_POST['admin_ajax_burst'])
                )
            ),
            'blocked_ips' => array_filter(array_map('trim', explode("\n", $_POST['blocked_ips']))),
            'whitelisted_ips' => array_filter(array_map('trim', explode("\n", $_POST['whitelisted_ips']))),
            'log_api_calls' => isset($_POST['log_api_calls']) ? (bool) $_POST['log_api_calls'] : false,
            'auto_cleanup_logs' => isset($_POST['auto_cleanup_logs']) ? (bool) $_POST['auto_cleanup_logs'] : false,
            'cleanup_days' => intval($_POST['cleanup_days'])
        );
        
        update_option('wcarl_settings', $settings);
        $this->settings = $settings;
        $this->rate_limits = $settings['rate_limits'];
        
        add_action('admin_notices', function() {
            echo '<div class="notice notice-success"><p>' . __('Settings saved successfully!', 'wc-api-rate-limiter') . '</p></div>';
        });
    }
    
    /**
     * Check rate limit for WooCommerce API
     */
    public function check_rate_limit($request, $endpoint) {
        if (!$this->settings['enabled']) {
            return;
        }
        
        $client_ip = $this->get_client_ip();
        
        // Check if IP is whitelisted
        if (in_array($client_ip, $this->settings['whitelisted_ips'])) {
            return;
        }
        
        // Check if IP is blocked
        if (in_array($client_ip, $this->settings['blocked_ips'])) {
            $this->block_request($client_ip, 'IP blocked');
            return;
        }
        
        $api_type = 'wc_api';
        if (!$this->is_within_rate_limit($client_ip, $api_type)) {
            $this->block_request($client_ip, 'Rate limit exceeded');
            return;
        }
        
        $this->log_api_call($client_ip, $api_type, $endpoint);
    }
    
    /**
     * Initialize REST API rate limiting
     */
    public function init_rest_rate_limiting() {
        add_filter('rest_pre_dispatch', array($this, 'rest_rate_limit_check'), 10, 3);
    }
    
    /**
     * Check rate limit for REST API
     */
    public function rest_rate_limit_check($result, $server, $request) {
        if (!$this->settings['enabled']) {
            return $result;
        }
        
        $client_ip = $this->get_client_ip();
        
        // Check if IP is whitelisted
        if (in_array($client_ip, $this->settings['whitelisted_ips'])) {
            return $result;
        }
        
        // Check if IP is blocked
        if (in_array($client_ip, $this->settings['blocked_ips'])) {
            $this->block_request($client_ip, 'IP blocked');
            return new WP_Error('rate_limit_exceeded', __('IP address is blocked.', 'wc-api-rate-limiter'), array('status' => 403));
        }
        
        $api_type = 'rest_api';
        if (!$this->is_within_rate_limit($client_ip, $api_type)) {
            $this->block_request($client_ip, 'Rate limit exceeded');
            return new WP_Error('rate_limit_exceeded', __('Rate limit exceeded. Please try again later.', 'wc-api-rate-limiter'), array('status' => 429));
        }
        
        $this->log_api_call($client_ip, $api_type, $request->get_route());
        
        return $result;
    }
    
    /**
     * Check if request is within rate limit
     */
    private function is_within_rate_limit($client_ip, $api_type) {
        if (!isset($this->rate_limits[$api_type])) {
            return true;
        }
        
        $limits = $this->rate_limits[$api_type];
        $now = time();
        
        // Check burst limit (last 10 seconds)
        $burst_calls = $this->get_api_calls_count($client_ip, $api_type, $now - 10);
        if ($burst_calls >= $limits['burst_limit']) {
            return false;
        }
        
        // Check per-minute limit
        $minute_calls = $this->get_api_calls_count($client_ip, $api_type, $now - 60);
        if ($minute_calls >= $limits['requests_per_minute']) {
            return false;
        }
        
        // Check per-hour limit
        $hour_calls = $this->get_api_calls_count($client_ip, $api_type, $now - 3600);
        if ($hour_calls >= $limits['requests_per_hour']) {
            return false;
        }
        
        return true;
    }
    
    /**
     * Get API calls count for time period
     */
    private function get_api_calls_count($client_ip, $api_type, $since) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'wcarl_api_logs';
        
        $count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$table_name} 
             WHERE client_ip = %s 
             AND api_type = %s 
             AND timestamp >= %d",
            $client_ip,
            $api_type,
            $since
        ));
        
        return intval($count);
    }
    
    /**
     * Log API call
     */
    private function log_api_call($client_ip, $api_type, $endpoint) {
        if (!$this->settings['log_api_calls']) {
            return;
        }
        
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'wcarl_api_logs';
        
        $wpdb->insert(
            $table_name,
            array(
                'client_ip' => $client_ip,
                'api_type' => $api_type,
                'endpoint' => $endpoint,
                'timestamp' => time(),
                'user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : ''
            ),
            array('%s', '%s', '%s', '%d', '%s')
        );
    }
    
    /**
     * Block request
     */
    private function block_request($client_ip, $reason) {
        $this->log_api_call($client_ip, 'blocked', $reason);
        
        http_response_code(429);
        wp_die(
            __('Rate limit exceeded. Please try again later.', 'wc-api-rate-limiter'),
            __('Rate Limit Exceeded', 'wc-api-rate-limiter'),
            array('response' => 429)
        );
    }
    
    /**
     * Get client IP address
     */
    private function get_client_ip() {
        $ip_keys = array('HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR');
        
        foreach ($ip_keys as $key) {
            if (array_key_exists($key, $_SERVER) === true) {
                foreach (explode(',', $_SERVER[$key]) as $ip) {
                    $ip = trim($ip);
                    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                        return $ip;
                    }
                }
            }
        }
        
        return isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '0.0.0.0';
    }
    
    /**
     * Get API statistics
     */
    private function get_api_statistics() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'wcarl_api_logs';
        
        $stats = array();
        
        // Total calls in last 24 hours
        $stats['total_24h'] = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$table_name} WHERE timestamp >= %d",
            time() - 86400
        ));
        
        // Calls by API type
        $stats['by_type'] = $wpdb->get_results($wpdb->prepare(
            "SELECT api_type, COUNT(*) as count 
             FROM {$table_name} 
             WHERE timestamp >= %d 
             GROUP BY api_type",
            time() - 86400
        ), ARRAY_A);
        
        // Top IPs
        $stats['top_ips'] = $wpdb->get_results($wpdb->prepare(
            "SELECT client_ip, COUNT(*) as count 
             FROM {$table_name} 
             WHERE timestamp >= %d 
             GROUP BY client_ip 
             ORDER BY count DESC 
             LIMIT 10",
            time() - 86400
        ), ARRAY_A);
        
        return $stats;
    }
    
    /**
     * Test rate limit
     */
    public function test_rate_limit() {
        check_ajax_referer('wcarl_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_die(__('Insufficient permissions.', 'wc-api-rate-limiter'));
        }
        
        $client_ip = $this->get_client_ip();
        $api_type = sanitize_text_field($_POST['api_type']);
        
        $is_within_limit = $this->is_within_rate_limit($client_ip, $api_type);
        
        wp_send_json_success(array(
            'within_limit' => $is_within_limit,
            'client_ip' => $client_ip,
            'api_type' => $api_type
        ));
    }
    
    /**
     * Clear logs
     */
    public function clear_logs() {
        check_ajax_referer('wcarl_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_die(__('Insufficient permissions.', 'wc-api-rate-limiter'));
        }
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'wcarl_api_logs';
        
        $wpdb->query("TRUNCATE TABLE {$table_name}");
        
        wp_send_json_success(__('Logs cleared successfully.', 'wc-api-rate-limiter'));
    }
    
    /**
     * Admin scripts
     */
    public function admin_scripts($hook) {
        if (strpos($hook, 'wc-api-rate-limiter') === false) {
            return;
        }
        
        wp_enqueue_script(
            'wcarl-admin',
            WC_API_RATE_LIMITER_PLUGIN_URL . 'assets/admin-script.js',
            array('jquery'),
            WC_API_RATE_LIMITER_VERSION,
            true
        );
        
        wp_enqueue_style(
            'wcarl-admin',
            WC_API_RATE_LIMITER_PLUGIN_URL . 'assets/admin-style.css',
            array(),
            WC_API_RATE_LIMITER_VERSION
        );
        
        wp_localize_script('wcarl-admin', 'wcarl_admin', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wcarl_nonce'),
            'strings' => array(
                'testing' => __('Testing...', 'wc-api-rate-limiter'),
                'success' => __('Success!', 'wc-api-rate-limiter'),
                'error' => __('Error!', 'wc-api-rate-limiter')
            )
        ));
    }
    
    /**
     * Create database table
     */
    public function create_tables() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'wcarl_api_logs';
        
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            client_ip varchar(45) NOT NULL,
            api_type varchar(50) NOT NULL,
            endpoint text NOT NULL,
            timestamp int(11) NOT NULL,
            user_agent text,
            PRIMARY KEY (id),
            KEY client_ip (client_ip),
            KEY api_type (api_type),
            KEY timestamp (timestamp)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
    /**
     * Cleanup old logs
     */
    public function cleanup_logs() {
        if (!$this->settings['auto_cleanup_logs']) {
            return;
        }
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'wcarl_api_logs';
        
        $cleanup_days = isset($this->settings['cleanup_days']) ? $this->settings['cleanup_days'] : 7;
        $cutoff_time = time() - ($cleanup_days * 86400);
        
        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$table_name} WHERE timestamp < %d",
            $cutoff_time
        ));
    }
}

/**
 * Initialize plugin
 */
function wc_api_rate_limiter_init() {
    if (!class_exists('WooCommerce')) {
        add_action('admin_notices', function() {
            echo '<div class="notice notice-error"><p>' . 
                 __('WooCommerce API Rate Limiter requires WooCommerce to be installed and active.', 'wc-api-rate-limiter') . 
                 '</p></div>';
        });
        return;
    }
    
    WC_API_Rate_Limiter::get_instance();
}
add_action('plugins_loaded', 'wc_api_rate_limiter_init');

/**
 * Activation hook
 */
register_activation_hook(__FILE__, function() {
    $plugin = WC_API_Rate_Limiter::get_instance();
    $plugin->create_tables();
    
    // Schedule cleanup
    if (!wp_next_scheduled('wcarl_cleanup_logs')) {
        wp_schedule_event(time(), 'daily', 'wcarl_cleanup_logs');
    }
});

/**
 * Deactivation hook
 */
register_deactivation_hook(__FILE__, function() {
    wp_clear_scheduled_hook('wcarl_cleanup_logs');
});

/**
 * Cleanup hook
 */
add_action('wcarl_cleanup_logs', function() {
    $plugin = WC_API_Rate_Limiter::get_instance();
    $plugin->cleanup_logs();
});

