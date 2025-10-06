<?php
/**
 * Plugin Name: Debug Tracker
 * Plugin URI: https://github.com/yourusername/wordpress-plugins
 * Description: Record user actions and plugin interactions to help trace the cause of issues. Tells you what the user actually did to break something.
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://yourwebsite.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: debug-tracker
 * Domain Path: /languages
 * 
 * Based on Reddit request: "The one that tells me what the user actually did to cause whatever problem they want me to fix vs having to Dr. House my way through troubleshooting."
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('DT_PLUGIN_URL', plugin_dir_url(__FILE__));
define('DT_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('DT_VERSION', '1.0.0');

/**
 * Main Debug Tracker Plugin Class
 */
class DebugTracker {
    
    private $tracking_enabled = true;
    private $tracking_level = 'medium';
    private $max_log_entries = 1000;
    private $retention_days = 30;
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('init', array($this, 'init'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_scripts'));
        
        // Tracking hooks
        add_action('wp_login', array($this, 'track_user_login'), 10, 2);
        add_action('wp_logout', array($this, 'track_user_logout'));
        add_action('wp_loaded', array($this, 'track_page_views'));
        add_action('save_post', array($this, 'track_post_save'), 10, 3);
        add_action('delete_post', array($this, 'track_post_delete'), 10, 2);
        add_action('wp_insert_comment', array($this, 'track_comment_insert'), 10, 2);
        add_action('wp_set_comment_status', array($this, 'track_comment_status_change'), 10, 3);
        add_action('activated_plugin', array($this, 'track_plugin_activation'));
        add_action('deactivated_plugin', array($this, 'track_plugin_deactivation'));
        add_action('switch_theme', array($this, 'track_theme_change'));
        add_action('wp_ajax_dt_get_tracking_data', array($this, 'ajax_get_tracking_data'));
        add_action('wp_ajax_dt_clear_tracking_data', array($this, 'ajax_clear_tracking_data'));
        add_action('wp_ajax_dt_export_tracking_data', array($this, 'ajax_export_tracking_data'));
        
        // Error tracking
        add_action('wp_ajax_nopriv_dt_track_error', array($this, 'track_frontend_error'));
        add_action('wp_ajax_dt_track_error', array($this, 'track_frontend_error'));
        
        // Performance tracking
        add_action('wp_footer', array($this, 'track_page_performance'));
    }
    
    /**
     * Initialize the plugin
     */
    public function init() {
        // Load text domain for translations
        load_plugin_textdomain('debug-tracker', false, dirname(plugin_basename(__FILE__)) . '/languages');
        
        // Load settings
        $this->load_settings();
        
        // Create database table
        $this->create_tracking_table();
        
        // Schedule cleanup
        if (!wp_next_scheduled('dt_cleanup_old_logs')) {
            wp_schedule_event(time(), 'daily', 'dt_cleanup_old_logs');
        }
        
        add_action('dt_cleanup_old_logs', array($this, 'cleanup_old_logs'));
    }
    
    /**
     * Load plugin settings
     */
    private function load_settings() {
        $this->tracking_enabled = get_option('dt_tracking_enabled', true);
        $this->tracking_level = get_option('dt_tracking_level', 'medium');
        $this->max_log_entries = get_option('dt_max_log_entries', 1000);
        $this->retention_days = get_option('dt_retention_days', 30);
    }
    
    /**
     * Create tracking table
     */
    private function create_tracking_table() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'debug_tracker_logs';
        
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE IF NOT EXISTS $table_name (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            user_id bigint(20),
            session_id varchar(100),
            action_type varchar(50) NOT NULL,
            action_description text NOT NULL,
            action_data longtext,
            page_url varchar(500),
            user_agent text,
            ip_address varchar(45),
            timestamp datetime DEFAULT CURRENT_TIMESTAMP,
            severity varchar(20) DEFAULT 'info',
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY action_type (action_type),
            KEY timestamp (timestamp),
            KEY severity (severity)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_management_page(
            __('Debug Tracker', 'debug-tracker'),
            __('Debug Tracker', 'debug-tracker'),
            'manage_options',
            'debug-tracker',
            array($this, 'admin_page')
        );
    }
    
    /**
     * Enqueue admin scripts and styles
     */
    public function enqueue_admin_scripts($hook) {
        if ($hook !== 'tools_page_debug-tracker') {
            return;
        }
        
        wp_enqueue_style('dt-admin-style', DT_PLUGIN_URL . 'assets/admin-style.css', array(), DT_VERSION);
        wp_enqueue_script('dt-admin-script', DT_PLUGIN_URL . 'assets/admin-script.js', array('jquery'), DT_VERSION, true);
        
        wp_localize_script('dt-admin-script', 'dt_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('dt_nonce'),
            'strings' => array(
                'loading' => __('Loading...', 'debug-tracker'),
                'no_data' => __('No tracking data found.', 'debug-tracker'),
                'error' => __('An error occurred. Please try again.', 'debug-tracker'),
                'confirm_clear' => __('Are you sure you want to clear all tracking data?', 'debug-tracker'),
                'data_cleared' => __('Tracking data cleared successfully!', 'debug-tracker'),
                'export_started' => __('Export started. You will receive an email when ready.', 'debug-tracker')
            )
        ));
    }
    
    /**
     * Enqueue frontend scripts
     */
    public function enqueue_frontend_scripts() {
        if (!$this->tracking_enabled) {
            return;
        }
        
        wp_enqueue_script('dt-frontend-script', DT_PLUGIN_URL . 'assets/frontend-script.js', array('jquery'), DT_VERSION, true);
        
        wp_localize_script('dt-frontend-script', 'dt_tracker', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('dt_nonce'),
            'tracking_level' => $this->tracking_level,
            'user_id' => get_current_user_id(),
            'session_id' => session_id() ?: wp_generate_uuid4()
        ));
    }
    
    /**
     * Track user login
     */
    public function track_user_login($user_login, $user) {
        $this->log_action('user_login', sprintf(__('User %s logged in', 'debug-tracker'), $user_login), array(
            'user_id' => $user->ID,
            'user_login' => $user_login,
            'user_email' => $user->user_email
        ), 'info');
    }
    
    /**
     * Track user logout
     */
    public function track_user_logout() {
        $user = wp_get_current_user();
        $this->log_action('user_logout', sprintf(__('User %s logged out', 'debug-tracker'), $user->user_login), array(
            'user_id' => $user->ID,
            'user_login' => $user->user_login
        ), 'info');
    }
    
    /**
     * Track page views
     */
    public function track_page_views() {
        if (is_admin() || !$this->should_track('page_view')) {
            return;
        }
        
        $this->log_action('page_view', sprintf(__('Viewed page: %s', 'debug-tracker'), get_the_title()), array(
            'page_id' => get_the_ID(),
            'page_url' => $_SERVER['REQUEST_URI'],
            'referrer' => $_SERVER['HTTP_REFERER'] ?? '',
            'query_vars' => $_GET
        ), 'low');
    }
    
    /**
     * Track post save
     */
    public function track_post_save($post_id, $post, $update) {
        $action = $update ? 'post_updated' : 'post_created';
        $description = $update ? 
            sprintf(__('Post "%s" updated', 'debug-tracker'), $post->post_title) :
            sprintf(__('Post "%s" created', 'debug-tracker'), $post->post_title);
        
        $this->log_action($action, $description, array(
            'post_id' => $post_id,
            'post_type' => $post->post_type,
            'post_status' => $post->post_status,
            'post_title' => $post->post_title
        ), 'medium');
    }
    
    /**
     * Track post delete
     */
    public function track_post_delete($post_id, $post) {
        $this->log_action('post_deleted', sprintf(__('Post "%s" deleted', 'debug-tracker'), $post->post_title), array(
            'post_id' => $post_id,
            'post_type' => $post->post_type,
            'post_title' => $post->post_title
        ), 'high');
    }
    
    /**
     * Track comment insert
     */
    public function track_comment_insert($comment_id, $comment) {
        $this->log_action('comment_created', sprintf(__('Comment created on post %d', 'debug-tracker'), $comment->comment_post_ID), array(
            'comment_id' => $comment_id,
            'post_id' => $comment->comment_post_ID,
            'comment_author' => $comment->comment_author,
            'comment_status' => $comment->comment_approved
        ), 'medium');
    }
    
    /**
     * Track comment status change
     */
    public function track_comment_status_change($comment_id, $comment_status, $previous_status) {
        $this->log_action('comment_status_change', sprintf(__('Comment %d status changed from %s to %s', 'debug-tracker'), $comment_id, $previous_status, $comment_status), array(
            'comment_id' => $comment_id,
            'previous_status' => $previous_status,
            'new_status' => $comment_status
        ), 'medium');
    }
    
    /**
     * Track plugin activation
     */
    public function track_plugin_activation($plugin) {
        $this->log_action('plugin_activated', sprintf(__('Plugin %s activated', 'debug-tracker'), $plugin), array(
            'plugin' => $plugin,
            'plugin_data' => get_plugin_data(WP_PLUGIN_DIR . '/' . $plugin)
        ), 'high');
    }
    
    /**
     * Track plugin deactivation
     */
    public function track_plugin_deactivation($plugin) {
        $this->log_action('plugin_deactivated', sprintf(__('Plugin %s deactivated', 'debug-tracker'), $plugin), array(
            'plugin' => $plugin,
            'plugin_data' => get_plugin_data(WP_PLUGIN_DIR . '/' . $plugin)
        ), 'high');
    }
    
    /**
     * Track theme change
     */
    public function track_theme_change($new_theme) {
        $this->log_action('theme_changed', sprintf(__('Theme changed to %s', 'debug-tracker'), $new_theme->get('Name')), array(
            'new_theme' => $new_theme->get('Name'),
            'new_theme_version' => $new_theme->get('Version'),
            'new_theme_uri' => $new_theme->get('ThemeURI')
        ), 'high');
    }
    
    /**
     * Track frontend errors
     */
    public function track_frontend_error() {
        check_ajax_referer('dt_nonce', 'nonce');
        
        $error_data = array(
            'message' => sanitize_text_field($_POST['message']),
            'filename' => sanitize_text_field($_POST['filename']),
            'lineno' => intval($_POST['lineno']),
            'colno' => intval($_POST['colno']),
            'stack' => sanitize_textarea_field($_POST['stack']),
            'url' => sanitize_url($_POST['url']),
            'user_agent' => sanitize_text_field($_POST['user_agent'])
        );
        
        $this->log_action('frontend_error', sprintf(__('Frontend error: %s', 'debug-tracker'), $error_data['message']), $error_data, 'high');
        
        wp_send_json_success();
    }
    
    /**
     * Track page performance
     */
    public function track_page_performance() {
        if (is_admin() || !$this->should_track('performance')) {
            return;
        }
        
        $performance_data = array(
            'load_time' => microtime(true) - $_SERVER['REQUEST_TIME_FLOAT'],
            'memory_usage' => memory_get_usage(true),
            'peak_memory' => memory_get_peak_usage(true),
            'query_count' => get_num_queries(),
            'page_size' => ob_get_length()
        );
        
        $this->log_action('performance', __('Page performance tracked', 'debug-tracker'), $performance_data, 'low');
    }
    
    /**
     * Log action
     */
    private function log_action($action_type, $description, $data = array(), $severity = 'info') {
        if (!$this->tracking_enabled) {
            return;
        }
        
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'debug_tracker_logs';
        
        $wpdb->insert(
            $table_name,
            array(
                'user_id' => get_current_user_id(),
                'session_id' => session_id() ?: wp_generate_uuid4(),
                'action_type' => $action_type,
                'action_description' => $description,
                'action_data' => json_encode($data),
                'page_url' => $_SERVER['REQUEST_URI'] ?? '',
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
                'ip_address' => $this->get_client_ip(),
                'severity' => $severity
            )
        );
    }
    
    /**
     * Check if should track action
     */
    private function should_track($action_type) {
        if (!$this->tracking_enabled) {
            return false;
        }
        
        $tracking_levels = array(
            'low' => array('page_view', 'performance'),
            'medium' => array('post_created', 'post_updated', 'comment_created'),
            'high' => array('user_login', 'user_logout', 'plugin_activated', 'plugin_deactivated', 'theme_changed', 'frontend_error')
        );
        
        $current_level = $this->tracking_level;
        $level_priority = array('low' => 1, 'medium' => 2, 'high' => 3);
        
        if ($level_priority[$current_level] >= $level_priority[$action_type]) {
            return true;
        }
        
        return false;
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
        
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }
    
    /**
     * Admin page content
     */
    public function admin_page() {
        // Handle form submission
        if (isset($_POST['save_settings']) && wp_verify_nonce($_POST['dt_nonce'], 'save_settings')) {
            $this->save_settings();
        }
        
        $tracking_stats = $this->get_tracking_stats();
        ?>
        <div class="wrap">
            <h1><?php _e('Debug Tracker', 'debug-tracker'); ?></h1>
            <p><?php _e('Track user actions and plugin interactions to help trace the cause of issues.', 'debug-tracker'); ?></p>
            
            <div class="dt-dashboard">
                <!-- Tracking Status -->
                <div class="dt-status">
                    <h2><?php _e('Tracking Status', 'debug-tracker'); ?></h2>
                    <div class="dt-status-cards">
                        <div class="dt-status-card">
                            <h3><?php echo $tracking_stats['enabled'] ? __('Enabled', 'debug-tracker') : __('Disabled', 'debug-tracker'); ?></h3>
                            <p><?php _e('Tracking Status', 'debug-tracker'); ?></p>
                        </div>
                        <div class="dt-status-card">
                            <h3><?php echo $tracking_stats['total_actions']; ?></h3>
                            <p><?php _e('Total Actions', 'debug-tracker'); ?></p>
                        </div>
                        <div class="dt-status-card">
                            <h3><?php echo $tracking_stats['unique_users']; ?></h3>
                            <p><?php _e('Unique Users', 'debug-tracker'); ?></p>
                        </div>
                        <div class="dt-status-card">
                            <h3><?php echo $tracking_stats['errors_count']; ?></h3>
                            <p><?php _e('Errors Tracked', 'debug-tracker'); ?></p>
                        </div>
                    </div>
                </div>
                
                <!-- Settings -->
                <div class="dt-settings">
                    <h2><?php _e('Tracking Settings', 'debug-tracker'); ?></h2>
                    <form method="post" action="">
                        <?php wp_nonce_field('save_settings', 'dt_nonce'); ?>
                        <table class="form-table">
                            <tr>
                                <th scope="row">
                                    <label for="tracking_enabled"><?php _e('Enable Tracking', 'debug-tracker'); ?></label>
                                </th>
                                <td>
                                    <input type="checkbox" id="tracking_enabled" name="tracking_enabled" value="1" 
                                           <?php checked($this->tracking_enabled); ?>>
                                    <p class="description"><?php _e('Enable or disable user action tracking.', 'debug-tracker'); ?></p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="tracking_level"><?php _e('Tracking Level', 'debug-tracker'); ?></label>
                                </th>
                                <td>
                                    <select id="tracking_level" name="tracking_level">
                                        <option value="low" <?php selected($this->tracking_level, 'low'); ?>><?php _e('Low (Page views, Performance)', 'debug-tracker'); ?></option>
                                        <option value="medium" <?php selected($this->tracking_level, 'medium'); ?>><?php _e('Medium (Posts, Comments)', 'debug-tracker'); ?></option>
                                        <option value="high" <?php selected($this->tracking_level, 'high'); ?>><?php _e('High (All actions)', 'debug-tracker'); ?></option>
                                    </select>
                                    <p class="description"><?php _e('Choose what level of actions to track.', 'debug-tracker'); ?></p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="max_log_entries"><?php _e('Max Log Entries', 'debug-tracker'); ?></label>
                                </th>
                                <td>
                                    <input type="number" id="max_log_entries" name="max_log_entries" 
                                           value="<?php echo esc_attr($this->max_log_entries); ?>" 
                                           min="100" max="10000" step="100">
                                    <p class="description"><?php _e('Maximum number of log entries to keep.', 'debug-tracker'); ?></p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="retention_days"><?php _e('Retention Days', 'debug-tracker'); ?></label>
                                </th>
                                <td>
                                    <input type="number" id="retention_days" name="retention_days" 
                                           value="<?php echo esc_attr($this->retention_days); ?>" 
                                           min="1" max="365" step="1">
                                    <p class="description"><?php _e('Number of days to keep log entries.', 'debug-tracker'); ?></p>
                                </td>
                            </tr>
                        </table>
                        <?php submit_button(__('Save Settings', 'debug-tracker'), 'primary', 'save_settings'); ?>
                    </form>
                </div>
                
                <!-- Tracking Data -->
                <div class="dt-data">
                    <h2><?php _e('Tracking Data', 'debug-tracker'); ?></h2>
                    <div class="dt-data-controls">
                        <button id="dt-refresh-data" class="button"><?php _e('Refresh Data', 'debug-tracker'); ?></button>
                        <button id="dt-clear-data" class="button button-secondary"><?php _e('Clear Data', 'debug-tracker'); ?></button>
                        <button id="dt-export-data" class="button"><?php _e('Export Data', 'debug-tracker'); ?></button>
                    </div>
                    <div id="dt-data-content" class="dt-data-content">
                        <!-- Data will be loaded via AJAX -->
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
        $this->tracking_enabled = isset($_POST['tracking_enabled']);
        $this->tracking_level = sanitize_text_field($_POST['tracking_level']);
        $this->max_log_entries = intval($_POST['max_log_entries']);
        $this->retention_days = intval($_POST['retention_days']);
        
        update_option('dt_tracking_enabled', $this->tracking_enabled);
        update_option('dt_tracking_level', $this->tracking_level);
        update_option('dt_max_log_entries', $this->max_log_entries);
        update_option('dt_retention_days', $this->retention_days);
        
        add_action('admin_notices', function() {
            echo '<div class="notice notice-success"><p>' . __('Settings saved successfully!', 'debug-tracker') . '</p></div>';
        });
    }
    
    /**
     * Get tracking statistics
     */
    private function get_tracking_stats() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'debug_tracker_logs';
        
        $total_actions = $wpdb->get_var("SELECT COUNT(*) FROM $table_name");
        $unique_users = $wpdb->get_var("SELECT COUNT(DISTINCT user_id) FROM $table_name WHERE user_id > 0");
        $errors_count = $wpdb->get_var("SELECT COUNT(*) FROM $table_name WHERE severity = 'high'");
        
        return array(
            'enabled' => $this->tracking_enabled,
            'total_actions' => $total_actions ?: 0,
            'unique_users' => $unique_users ?: 0,
            'errors_count' => $errors_count ?: 0
        );
    }
    
    /**
     * Cleanup old logs
     */
    public function cleanup_old_logs() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'debug_tracker_logs';
        $retention_date = date('Y-m-d H:i:s', strtotime("-{$this->retention_days} days"));
        
        $wpdb->query($wpdb->prepare("DELETE FROM $table_name WHERE timestamp < %s", $retention_date));
        
        // Also limit by max entries
        $count = $wpdb->get_var("SELECT COUNT(*) FROM $table_name");
        if ($count > $this->max_log_entries) {
            $excess = $count - $this->max_log_entries;
            $wpdb->query("DELETE FROM $table_name ORDER BY timestamp ASC LIMIT $excess");
        }
    }
    
    /**
     * AJAX handler for getting tracking data
     */
    public function ajax_get_tracking_data() {
        check_ajax_referer('dt_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Insufficient permissions.', 'debug-tracker'));
        }
        
        $page = intval($_POST['page']) ?: 1;
        $per_page = 50;
        $offset = ($page - 1) * $per_page;
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'debug_tracker_logs';
        
        $logs = $wpdb->get_results($wpdb->prepare("
            SELECT * FROM $table_name 
            ORDER BY timestamp DESC 
            LIMIT %d OFFSET %d
        ", $per_page, $offset));
        
        $total = $wpdb->get_var("SELECT COUNT(*) FROM $table_name");
        
        wp_send_json_success(array(
            'logs' => $logs,
            'total' => $total,
            'page' => $page,
            'per_page' => $per_page
        ));
    }
    
    /**
     * AJAX handler for clearing tracking data
     */
    public function ajax_clear_tracking_data() {
        check_ajax_referer('dt_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Insufficient permissions.', 'debug-tracker'));
        }
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'debug_tracker_logs';
        
        $wpdb->query("TRUNCATE TABLE $table_name");
        
        wp_send_json_success(array(
            'message' => __('Tracking data cleared successfully!', 'debug-tracker')
        ));
    }
    
    /**
     * AJAX handler for exporting tracking data
     */
    public function ajax_export_tracking_data() {
        check_ajax_referer('dt_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Insufficient permissions.', 'debug-tracker'));
        }
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'debug_tracker_logs';
        
        $logs = $wpdb->get_results("SELECT * FROM $table_name ORDER BY timestamp DESC");
        
        $csv_data = "ID,User ID,Session ID,Action Type,Description,Data,Page URL,User Agent,IP Address,Timestamp,Severity\n";
        
        foreach ($logs as $log) {
            $csv_data .= sprintf(
                "%d,%d,%s,%s,%s,%s,%s,%s,%s,%s,%s\n",
                $log->id,
                $log->user_id,
                $log->session_id,
                $log->action_type,
                $log->action_description,
                $log->action_data,
                $log->page_url,
                $log->user_agent,
                $log->ip_address,
                $log->timestamp,
                $log->severity
            );
        }
        
        $filename = 'debug-tracker-export-' . date('Y-m-d-H-i-s') . '.csv';
        $filepath = WP_CONTENT_DIR . '/uploads/' . $filename;
        
        file_put_contents($filepath, $csv_data);
        
        wp_send_json_success(array(
            'message' => __('Export completed!', 'debug-tracker'),
            'filename' => $filename,
            'download_url' => content_url('uploads/' . $filename)
        ));
    }
}

// Initialize the plugin
new DebugTracker();
