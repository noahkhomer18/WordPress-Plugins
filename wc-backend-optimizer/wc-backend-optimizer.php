<?php
/**
 * Plugin Name: WooCommerce Backend Optimizer
 * Plugin URI: https://github.com/your-repo/wc-backend-optimizer
 * Description: Optimize WooCommerce backend performance by reducing database queries, optimizing admin pages, and improving overall responsiveness.
 * Version: 1.0.0
 * Author: Your Name
 * License: GPL v2 or later
 * Text Domain: wc-backend-optimizer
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
define('WC_BACKEND_OPTIMIZER_VERSION', '1.0.0');
define('WC_BACKEND_OPTIMIZER_PLUGIN_FILE', __FILE__);
define('WC_BACKEND_OPTIMIZER_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('WC_BACKEND_OPTIMIZER_PLUGIN_URL', plugin_dir_url(__FILE__));

/**
 * Main WooCommerce Backend Optimizer Class
 */
class WC_Backend_Optimizer {
    
    private static $instance = null;
    private $settings = array();
    private $query_cache = array();
    private $performance_stats = array();
    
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
        add_action('admin_enqueue_scripts', array($this, 'admin_scripts'));
        
        // Performance optimizations
        add_action('admin_init', array($this, 'init_optimizations'));
        
        // AJAX handlers
        add_action('wp_ajax_wcbo_clear_cache', array($this, 'clear_cache'));
        add_action('wp_ajax_wcbo_get_stats', array($this, 'get_performance_stats'));
        add_action('wp_ajax_wcbo_optimize_database', array($this, 'optimize_database'));
        
        // Load default settings
        $this->load_default_settings();
    }
    
    /**
     * Initialize plugin
     */
    public function init() {
        // Load text domain
        load_plugin_textdomain('wc-backend-optimizer', false, dirname(plugin_basename(__FILE__)) . '/languages');
        
        // Load settings
        $this->load_settings();
    }
    
    /**
     * Load default settings
     */
    private function load_default_settings() {
        $defaults = array(
            'enabled' => true,
            'optimizations' => array(
                'disable_heartbeat' => false,
                'limit_post_revisions' => true,
                'optimize_queries' => true,
                'cache_queries' => true,
                'lazy_load_meta' => true,
                'disable_unused_features' => true,
                'optimize_admin_menus' => true,
                'compress_responses' => true,
                'minify_admin_css' => true,
                'minify_admin_js' => true
            ),
            'query_cache_duration' => 300, // 5 minutes
            'max_revisions' => 3,
            'heartbeat_frequency' => 60, // 1 minute
            'lazy_load_threshold' => 100,
            'performance_monitoring' => true,
            'auto_optimize' => true,
            'optimization_schedule' => 'daily'
        );
        
        if (!get_option('wcbo_settings')) {
            update_option('wcbo_settings', $defaults);
        }
    }
    
    /**
     * Load settings
     */
    private function load_settings() {
        $this->settings = get_option('wcbo_settings', array());
    }
    
    /**
     * Initialize optimizations
     */
    public function init_optimizations() {
        if (!$this->settings['enabled']) {
            return;
        }
        
        $optimizations = $this->settings['optimizations'];
        
        // Disable WordPress heartbeat
        if ($optimizations['disable_heartbeat']) {
            add_action('init', array($this, 'disable_heartbeat'));
        } else {
            add_action('init', array($this, 'optimize_heartbeat'));
        }
        
        // Limit post revisions
        if ($optimizations['limit_post_revisions']) {
            add_filter('wp_revisions_to_keep', array($this, 'limit_post_revisions'));
        }
        
        // Optimize database queries
        if ($optimizations['optimize_queries']) {
            add_action('pre_get_posts', array($this, 'optimize_queries'));
            add_filter('posts_where', array($this, 'optimize_where_clauses'));
            add_filter('posts_orderby', array($this, 'optimize_orderby_clauses'));
        }
        
        // Cache queries
        if ($optimizations['cache_queries']) {
            add_action('wp_loaded', array($this, 'init_query_cache'));
        }
        
        // Lazy load meta data
        if ($optimizations['lazy_load_meta']) {
            add_action('admin_init', array($this, 'init_lazy_loading'));
        }
        
        // Disable unused features
        if ($optimizations['disable_unused_features']) {
            add_action('init', array($this, 'disable_unused_features'));
        }
        
        // Optimize admin menus
        if ($optimizations['optimize_admin_menus']) {
            add_action('admin_menu', array($this, 'optimize_admin_menus'), 999);
        }
        
        // Compress responses
        if ($optimizations['compress_responses']) {
            add_action('init', array($this, 'init_response_compression'));
        }
        
        // Minify admin CSS/JS
        if ($optimizations['minify_admin_css'] || $optimizations['minify_admin_js']) {
            add_action('admin_enqueue_scripts', array($this, 'minify_admin_assets'), 999);
        }
        
        // Performance monitoring
        if ($this->settings['performance_monitoring']) {
            add_action('admin_footer', array($this, 'track_performance'));
        }
    }
    
    /**
     * Disable WordPress heartbeat
     */
    public function disable_heartbeat() {
        wp_deregister_script('heartbeat');
    }
    
    /**
     * Optimize heartbeat frequency
     */
    public function optimize_heartbeat() {
        $frequency = isset($this->settings['heartbeat_frequency']) ? $this->settings['heartbeat_frequency'] : 60;
        
        add_action('wp_enqueue_scripts', function() use ($frequency) {
            wp_localize_script('heartbeat', 'heartbeatSettings', array(
                'interval' => $frequency
            ));
        });
    }
    
    /**
     * Limit post revisions
     */
    public function limit_post_revisions($num, $post) {
        return isset($this->settings['max_revisions']) ? $this->settings['max_revisions'] : 3;
    }
    
    /**
     * Optimize database queries
     */
    public function optimize_queries($query) {
        if (is_admin() && !wp_doing_ajax()) {
            // Add query optimization logic
            $query->set('no_found_rows', true);
            $query->set('update_post_meta_cache', false);
            $query->set('update_post_term_cache', false);
        }
    }
    
    /**
     * Optimize WHERE clauses
     */
    public function optimize_where_clauses($where) {
        if (is_admin()) {
            // Remove unnecessary WHERE conditions
            $where = preg_replace('/AND\s+post_status\s*=\s*[\'"]inherit[\'"]/', '', $where);
        }
        return $where;
    }
    
    /**
     * Optimize ORDER BY clauses
     */
    public function optimize_orderby_clauses($orderby) {
        if (is_admin()) {
            // Optimize ORDER BY for better performance
            $orderby = str_replace('post_date DESC', 'ID DESC', $orderby);
        }
        return $orderby;
    }
    
    /**
     * Initialize query cache
     */
    public function init_query_cache() {
        add_filter('posts_results', array($this, 'cache_query_results'), 10, 2);
        add_filter('posts_request', array($this, 'check_query_cache'), 10, 2);
    }
    
    /**
     * Check query cache
     */
    public function check_query_cache($sql, $query) {
        if (!is_admin() || wp_doing_ajax()) {
            return $sql;
        }
        
        $cache_key = md5($sql);
        $cache_duration = isset($this->settings['query_cache_duration']) ? $this->settings['query_cache_duration'] : 300;
        
        if (isset($this->query_cache[$cache_key])) {
            $cached_data = $this->query_cache[$cache_key];
            if (time() - $cached_data['timestamp'] < $cache_duration) {
                // Return cached results
                add_filter('posts_results', function($posts) use ($cached_data) {
                    return $cached_data['results'];
                });
                return $sql;
            }
        }
        
        return $sql;
    }
    
    /**
     * Cache query results
     */
    public function cache_query_results($posts, $query) {
        if (!is_admin() || wp_doing_ajax()) {
            return $posts;
        }
        
        $sql = $query->request;
        $cache_key = md5($sql);
        
        $this->query_cache[$cache_key] = array(
            'results' => $posts,
            'timestamp' => time()
        );
        
        return $posts;
    }
    
    /**
     * Initialize lazy loading
     */
    public function init_lazy_loading() {
        add_action('admin_enqueue_scripts', array($this, 'enqueue_lazy_loading_scripts'));
        add_action('wp_ajax_wcbo_load_meta', array($this, 'load_meta_data'));
    }
    
    /**
     * Enqueue lazy loading scripts
     */
    public function enqueue_lazy_loading_scripts() {
        wp_enqueue_script(
            'wcbo-lazy-loading',
            WC_BACKEND_OPTIMIZER_PLUGIN_URL . 'assets/lazy-loading.js',
            array('jquery'),
            WC_BACKEND_OPTIMIZER_VERSION,
            true
        );
        
        wp_localize_script('wcbo-lazy-loading', 'wcbo_lazy', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wcbo_lazy_nonce'),
            'threshold' => isset($this->settings['lazy_load_threshold']) ? $this->settings['lazy_load_threshold'] : 100
        ));
    }
    
    /**
     * Load meta data via AJAX
     */
    public function load_meta_data() {
        check_ajax_referer('wcbo_lazy_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_die(__('Insufficient permissions.', 'wc-backend-optimizer'));
        }
        
        $post_id = intval($_POST['post_id']);
        $meta_key = sanitize_text_field($_POST['meta_key']);
        
        $meta_value = get_post_meta($post_id, $meta_key, true);
        
        wp_send_json_success(array(
            'meta_value' => $meta_value,
            'post_id' => $post_id,
            'meta_key' => $meta_key
        ));
    }
    
    /**
     * Disable unused features
     */
    public function disable_unused_features() {
        // Disable unnecessary admin features
        remove_action('admin_head', 'wp_generator');
        remove_action('admin_head', 'wlwmanifest_link');
        remove_action('admin_head', 'rsd_link');
        remove_action('admin_head', 'wp_shortlink_wp_head');
        
        // Disable emoji scripts
        remove_action('wp_head', 'print_emoji_detection_script', 7);
        remove_action('admin_print_scripts', 'print_emoji_detection_script');
        remove_action('wp_print_styles', 'print_emoji_styles');
        remove_action('admin_print_styles', 'print_emoji_styles');
        
        // Disable XML-RPC
        add_filter('xmlrpc_enabled', '__return_false');
        
        // Disable REST API for non-authenticated users
        add_filter('rest_authentication_errors', function($result) {
            if (!is_user_logged_in()) {
                return new WP_Error('rest_not_logged_in', __('You are not currently logged in.', 'wc-backend-optimizer'), array('status' => 401));
            }
            return $result;
        });
    }
    
    /**
     * Optimize admin menus
     */
    public function optimize_admin_menus() {
        // Remove unnecessary menu items
        remove_submenu_page('themes.php', 'theme-editor.php');
        remove_submenu_page('plugins.php', 'plugin-editor.php');
        
        // Optimize WooCommerce menus
        if (class_exists('WooCommerce')) {
            // Remove unnecessary WC menu items for non-admin users
            if (!current_user_can('manage_options')) {
                remove_submenu_page('woocommerce', 'wc-status');
                remove_submenu_page('woocommerce', 'wc-settings');
            }
        }
    }
    
    /**
     * Initialize response compression
     */
    public function init_response_compression() {
        if (!ob_get_level()) {
            ob_start('ob_gzhandler');
        }
    }
    
    /**
     * Minify admin assets
     */
    public function minify_admin_assets() {
        if ($this->settings['optimizations']['minify_admin_css']) {
            add_action('admin_head', array($this, 'minify_css'));
        }
        
        if ($this->settings['optimizations']['minify_admin_js']) {
            add_action('admin_footer', array($this, 'minify_js'));
        }
    }
    
    /**
     * Minify CSS
     */
    public function minify_css() {
        ob_start(array($this, 'minify_css_output'));
    }
    
    /**
     * Minify CSS output
     */
    public function minify_css_output($buffer) {
        // Remove comments
        $buffer = preg_replace('!/\*[^*]*\*+([^/][^*]*\*+)*/!', '', $buffer);
        
        // Remove unnecessary whitespace
        $buffer = str_replace(array("\r\n", "\r", "\n", "\t"), '', $buffer);
        $buffer = preg_replace('/\s+/', ' ', $buffer);
        
        return $buffer;
    }
    
    /**
     * Minify JS
     */
    public function minify_js() {
        ob_start(array($this, 'minify_js_output'));
    }
    
    /**
     * Minify JS output
     */
    public function minify_js_output($buffer) {
        // Remove comments
        $buffer = preg_replace('!/\*[^*]*\*+([^/][^*]*\*+)*/!', '', $buffer);
        $buffer = preg_replace('!//.*$!m', '', $buffer);
        
        // Remove unnecessary whitespace
        $buffer = str_replace(array("\r\n", "\r", "\n", "\t"), '', $buffer);
        $buffer = preg_replace('/\s+/', ' ', $buffer);
        
        return $buffer;
    }
    
    /**
     * Track performance
     */
    public function track_performance() {
        $start_time = microtime(true);
        $memory_usage = memory_get_usage(true);
        
        $this->performance_stats = array(
            'load_time' => microtime(true) - $start_time,
            'memory_usage' => $memory_usage,
            'queries_count' => get_num_queries(),
            'timestamp' => time()
        );
        
        // Store stats for analysis
        $stats = get_option('wcbo_performance_stats', array());
        $stats[] = $this->performance_stats;
        
        // Keep only last 100 entries
        if (count($stats) > 100) {
            $stats = array_slice($stats, -100);
        }
        
        update_option('wcbo_performance_stats', $stats);
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_submenu_page(
            'woocommerce',
            __('Backend Optimizer', 'wc-backend-optimizer'),
            __('Backend Optimizer', 'wc-backend-optimizer'),
            'manage_woocommerce',
            'wc-backend-optimizer',
            array($this, 'admin_page')
        );
    }
    
    /**
     * Admin page
     */
    public function admin_page() {
        if (isset($_POST['submit']) && wp_verify_nonce($_POST['wcbo_nonce'], 'wcbo_settings')) {
            $this->save_settings();
        }
        
        $settings = $this->settings;
        $performance_stats = $this->get_performance_stats_data();
        
        include WC_BACKEND_OPTIMIZER_PLUGIN_DIR . 'templates/admin-page.php';
    }
    
    /**
     * Save settings
     */
    private function save_settings() {
        $settings = array(
            'enabled' => isset($_POST['enabled']) ? (bool) $_POST['enabled'] : false,
            'optimizations' => array(
                'disable_heartbeat' => isset($_POST['disable_heartbeat']) ? (bool) $_POST['disable_heartbeat'] : false,
                'limit_post_revisions' => isset($_POST['limit_post_revisions']) ? (bool) $_POST['limit_post_revisions'] : false,
                'optimize_queries' => isset($_POST['optimize_queries']) ? (bool) $_POST['optimize_queries'] : false,
                'cache_queries' => isset($_POST['cache_queries']) ? (bool) $_POST['cache_queries'] : false,
                'lazy_load_meta' => isset($_POST['lazy_load_meta']) ? (bool) $_POST['lazy_load_meta'] : false,
                'disable_unused_features' => isset($_POST['disable_unused_features']) ? (bool) $_POST['disable_unused_features'] : false,
                'optimize_admin_menus' => isset($_POST['optimize_admin_menus']) ? (bool) $_POST['optimize_admin_menus'] : false,
                'compress_responses' => isset($_POST['compress_responses']) ? (bool) $_POST['compress_responses'] : false,
                'minify_admin_css' => isset($_POST['minify_admin_css']) ? (bool) $_POST['minify_admin_css'] : false,
                'minify_admin_js' => isset($_POST['minify_admin_js']) ? (bool) $_POST['minify_admin_js'] : false
            ),
            'query_cache_duration' => intval($_POST['query_cache_duration']),
            'max_revisions' => intval($_POST['max_revisions']),
            'heartbeat_frequency' => intval($_POST['heartbeat_frequency']),
            'lazy_load_threshold' => intval($_POST['lazy_load_threshold']),
            'performance_monitoring' => isset($_POST['performance_monitoring']) ? (bool) $_POST['performance_monitoring'] : false,
            'auto_optimize' => isset($_POST['auto_optimize']) ? (bool) $_POST['auto_optimize'] : false,
            'optimization_schedule' => sanitize_text_field($_POST['optimization_schedule'])
        );
        
        update_option('wcbo_settings', $settings);
        $this->settings = $settings;
        
        add_action('admin_notices', function() {
            echo '<div class="notice notice-success"><p>' . __('Settings saved successfully!', 'wc-backend-optimizer') . '</p></div>';
        });
    }
    
    /**
     * Get performance stats data
     */
    private function get_performance_stats_data() {
        $stats = get_option('wcbo_performance_stats', array());
        
        if (empty($stats)) {
            return array(
                'avg_load_time' => 0,
                'avg_memory_usage' => 0,
                'avg_queries' => 0,
                'total_measurements' => 0
            );
        }
        
        $load_times = array_column($stats, 'load_time');
        $memory_usages = array_column($stats, 'memory_usage');
        $queries_counts = array_column($stats, 'queries_count');
        
        return array(
            'avg_load_time' => round(array_sum($load_times) / count($load_times), 4),
            'avg_memory_usage' => round(array_sum($memory_usages) / count($memory_usages) / 1024 / 1024, 2),
            'avg_queries' => round(array_sum($queries_counts) / count($queries_counts)),
            'total_measurements' => count($stats)
        );
    }
    
    /**
     * Clear cache
     */
    public function clear_cache() {
        check_ajax_referer('wcbo_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_die(__('Insufficient permissions.', 'wc-backend-optimizer'));
        }
        
        // Clear query cache
        $this->query_cache = array();
        
        // Clear WordPress caches
        wp_cache_flush();
        
        // Clear object cache
        if (function_exists('wp_cache_flush_group')) {
            wp_cache_flush_group('wcbo');
        }
        
        wp_send_json_success(__('Cache cleared successfully.', 'wc-backend-optimizer'));
    }
    
    /**
     * Get performance stats
     */
    public function get_performance_stats() {
        check_ajax_referer('wcbo_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_die(__('Insufficient permissions.', 'wc-backend-optimizer'));
        }
        
        $stats = $this->get_performance_stats_data();
        
        wp_send_json_success($stats);
    }
    
    /**
     * Optimize database
     */
    public function optimize_database() {
        check_ajax_referer('wcbo_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_die(__('Insufficient permissions.', 'wc-backend-optimizer'));
        }
        
        global $wpdb;
        
        // Optimize database tables
        $tables = $wpdb->get_results("SHOW TABLES", ARRAY_N);
        $optimized = 0;
        
        foreach ($tables as $table) {
            $table_name = $table[0];
            $wpdb->query("OPTIMIZE TABLE `{$table_name}`");
            $optimized++;
        }
        
        wp_send_json_success(array(
            'message' => sprintf(__('Optimized %d database tables.', 'wc-backend-optimizer'), $optimized),
            'tables_optimized' => $optimized
        ));
    }
    
    /**
     * Admin scripts
     */
    public function admin_scripts($hook) {
        if (strpos($hook, 'wc-backend-optimizer') === false) {
            return;
        }
        
        wp_enqueue_script(
            'wcbo-admin',
            WC_BACKEND_OPTIMIZER_PLUGIN_URL . 'assets/admin-script.js',
            array('jquery'),
            WC_BACKEND_OPTIMIZER_VERSION,
            true
        );
        
        wp_enqueue_style(
            'wcbo-admin',
            WC_BACKEND_OPTIMIZER_PLUGIN_URL . 'assets/admin-style.css',
            array(),
            WC_BACKEND_OPTIMIZER_VERSION
        );
        
        wp_localize_script('wcbo-admin', 'wcbo_admin', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wcbo_nonce'),
            'strings' => array(
                'optimizing' => __('Optimizing...', 'wc-backend-optimizer'),
                'success' => __('Success!', 'wc-backend-optimizer'),
                'error' => __('Error!', 'wc-backend-optimizer'),
                'confirm_optimize' => __('Are you sure you want to optimize the database? This may take a few minutes.', 'wc-backend-optimizer')
            )
        ));
    }
}

/**
 * Initialize plugin
 */
function wc_backend_optimizer_init() {
    if (!class_exists('WooCommerce')) {
        add_action('admin_notices', function() {
            echo '<div class="notice notice-error"><p>' . 
                 __('WooCommerce Backend Optimizer requires WooCommerce to be installed and active.', 'wc-backend-optimizer') . 
                 '</p></div>';
        });
        return;
    }
    
    WC_Backend_Optimizer::get_instance();
}
add_action('plugins_loaded', 'wc_backend_optimizer_init');

/**
 * Activation hook
 */
register_activation_hook(__FILE__, function() {
    // Schedule automatic optimization
    if (!wp_next_scheduled('wcbo_auto_optimize')) {
        wp_schedule_event(time(), 'daily', 'wcbo_auto_optimize');
    }
});

/**
 * Deactivation hook
 */
register_deactivation_hook(__FILE__, function() {
    wp_clear_scheduled_hook('wcbo_auto_optimize');
});

/**
 * Auto optimization hook
 */
add_action('wcbo_auto_optimize', function() {
    $plugin = WC_Backend_Optimizer::get_instance();
    if ($plugin->settings['auto_optimize']) {
        // Run automatic optimizations
        wp_cache_flush();
    }
});

