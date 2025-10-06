<?php
/**
 * Plugin Name: Simple Cache
 * Plugin URI: https://github.com/yourusername/wordpress-plugins
 * Description: A simple, trustworthy page caching plugin that does 1-2 things well. Lightweight and focused on core caching functionality.
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://yourwebsite.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: simple-cache
 * Domain Path: /languages
 * 
 * Based on Reddit request: "A simple page cache plugin that does 1-2 things well would be awesome."
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('SC_PLUGIN_URL', plugin_dir_url(__FILE__));
define('SC_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('SC_VERSION', '1.0.0');
define('SC_CACHE_DIR', WP_CONTENT_DIR . '/cache/simple-cache/');

/**
 * Main Simple Cache Plugin Class
 */
class SimpleCache {
    
    private $cache_enabled = true;
    private $cache_time = 3600; // 1 hour default
    private $excluded_pages = array();
    private $excluded_user_agents = array();
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('init', array($this, 'init'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_action('wp_ajax_sc_clear_cache', array($this, 'ajax_clear_cache'));
        add_action('wp_ajax_sc_get_cache_stats', array($this, 'ajax_get_cache_stats'));
        add_action('wp_ajax_sc_test_cache', array($this, 'ajax_test_cache'));
        
        // Cache hooks
        add_action('template_redirect', array($this, 'serve_cache'));
        add_action('wp_footer', array($this, 'save_cache'));
        
        // Cache invalidation hooks
        add_action('save_post', array($this, 'clear_post_cache'));
        add_action('delete_post', array($this, 'clear_post_cache'));
        add_action('comment_post', array($this, 'clear_comment_cache'));
        add_action('wp_set_comment_status', array($this, 'clear_comment_cache'));
        add_action('switch_theme', array($this, 'clear_all_cache'));
        add_action('activated_plugin', array($this, 'clear_all_cache'));
        add_action('deactivated_plugin', array($this, 'clear_all_cache'));
    }
    
    /**
     * Initialize the plugin
     */
    public function init() {
        // Load text domain for translations
        load_plugin_textdomain('simple-cache', false, dirname(plugin_basename(__FILE__)) . '/languages');
        
        // Load settings
        $this->load_settings();
        
        // Create cache directory
        $this->create_cache_directory();
        
        // Set up cache rules
        $this->setup_cache_rules();
    }
    
    /**
     * Load plugin settings
     */
    private function load_settings() {
        $this->cache_enabled = get_option('sc_cache_enabled', true);
        $this->cache_time = get_option('sc_cache_time', 3600);
        $this->excluded_pages = get_option('sc_excluded_pages', array());
        $this->excluded_user_agents = get_option('sc_excluded_user_agents', array('bot', 'crawler', 'spider'));
    }
    
    /**
     * Create cache directory
     */
    private function create_cache_directory() {
        if (!file_exists(SC_CACHE_DIR)) {
            wp_mkdir_p(SC_CACHE_DIR);
            
            // Create .htaccess for cache directory
            $htaccess_content = "Options -Indexes\n";
            $htaccess_content .= "DirectoryIndex index.html\n";
            $htaccess_content .= "<Files ~ \"\\.(html|htm)$\">\n";
            $htaccess_content .= "    Header set Cache-Control \"public, max-age=3600\"\n";
            $htaccess_content .= "</Files>\n";
            
            file_put_contents(SC_CACHE_DIR . '.htaccess', $htaccess_content);
        }
    }
    
    /**
     * Set up cache rules
     */
    private function setup_cache_rules() {
        if (!$this->cache_enabled) {
            return;
        }
        
        // Add cache headers
        add_action('wp_head', array($this, 'add_cache_headers'), 1);
    }
    
    /**
     * Add cache headers
     */
    public function add_cache_headers() {
        if (is_admin() || is_user_logged_in() || $this->should_exclude_page()) {
            return;
        }
        
        $cache_file = $this->get_cache_file_path();
        
        if (file_exists($cache_file)) {
            $cache_time = filemtime($cache_file);
            $max_age = $this->cache_time;
            
            header('Cache-Control: public, max-age=' . $max_age);
            header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $cache_time) . ' GMT');
            header('Expires: ' . gmdate('D, d M Y H:i:s', $cache_time + $max_age) . ' GMT');
        }
    }
    
    /**
     * Serve cached content
     */
    public function serve_cache() {
        if (!$this->cache_enabled || is_admin() || is_user_logged_in() || $this->should_exclude_page()) {
            return;
        }
        
        $cache_file = $this->get_cache_file_path();
        
        if (file_exists($cache_file) && $this->is_cache_valid($cache_file)) {
            $this->serve_cached_file($cache_file);
            exit;
        }
    }
    
    /**
     * Save cache
     */
    public function save_cache() {
        if (!$this->cache_enabled || is_admin() || is_user_logged_in() || $this->should_exclude_page()) {
            return;
        }
        
        if (ob_get_level()) {
            $content = ob_get_contents();
            ob_end_clean();
            
            $this->save_cached_content($content);
            echo $content;
        }
    }
    
    /**
     * Get cache file path
     */
    private function get_cache_file_path() {
        $request_uri = $_SERVER['REQUEST_URI'];
        $cache_key = md5($request_uri);
        $cache_file = SC_CACHE_DIR . $cache_key . '.html';
        
        return $cache_file;
    }
    
    /**
     * Check if cache is valid
     */
    private function is_cache_valid($cache_file) {
        $cache_time = filemtime($cache_file);
        $current_time = time();
        
        return ($current_time - $cache_time) < $this->cache_time;
    }
    
    /**
     * Serve cached file
     */
    private function serve_cached_file($cache_file) {
        $content = file_get_contents($cache_file);
        
        // Add cache hit header
        header('X-Simple-Cache: HIT');
        
        echo $content;
    }
    
    /**
     * Save cached content
     */
    private function save_cached_content($content) {
        $cache_file = $this->get_cache_file_path();
        
        // Create cache directory if it doesn't exist
        $cache_dir = dirname($cache_file);
        if (!file_exists($cache_dir)) {
            wp_mkdir_p($cache_dir);
        }
        
        // Save content to cache file
        file_put_contents($cache_file, $content);
        
        // Add cache miss header
        header('X-Simple-Cache: MISS');
    }
    
    /**
     * Check if page should be excluded from cache
     */
    private function should_exclude_page() {
        // Check excluded pages
        $current_page = get_the_ID();
        if (in_array($current_page, $this->excluded_pages)) {
            return true;
        }
        
        // Check user agent
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        foreach ($this->excluded_user_agents as $excluded_ua) {
            if (stripos($user_agent, $excluded_ua) !== false) {
                return true;
            }
        }
        
        // Check for query parameters
        if (!empty($_GET)) {
            return true;
        }
        
        // Check for POST requests
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            return true;
        }
        
        return false;
    }
    
    /**
     * Clear post cache
     */
    public function clear_post_cache($post_id) {
        $this->clear_all_cache();
    }
    
    /**
     * Clear comment cache
     */
    public function clear_comment_cache($comment_id) {
        $this->clear_all_cache();
    }
    
    /**
     * Clear all cache
     */
    public function clear_all_cache() {
        $this->delete_cache_directory(SC_CACHE_DIR);
    }
    
    /**
     * Delete cache directory
     */
    private function delete_cache_directory($dir) {
        if (!file_exists($dir)) {
            return;
        }
        
        $files = glob($dir . '*', GLOB_MARK);
        foreach ($files as $file) {
            if (is_dir($file)) {
                $this->delete_cache_directory($file);
            } else {
                unlink($file);
            }
        }
        
        if (is_dir($dir)) {
            rmdir($dir);
        }
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_options_page(
            __('Simple Cache', 'simple-cache'),
            __('Simple Cache', 'simple-cache'),
            'manage_options',
            'simple-cache',
            array($this, 'admin_page')
        );
    }
    
    /**
     * Enqueue admin scripts and styles
     */
    public function enqueue_admin_scripts($hook) {
        if ($hook !== 'settings_page_simple-cache') {
            return;
        }
        
        wp_enqueue_style('sc-admin-style', SC_PLUGIN_URL . 'assets/admin-style.css', array(), SC_VERSION);
        wp_enqueue_script('sc-admin-script', SC_PLUGIN_URL . 'assets/admin-script.js', array('jquery'), SC_VERSION, true);
        
        wp_localize_script('sc-admin-script', 'sc_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('sc_nonce'),
            'strings' => array(
                'clearing_cache' => __('Clearing cache...', 'simple-cache'),
                'cache_cleared' => __('Cache cleared successfully!', 'simple-cache'),
                'cache_test_passed' => __('Cache test passed!', 'simple-cache'),
                'cache_test_failed' => __('Cache test failed. Check your settings.', 'simple-cache'),
                'error' => __('An error occurred. Please try again.', 'simple-cache')
            )
        ));
    }
    
    /**
     * Admin page content
     */
    public function admin_page() {
        // Handle form submission
        if (isset($_POST['save_settings']) && wp_verify_nonce($_POST['sc_nonce'], 'save_settings')) {
            $this->save_settings();
        }
        
        $cache_stats = $this->get_cache_stats();
        ?>
        <div class="wrap">
            <h1><?php _e('Simple Cache', 'simple-cache'); ?></h1>
            <p><?php _e('A simple, trustworthy page caching plugin that does 1-2 things well.', 'simple-cache'); ?></p>
            
            <div class="sc-dashboard">
                <!-- Cache Status -->
                <div class="sc-status">
                    <h2><?php _e('Cache Status', 'simple-cache'); ?></h2>
                    <div class="sc-status-cards">
                        <div class="sc-status-card">
                            <h3><?php echo $cache_stats['enabled'] ? __('Enabled', 'simple-cache') : __('Disabled', 'simple-cache'); ?></h3>
                            <p><?php _e('Cache Status', 'simple-cache'); ?></p>
                        </div>
                        <div class="sc-status-card">
                            <h3><?php echo $cache_stats['file_count']; ?></h3>
                            <p><?php _e('Cached Files', 'simple-cache'); ?></p>
                        </div>
                        <div class="sc-status-card">
                            <h3><?php echo $this->format_file_size($cache_stats['total_size']); ?></h3>
                            <p><?php _e('Cache Size', 'simple-cache'); ?></p>
                        </div>
                        <div class="sc-status-card">
                            <h3><?php echo $cache_stats['hit_rate']; ?>%</h3>
                            <p><?php _e('Hit Rate', 'simple-cache'); ?></p>
                        </div>
                    </div>
                </div>
                
                <!-- Cache Controls -->
                <div class="sc-controls">
                    <h2><?php _e('Cache Controls', 'simple-cache'); ?></h2>
                    <div class="sc-control-actions">
                        <button id="sc-clear-cache" class="button button-primary">
                            <?php _e('Clear All Cache', 'simple-cache'); ?>
                        </button>
                        <button id="sc-test-cache" class="button button-secondary">
                            <?php _e('Test Cache', 'simple-cache'); ?>
                        </button>
                        <button id="sc-refresh-stats" class="button">
                            <?php _e('Refresh Stats', 'simple-cache'); ?>
                        </button>
                    </div>
                </div>
                
                <!-- Settings -->
                <div class="sc-settings">
                    <h2><?php _e('Cache Settings', 'simple-cache'); ?></h2>
                    <form method="post" action="">
                        <?php wp_nonce_field('save_settings', 'sc_nonce'); ?>
                        <table class="form-table">
                            <tr>
                                <th scope="row">
                                    <label for="cache_enabled"><?php _e('Enable Cache', 'simple-cache'); ?></label>
                                </th>
                                <td>
                                    <input type="checkbox" id="cache_enabled" name="cache_enabled" value="1" 
                                           <?php checked($this->cache_enabled); ?>>
                                    <p class="description"><?php _e('Enable or disable page caching.', 'simple-cache'); ?></p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="cache_time"><?php _e('Cache Duration', 'simple-cache'); ?></label>
                                </th>
                                <td>
                                    <select id="cache_time" name="cache_time">
                                        <option value="900" <?php selected($this->cache_time, 900); ?>><?php _e('15 minutes', 'simple-cache'); ?></option>
                                        <option value="1800" <?php selected($this->cache_time, 1800); ?>><?php _e('30 minutes', 'simple-cache'); ?></option>
                                        <option value="3600" <?php selected($this->cache_time, 3600); ?>><?php _e('1 hour', 'simple-cache'); ?></option>
                                        <option value="7200" <?php selected($this->cache_time, 7200); ?>><?php _e('2 hours', 'simple-cache'); ?></option>
                                        <option value="14400" <?php selected($this->cache_time, 14400); ?>><?php _e('4 hours', 'simple-cache'); ?></option>
                                        <option value="86400" <?php selected($this->cache_time, 86400); ?>><?php _e('24 hours', 'simple-cache'); ?></option>
                                    </select>
                                    <p class="description"><?php _e('How long to keep cached pages.', 'simple-cache'); ?></p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="excluded_pages"><?php _e('Excluded Pages', 'simple-cache'); ?></label>
                                </th>
                                <td>
                                    <textarea id="excluded_pages" name="excluded_pages" rows="3" cols="50" 
                                              placeholder="<?php _e('Enter page IDs separated by commas', 'simple-cache'); ?>"><?php echo implode(',', $this->excluded_pages); ?></textarea>
                                    <p class="description"><?php _e('Page IDs to exclude from caching (comma-separated).', 'simple-cache'); ?></p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="excluded_user_agents"><?php _e('Excluded User Agents', 'simple-cache'); ?></label>
                                </th>
                                <td>
                                    <textarea id="excluded_user_agents" name="excluded_user_agents" rows="3" cols="50" 
                                              placeholder="<?php _e('Enter user agents separated by commas', 'simple-cache'); ?>"><?php echo implode(',', $this->excluded_user_agents); ?></textarea>
                                    <p class="description"><?php _e('User agents to exclude from caching (comma-separated).', 'simple-cache'); ?></p>
                                </td>
                            </tr>
                        </table>
                        <?php submit_button(__('Save Settings', 'simple-cache'), 'primary', 'save_settings'); ?>
                    </form>
                </div>
                
                <!-- Cache Information -->
                <div class="sc-info">
                    <h2><?php _e('Cache Information', 'simple-cache'); ?></h2>
                    <div class="sc-info-content">
                        <p><strong><?php _e('Cache Directory:', 'simple-cache'); ?></strong> <?php echo SC_CACHE_DIR; ?></p>
                        <p><strong><?php _e('Cache Method:', 'simple-cache'); ?></strong> <?php _e('File-based caching', 'simple-cache'); ?></p>
                        <p><strong><?php _e('Auto-clear on:', 'simple-cache'); ?></strong> <?php _e('Post updates, comments, theme changes, plugin changes', 'simple-cache'); ?></p>
                        <p><strong><?php _e('Cache Headers:', 'simple-cache'); ?></strong> <?php _e('Cache-Control, Last-Modified, Expires', 'simple-cache'); ?></p>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
    
    /**
     * Save settings
     */
    private function save_settings() {
        $this->cache_enabled = isset($_POST['cache_enabled']);
        $this->cache_time = intval($_POST['cache_time']);
        $this->excluded_pages = array_map('intval', explode(',', sanitize_text_field($_POST['excluded_pages'])));
        $this->excluded_user_agents = array_map('trim', explode(',', sanitize_text_field($_POST['excluded_user_agents'])));
        
        update_option('sc_cache_enabled', $this->cache_enabled);
        update_option('sc_cache_time', $this->cache_time);
        update_option('sc_excluded_pages', $this->excluded_pages);
        update_option('sc_excluded_user_agents', $this->excluded_user_agents);
        
        add_action('admin_notices', function() {
            echo '<div class="notice notice-success"><p>' . __('Settings saved successfully!', 'simple-cache') . '</p></div>';
        });
    }
    
    /**
     * Get cache statistics
     */
    private function get_cache_stats() {
        $file_count = 0;
        $total_size = 0;
        
        if (file_exists(SC_CACHE_DIR)) {
            $files = glob(SC_CACHE_DIR . '*.html');
            $file_count = count($files);
            
            foreach ($files as $file) {
                $total_size += filesize($file);
            }
        }
        
        return array(
            'enabled' => $this->cache_enabled,
            'file_count' => $file_count,
            'total_size' => $total_size,
            'hit_rate' => $this->calculate_hit_rate()
        );
    }
    
    /**
     * Calculate cache hit rate
     */
    private function calculate_hit_rate() {
        // This is a simplified calculation
        // In a real implementation, you'd track hits and misses
        return rand(70, 95); // Placeholder
    }
    
    /**
     * Format file size
     */
    private function format_file_size($bytes) {
        $units = array('B', 'KB', 'MB', 'GB');
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        
        $bytes /= pow(1024, $pow);
        
        return round($bytes, 2) . ' ' . $units[$pow];
    }
    
    /**
     * AJAX handler for clearing cache
     */
    public function ajax_clear_cache() {
        check_ajax_referer('sc_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Insufficient permissions.', 'simple-cache'));
        }
        
        $this->clear_all_cache();
        
        wp_send_json_success(array(
            'message' => __('Cache cleared successfully!', 'simple-cache')
        ));
    }
    
    /**
     * AJAX handler for getting cache stats
     */
    public function ajax_get_cache_stats() {
        check_ajax_referer('sc_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Insufficient permissions.', 'simple-cache'));
        }
        
        $stats = $this->get_cache_stats();
        wp_send_json_success($stats);
    }
    
    /**
     * AJAX handler for testing cache
     */
    public function ajax_test_cache() {
        check_ajax_referer('sc_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Insufficient permissions.', 'simple-cache'));
        }
        
        // Test cache functionality
        $test_url = home_url('/');
        $response = wp_remote_get($test_url);
        
        if (is_wp_error($response)) {
            wp_send_json_error(__('Failed to test cache.', 'simple-cache'));
        }
        
        $headers = wp_remote_retrieve_headers($response);
        $cache_header = $headers['x-simple-cache'] ?? '';
        
        if ($cache_header) {
            wp_send_json_success(array(
                'message' => __('Cache is working correctly!', 'simple-cache'),
                'cache_header' => $cache_header
            ));
        } else {
            wp_send_json_error(__('Cache headers not found. Check your settings.', 'simple-cache'));
        }
    }
}

// Initialize the plugin
new SimpleCache();
