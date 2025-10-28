<?php
/**
 * Plugin Name: WooCommerce Query Optimizer
 * Plugin URI: https://github.com/your-repo/wc-query-optimizer
 * Description: Advanced database query optimization for WooCommerce to reduce query count, improve performance, and minimize server load.
 * Version: 1.0.0
 * Author: Your Name
 * License: GPL v2 or later
 * Text Domain: wc-query-optimizer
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
define('WC_QUERY_OPTIMIZER_VERSION', '1.0.0');
define('WC_QUERY_OPTIMIZER_PLUGIN_FILE', __FILE__);
define('WC_QUERY_OPTIMIZER_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('WC_QUERY_OPTIMIZER_PLUGIN_URL', plugin_dir_url(__FILE__));

/**
 * Main WooCommerce Query Optimizer Class
 */
class WC_Query_Optimizer {
    
    private static $instance = null;
    private $settings = array();
    private $query_cache = array();
    private $query_stats = array();
    private $optimized_queries = 0;
    private $original_queries = 0;
    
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
        
        // Query optimization hooks
        add_action('wp_loaded', array($this, 'init_query_optimization'));
        
        // AJAX handlers
        add_action('wp_ajax_wcqo_clear_cache', array($this, 'clear_query_cache'));
        add_action('wp_ajax_wcqo_get_stats', array($this, 'get_query_stats'));
        add_action('wp_ajax_wcqo_analyze_queries', array($this, 'analyze_queries'));
        add_action('wp_ajax_wcqo_optimize_table', array($this, 'optimize_table'));
        
        // Load default settings
        $this->load_default_settings();
    }
    
    /**
     * Initialize plugin
     */
    public function init() {
        // Load text domain
        load_plugin_textdomain('wc-query-optimizer', false, dirname(plugin_basename(__FILE__)) . '/languages');
        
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
                'optimize_product_queries' => true,
                'optimize_order_queries' => true,
                'optimize_customer_queries' => true,
                'optimize_meta_queries' => true,
                'optimize_taxonomy_queries' => true,
                'optimize_search_queries' => true,
                'optimize_admin_queries' => true,
                'cache_frequent_queries' => true,
                'batch_meta_updates' => true,
                'optimize_joins' => true
            ),
            'cache_settings' => array(
                'cache_duration' => 300, // 5 minutes
                'max_cache_size' => 1000, // Maximum cached queries
                'cache_admin_queries' => false,
                'cache_frontend_queries' => true
            ),
            'query_limits' => array(
                'max_queries_per_page' => 50,
                'slow_query_threshold' => 0.1, // 100ms
                'enable_query_logging' => true,
                'log_slow_queries' => true
            ),
            'performance_monitoring' => true,
            'auto_optimize' => true,
            'optimization_schedule' => 'daily'
        );
        
        if (!get_option('wcqo_settings')) {
            update_option('wcqo_settings', $defaults);
        }
    }
    
    /**
     * Load settings
     */
    private function load_settings() {
        $this->settings = get_option('wcqo_settings', array());
    }
    
    /**
     * Initialize query optimization
     */
    public function init_query_optimization() {
        if (!$this->settings['enabled']) {
            return;
        }
        
        $optimizations = $this->settings['optimizations'];
        
        // Optimize WooCommerce product queries
        if ($optimizations['optimize_product_queries']) {
            add_action('pre_get_posts', array($this, 'optimize_product_queries'));
            add_filter('woocommerce_product_query', array($this, 'optimize_wc_product_query'));
        }
        
        // Optimize order queries
        if ($optimizations['optimize_order_queries']) {
            add_filter('woocommerce_order_query', array($this, 'optimize_order_query'));
            add_action('pre_get_posts', array($this, 'optimize_order_list_queries'));
        }
        
        // Optimize customer queries
        if ($optimizations['optimize_customer_queries']) {
            add_filter('woocommerce_customer_query', array($this, 'optimize_customer_query'));
        }
        
        // Optimize meta queries
        if ($optimizations['optimize_meta_queries']) {
            add_filter('get_post_metadata', array($this, 'optimize_meta_queries'), 10, 4);
            add_action('wp_loaded', array($this, 'init_meta_query_batching'));
        }
        
        // Optimize taxonomy queries
        if ($optimizations['optimize_taxonomy_queries']) {
            add_filter('get_terms', array($this, 'optimize_taxonomy_queries'), 10, 4);
            add_filter('wp_get_object_terms', array($this, 'optimize_object_terms'));
        }
        
        // Optimize search queries
        if ($optimizations['optimize_search_queries']) {
            add_filter('posts_search', array($this, 'optimize_search_queries'), 10, 2);
        }
        
        // Optimize admin queries
        if ($optimizations['optimize_admin_queries']) {
            add_action('admin_init', array($this, 'optimize_admin_queries'));
        }
        
        // Cache frequent queries
        if ($optimizations['cache_frequent_queries']) {
            add_filter('posts_results', array($this, 'cache_query_results'), 10, 2);
            add_filter('posts_request', array($this, 'check_query_cache'), 10, 2);
        }
        
        // Optimize joins
        if ($optimizations['optimize_joins']) {
            add_filter('posts_join', array($this, 'optimize_joins'), 10, 2);
        }
        
        // Query monitoring
        if ($this->settings['performance_monitoring']) {
            add_action('wp_footer', array($this, 'track_query_performance'));
            add_action('admin_footer', array($this, 'track_query_performance'));
        }
    }
    
    /**
     * Optimize WooCommerce product queries
     */
    public function optimize_product_queries($query) {
        if (!is_woocommerce() && !is_shop() && !is_product_category() && !is_product_tag()) {
            return;
        }
        
        // Optimize product queries
        $query->set('no_found_rows', true);
        $query->set('update_post_meta_cache', false);
        $query->set('update_post_term_cache', false);
        
        // Add custom meta query optimization
        $meta_query = $query->get('meta_query');
        if (is_array($meta_query)) {
            $meta_query = $this->optimize_meta_query($meta_query);
            $query->set('meta_query', $meta_query);
        }
        
        $this->optimized_queries++;
    }
    
    /**
     * Optimize WooCommerce product query
     */
    public function optimize_wc_product_query($query) {
        // Optimize WooCommerce specific product queries
        $query->set('suppress_filters', false);
        $query->set('cache_results', true);
        
        return $query;
    }
    
    /**
     * Optimize order queries
     */
    public function optimize_order_query($query) {
        // Optimize order-related queries
        $query->set('no_found_rows', true);
        $query->set('update_post_meta_cache', false);
        
        return $query;
    }
    
    /**
     * Optimize order list queries
     */
    public function optimize_order_list_queries($query) {
        if (is_admin() && isset($_GET['post_type']) && $_GET['post_type'] === 'shop_order') {
            $query->set('no_found_rows', true);
            $query->set('update_post_meta_cache', false);
            $query->set('update_post_term_cache', false);
        }
    }
    
    /**
     * Optimize customer queries
     */
    public function optimize_customer_query($query) {
        // Optimize customer-related queries
        $query->set('no_found_rows', true);
        $query->set('update_post_meta_cache', false);
        
        return $query;
    }
    
    /**
     * Optimize meta queries
     */
    public function optimize_meta_queries($value, $post_id, $meta_key, $single) {
        // Implement meta query optimization
        static $meta_cache = array();
        
        $cache_key = $post_id . '_' . $meta_key . '_' . ($single ? 'single' : 'multi');
        
        if (isset($meta_cache[$cache_key])) {
            return $meta_cache[$cache_key];
        }
        
        // Store in cache for this request
        $meta_cache[$cache_key] = $value;
        
        return $value;
    }
    
    /**
     * Initialize meta query batching
     */
    public function init_meta_query_batching() {
        if ($this->settings['optimizations']['batch_meta_updates']) {
            add_action('wp_ajax_wcqo_batch_meta_update', array($this, 'batch_meta_update'));
        }
    }
    
    /**
     * Optimize taxonomy queries
     */
    public function optimize_taxonomy_queries($terms, $taxonomies, $args, $term_query) {
        // Optimize taxonomy queries
        if (isset($args['hide_empty']) && $args['hide_empty']) {
            // Use more efficient empty check
            $args['count'] = true;
        }
        
        return $terms;
    }
    
    /**
     * Optimize object terms
     */
    public function optimize_object_terms($terms, $object_ids, $taxonomies, $args) {
        // Optimize object term queries
        if (is_array($object_ids) && count($object_ids) > 10) {
            // Batch process large object term queries
            $terms = $this->batch_object_terms($object_ids, $taxonomies, $args);
        }
        
        return $terms;
    }
    
    /**
     * Batch object terms
     */
    private function batch_object_terms($object_ids, $taxonomies, $args) {
        // Implement batching for large object term queries
        $batches = array_chunk($object_ids, 50);
        $all_terms = array();
        
        foreach ($batches as $batch) {
            $terms = wp_get_object_terms($batch, $taxonomies, $args);
            if (!is_wp_error($terms)) {
                $all_terms = array_merge($all_terms, $terms);
            }
        }
        
        return $all_terms;
    }
    
    /**
     * Optimize search queries
     */
    public function optimize_search_queries($search, $query) {
        if (empty($search)) {
            return $search;
        }
        
        // Optimize search queries
        $search = $this->optimize_search_terms($search);
        
        return $search;
    }
    
    /**
     * Optimize search terms
     */
    private function optimize_search_terms($search) {
        // Remove unnecessary search terms
        $search = preg_replace('/\b(the|and|or|but|in|on|at|to|for|of|with|by)\b/i', '', $search);
        $search = preg_replace('/\s+/', ' ', trim($search));
        
        return $search;
    }
    
    /**
     * Optimize admin queries
     */
    public function optimize_admin_queries() {
        // Optimize admin-specific queries
        add_filter('posts_where', array($this, 'optimize_admin_where'), 10, 2);
        add_filter('posts_orderby', array($this, 'optimize_admin_orderby'), 10, 2);
    }
    
    /**
     * Optimize admin WHERE clauses
     */
    public function optimize_admin_where($where, $query) {
        if (!is_admin()) {
            return $where;
        }
        
        // Optimize admin WHERE clauses
        $where = preg_replace('/AND\s+post_status\s*=\s*[\'"]inherit[\'"]/', '', $where);
        $where = preg_replace('/AND\s+post_type\s*=\s*[\'"]attachment[\'"]/', '', $where);
        
        return $where;
    }
    
    /**
     * Optimize admin ORDER BY clauses
     */
    public function optimize_admin_orderby($orderby, $query) {
        if (!is_admin()) {
            return $orderby;
        }
        
        // Optimize admin ORDER BY clauses
        $orderby = str_replace('post_date DESC', 'ID DESC', $orderby);
        
        return $orderby;
    }
    
    /**
     * Check query cache
     */
    public function check_query_cache($sql, $query) {
        if (!$this->settings['optimizations']['cache_frequent_queries']) {
            return $sql;
        }
        
        $cache_key = md5($sql);
        $cache_duration = $this->settings['cache_settings']['cache_duration'];
        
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
        if (!$this->settings['optimizations']['cache_frequent_queries']) {
            return $posts;
        }
        
        $sql = $query->request;
        $cache_key = md5($sql);
        
        $this->query_cache[$cache_key] = array(
            'results' => $posts,
            'timestamp' => time()
        );
        
        // Limit cache size
        $max_cache_size = $this->settings['cache_settings']['max_cache_size'];
        if (count($this->query_cache) > $max_cache_size) {
            $this->query_cache = array_slice($this->query_cache, -$max_cache_size, null, true);
        }
        
        return $posts;
    }
    
    /**
     * Optimize joins
     */
    public function optimize_joins($join, $query) {
        // Optimize JOIN clauses
        $join = preg_replace('/\s+INNER\s+JOIN\s+wp_posts\s+AS\s+p\d+\s+ON\s+p\d+\.post_parent\s*=\s*p\d+\.ID/', '', $join);
        
        return $join;
    }
    
    /**
     * Optimize meta query
     */
    private function optimize_meta_query($meta_query) {
        // Optimize meta query structure
        if (is_array($meta_query)) {
            foreach ($meta_query as $key => $query) {
                if (isset($query['key']) && isset($query['value'])) {
                    // Optimize specific meta queries
                    if ($query['key'] === '_stock_status' && $query['value'] === 'instock') {
                        // Use more efficient stock status check
                        $meta_query[$key]['compare'] = 'EXISTS';
                        unset($meta_query[$key]['value']);
                    }
                }
            }
        }
        
        return $meta_query;
    }
    
    /**
     * Track query performance
     */
    public function track_query_performance() {
        global $wpdb;
        
        $this->original_queries = get_num_queries();
        $query_time = timer_stop(0, 3);
        
        $this->query_stats = array(
            'total_queries' => $this->original_queries,
            'optimized_queries' => $this->optimized_queries,
            'query_time' => $query_time,
            'cache_hits' => count($this->query_cache),
            'timestamp' => time()
        );
        
        // Store stats for analysis
        $stats = get_option('wcqo_query_stats', array());
        $stats[] = $this->query_stats;
        
        // Keep only last 100 entries
        if (count($stats) > 100) {
            $stats = array_slice($stats, -100);
        }
        
        update_option('wcqo_query_stats', $stats);
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_submenu_page(
            'woocommerce',
            __('Query Optimizer', 'wc-query-optimizer'),
            __('Query Optimizer', 'wc-query-optimizer'),
            'manage_woocommerce',
            'wc-query-optimizer',
            array($this, 'admin_page')
        );
    }
    
    /**
     * Admin page
     */
    public function admin_page() {
        if (isset($_POST['submit']) && wp_verify_nonce($_POST['wcqo_nonce'], 'wcqo_settings')) {
            $this->save_settings();
        }
        
        $settings = $this->settings;
        $query_stats = $this->get_query_stats_data();
        $table_stats = $this->get_table_stats();
        
        include WC_QUERY_OPTIMIZER_PLUGIN_DIR . 'templates/admin-page.php';
    }
    
    /**
     * Save settings
     */
    private function save_settings() {
        $settings = array(
            'enabled' => isset($_POST['enabled']) ? (bool) $_POST['enabled'] : false,
            'optimizations' => array(
                'optimize_product_queries' => isset($_POST['optimize_product_queries']) ? (bool) $_POST['optimize_product_queries'] : false,
                'optimize_order_queries' => isset($_POST['optimize_order_queries']) ? (bool) $_POST['optimize_order_queries'] : false,
                'optimize_customer_queries' => isset($_POST['optimize_customer_queries']) ? (bool) $_POST['optimize_customer_queries'] : false,
                'optimize_meta_queries' => isset($_POST['optimize_meta_queries']) ? (bool) $_POST['optimize_meta_queries'] : false,
                'optimize_taxonomy_queries' => isset($_POST['optimize_taxonomy_queries']) ? (bool) $_POST['optimize_taxonomy_queries'] : false,
                'optimize_search_queries' => isset($_POST['optimize_search_queries']) ? (bool) $_POST['optimize_search_queries'] : false,
                'optimize_admin_queries' => isset($_POST['optimize_admin_queries']) ? (bool) $_POST['optimize_admin_queries'] : false,
                'cache_frequent_queries' => isset($_POST['cache_frequent_queries']) ? (bool) $_POST['cache_frequent_queries'] : false,
                'batch_meta_updates' => isset($_POST['batch_meta_updates']) ? (bool) $_POST['batch_meta_updates'] : false,
                'optimize_joins' => isset($_POST['optimize_joins']) ? (bool) $_POST['optimize_joins'] : false
            ),
            'cache_settings' => array(
                'cache_duration' => intval($_POST['cache_duration']),
                'max_cache_size' => intval($_POST['max_cache_size']),
                'cache_admin_queries' => isset($_POST['cache_admin_queries']) ? (bool) $_POST['cache_admin_queries'] : false,
                'cache_frontend_queries' => isset($_POST['cache_frontend_queries']) ? (bool) $_POST['cache_frontend_queries'] : false
            ),
            'query_limits' => array(
                'max_queries_per_page' => intval($_POST['max_queries_per_page']),
                'slow_query_threshold' => floatval($_POST['slow_query_threshold']),
                'enable_query_logging' => isset($_POST['enable_query_logging']) ? (bool) $_POST['enable_query_logging'] : false,
                'log_slow_queries' => isset($_POST['log_slow_queries']) ? (bool) $_POST['log_slow_queries'] : false
            ),
            'performance_monitoring' => isset($_POST['performance_monitoring']) ? (bool) $_POST['performance_monitoring'] : false,
            'auto_optimize' => isset($_POST['auto_optimize']) ? (bool) $_POST['auto_optimize'] : false,
            'optimization_schedule' => sanitize_text_field($_POST['optimization_schedule'])
        );
        
        update_option('wcqo_settings', $settings);
        $this->settings = $settings;
        
        add_action('admin_notices', function() {
            echo '<div class="notice notice-success"><p>' . __('Settings saved successfully!', 'wc-query-optimizer') . '</p></div>';
        });
    }
    
    /**
     * Get query stats data
     */
    private function get_query_stats_data() {
        $stats = get_option('wcqo_query_stats', array());
        
        if (empty($stats)) {
            return array(
                'avg_queries' => 0,
                'avg_query_time' => 0,
                'avg_optimized' => 0,
                'total_measurements' => 0
            );
        }
        
        $total_queries = array_column($stats, 'total_queries');
        $query_times = array_column($stats, 'query_time');
        $optimized_queries = array_column($stats, 'optimized_queries');
        
        return array(
            'avg_queries' => round(array_sum($total_queries) / count($total_queries)),
            'avg_query_time' => round(array_sum($query_times) / count($query_times), 3),
            'avg_optimized' => round(array_sum($optimized_queries) / count($optimized_queries)),
            'total_measurements' => count($stats)
        );
    }
    
    /**
     * Get table stats
     */
    private function get_table_stats() {
        global $wpdb;
        
        $tables = array(
            'wp_posts' => 'Posts',
            'wp_postmeta' => 'Post Meta',
            'wp_terms' => 'Terms',
            'wp_term_taxonomy' => 'Term Taxonomy',
            'wp_term_relationships' => 'Term Relationships',
            'wp_users' => 'Users',
            'wp_usermeta' => 'User Meta',
            'wp_options' => 'Options'
        );
        
        $stats = array();
        
        foreach ($tables as $table => $name) {
            $full_table_name = $wpdb->prefix . str_replace('wp_', '', $table);
            
            $row_count = $wpdb->get_var("SELECT COUNT(*) FROM {$full_table_name}");
            $table_size = $wpdb->get_var("SELECT ROUND(((data_length + index_length) / 1024 / 1024), 2) AS 'size' FROM information_schema.TABLES WHERE table_schema = '" . DB_NAME . "' AND table_name = '{$full_table_name}'");
            
            $stats[] = array(
                'name' => $name,
                'table' => $full_table_name,
                'rows' => $row_count,
                'size' => $table_size ? $table_size : 0
            );
        }
        
        return $stats;
    }
    
    /**
     * Clear query cache
     */
    public function clear_query_cache() {
        check_ajax_referer('wcqo_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_die(__('Insufficient permissions.', 'wc-query-optimizer'));
        }
        
        // Clear query cache
        $this->query_cache = array();
        
        // Clear WordPress caches
        wp_cache_flush();
        
        wp_send_json_success(__('Query cache cleared successfully.', 'wc-query-optimizer'));
    }
    
    /**
     * Get query stats
     */
    public function get_query_stats() {
        check_ajax_referer('wcqo_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_die(__('Insufficient permissions.', 'wc-query-optimizer'));
        }
        
        $stats = $this->get_query_stats_data();
        
        wp_send_json_success($stats);
    }
    
    /**
     * Analyze queries
     */
    public function analyze_queries() {
        check_ajax_referer('wcqo_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_die(__('Insufficient permissions.', 'wc-query-optimizer'));
        }
        
        global $wpdb;
        
        // Analyze slow queries
        $slow_queries = $wpdb->get_results("
            SELECT 
                query_time,
                lock_time,
                rows_sent,
                rows_examined,
                sql_text
            FROM mysql.slow_log 
            WHERE start_time > DATE_SUB(NOW(), INTERVAL 1 HOUR)
            ORDER BY query_time DESC
            LIMIT 10
        ");
        
        wp_send_json_success(array(
            'slow_queries' => $slow_queries,
            'total_slow_queries' => count($slow_queries)
        ));
    }
    
    /**
     * Optimize table
     */
    public function optimize_table() {
        check_ajax_referer('wcqo_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_die(__('Insufficient permissions.', 'wc-query-optimizer'));
        }
        
        $table_name = sanitize_text_field($_POST['table_name']);
        
        global $wpdb;
        
        $result = $wpdb->query("OPTIMIZE TABLE `{$table_name}`");
        
        if ($result !== false) {
            wp_send_json_success(array(
                'message' => sprintf(__('Table %s optimized successfully.', 'wc-query-optimizer'), $table_name),
                'table' => $table_name
            ));
        } else {
            wp_send_json_error(__('Failed to optimize table.', 'wc-query-optimizer'));
        }
    }
    
    /**
     * Admin scripts
     */
    public function admin_scripts($hook) {
        if (strpos($hook, 'wc-query-optimizer') === false) {
            return;
        }
        
        wp_enqueue_script(
            'wcqo-admin',
            WC_QUERY_OPTIMIZER_PLUGIN_URL . 'assets/admin-script.js',
            array('jquery'),
            WC_QUERY_OPTIMIZER_VERSION,
            true
        );
        
        wp_enqueue_style(
            'wcqo-admin',
            WC_QUERY_OPTIMIZER_PLUGIN_URL . 'assets/admin-style.css',
            array(),
            WC_QUERY_OPTIMIZER_VERSION
        );
        
        wp_localize_script('wcqo-admin', 'wcqo_admin', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wcqo_nonce'),
            'strings' => array(
                'analyzing' => __('Analyzing...', 'wc-query-optimizer'),
                'optimizing' => __('Optimizing...', 'wc-query-optimizer'),
                'success' => __('Success!', 'wc-query-optimizer'),
                'error' => __('Error!', 'wc-query-optimizer'),
                'confirm_optimize' => __('Are you sure you want to optimize this table?', 'wc-query-optimizer')
            )
        ));
    }
}

/**
 * Initialize plugin
 */
function wc_query_optimizer_init() {
    if (!class_exists('WooCommerce')) {
        add_action('admin_notices', function() {
            echo '<div class="notice notice-error"><p>' . 
                 __('WooCommerce Query Optimizer requires WooCommerce to be installed and active.', 'wc-query-optimizer') . 
                 '</p></div>';
        });
        return;
    }
    
    WC_Query_Optimizer::get_instance();
}
add_action('plugins_loaded', 'wc_query_optimizer_init');

/**
 * Activation hook
 */
register_activation_hook(__FILE__, function() {
    // Schedule automatic optimization
    if (!wp_next_scheduled('wcqo_auto_optimize')) {
        wp_schedule_event(time(), 'daily', 'wcqo_auto_optimize');
    }
});

/**
 * Deactivation hook
 */
register_deactivation_hook(__FILE__, function() {
    wp_clear_scheduled_hook('wcqo_auto_optimize');
});

/**
 * Auto optimization hook
 */
add_action('wcqo_auto_optimize', function() {
    $plugin = WC_Query_Optimizer::get_instance();
    if ($plugin->settings['auto_optimize']) {
        // Run automatic optimizations
        wp_cache_flush();
    }
});

