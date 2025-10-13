<?php
/**
 * Plugin Name: RSS to WP Import
 * Plugin URI: https://github.com/noahkhomer18/WordPress-Plugins
 * Description: Pull from RSS feeds and convert entries into WordPress posts automatically with duplicate handling, mapping, and image processing.
 * Version: 1.0.0
 * Author: Noah
 * License: GPL v2 or later
 * Text Domain: rss-to-wp-import
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('RSSI_PLUGIN_URL', plugin_dir_url(__FILE__));
define('RSSI_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('RSSI_VERSION', '1.0.0');

class RSSToWPImport {
    
    private $options;
    
    public function __construct() {
        $this->options = get_option('rssi_settings', array());
        add_action('init', array($this, 'init'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'admin_enqueue_scripts'));
        add_action('wp_ajax_rssi_test_feed', array($this, 'test_feed'));
        add_action('wp_ajax_rssi_import_feed', array($this, 'import_feed'));
        add_action('wp_ajax_rssi_get_imports', array($this, 'get_imports'));
        add_action('wp_ajax_rssi_delete_import', array($this, 'delete_import'));
        add_action('wp_ajax_rssi_start_import', array($this, 'start_import'));
        add_action('wp_ajax_rssi_stop_import', array($this, 'stop_import'));
        
        // Scheduled imports
        add_action('rssi_scheduled_import', array($this, 'scheduled_import'));
        
        // Register cron job
        if (!wp_next_scheduled('rssi_scheduled_import')) {
            wp_schedule_event(time(), 'hourly', 'rssi_scheduled_import');
        }
    }
    
    public function init() {
        // Register settings
        register_setting('rssi_settings', 'rssi_settings', array($this, 'sanitize_settings'));
    }
    
    public function add_admin_menu() {
        add_menu_page(
            'RSS Import',
            'RSS Import',
            'manage_options',
            'rss-import',
            array($this, 'admin_page'),
            'dashicons-rss',
            30
        );
        
        add_submenu_page(
            'rss-import',
            'Import Log',
            'Import Log',
            'manage_options',
            'rss-import-log',
            array($this, 'import_log_page')
        );
    }
    
    public function admin_enqueue_scripts($hook) {
        if (strpos($hook, 'rss-import') !== false) {
            wp_enqueue_script('rssi-admin', RSSI_PLUGIN_URL . 'assets/admin-script.js', array('jquery'), RSSI_VERSION, true);
            wp_enqueue_style('rssi-admin', RSSI_PLUGIN_URL . 'assets/admin-style.css', array(), RSSI_VERSION);
            
            wp_localize_script('rssi-admin', 'rssi_ajax', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('rssi_nonce')
            ));
        }
    }
    
    public function admin_page() {
        $settings = $this->get_settings();
        ?>
        <div class="wrap">
            <h1>RSS to WordPress Import</h1>
            
            <div class="rssi-dashboard">
                <div class="rssi-stats">
                    <div class="rssi-stat-box">
                        <h3>Active Feeds</h3>
                        <span class="rssi-stat-number"><?php echo $this->get_active_feed_count(); ?></span>
                    </div>
                    <div class="rssi-stat-box">
                        <h3>Total Imports</h3>
                        <span class="rssi-stat-number"><?php echo $this->get_total_import_count(); ?></span>
                    </div>
                    <div class="rssi-stat-box">
                        <h3>Last Import</h3>
                        <span class="rssi-stat-number"><?php echo $this->get_last_import_date(); ?></span>
                    </div>
                </div>
                
                <div class="rssi-actions">
                    <button id="add-feed" class="button button-primary">Add New Feed</button>
                    <button id="test-all-feeds" class="button">Test All Feeds</button>
                    <button id="import-all-feeds" class="button">Import All Feeds</button>
                </div>
            </div>
            
            <div class="rssi-feeds-list">
                <h2>Configured Feeds</h2>
                <div id="feeds-container">
                    <!-- Feeds will be loaded here via AJAX -->
                </div>
            </div>
            
            <div class="rssi-settings">
                <h2>Global Settings</h2>
                <form method="post" action="options.php">
                    <?php settings_fields('rssi_settings'); ?>
                    <table class="form-table">
                        <tr>
                            <th scope="row">Default Post Status</th>
                            <td>
                                <select name="rssi_settings[default_status]">
                                    <option value="publish" <?php selected($settings['default_status'], 'publish'); ?>>Publish</option>
                                    <option value="draft" <?php selected($settings['default_status'], 'draft'); ?>>Draft</option>
                                    <option value="private" <?php selected($settings['default_status'], 'private'); ?>>Private</option>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">Default Post Author</th>
                            <td>
                                <?php wp_dropdown_users(array(
                                    'name' => 'rssi_settings[default_author]',
                                    'selected' => $settings['default_author'],
                                    'show_option_none' => 'Select Author'
                                )); ?>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">Import Frequency</th>
                            <td>
                                <select name="rssi_settings[import_frequency]">
                                    <option value="hourly" <?php selected($settings['import_frequency'], 'hourly'); ?>>Hourly</option>
                                    <option value="daily" <?php selected($settings['import_frequency'], 'daily'); ?>>Daily</option>
                                    <option value="weekly" <?php selected($settings['import_frequency'], 'weekly'); ?>>Weekly</option>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">Duplicate Handling</th>
                            <td>
                                <select name="rssi_settings[duplicate_handling]">
                                    <option value="skip" <?php selected($settings['duplicate_handling'], 'skip'); ?>>Skip Duplicates</option>
                                    <option value="update" <?php selected($settings['duplicate_handling'], 'update'); ?>>Update Existing</option>
                                    <option value="create" <?php selected($settings['duplicate_handling'], 'create'); ?>>Create New</option>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">Image Processing</th>
                            <td>
                                <label>
                                    <input type="checkbox" name="rssi_settings[download_images]" value="1" <?php checked($settings['download_images'], 1); ?> />
                                    Download and attach images from RSS feed
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">Content Processing</th>
                            <td>
                                <label>
                                    <input type="checkbox" name="rssi_settings[process_content]" value="1" <?php checked($settings['process_content'], 1); ?> />
                                    Process and clean imported content
                                </label>
                            </td>
                        </tr>
                    </table>
                    <?php submit_button('Save Settings'); ?>
                </form>
            </div>
        </div>
        <?php
    }
    
    public function import_log_page() {
        $imports = $this->get_import_logs();
        ?>
        <div class="wrap">
            <h1>Import Log</h1>
            <div class="rssi-log-container">
                <?php foreach ($imports as $import): ?>
                <div class="rssi-log-entry">
                    <div class="log-header">
                        <span class="log-time"><?php echo esc_html($import['time']); ?></span>
                        <span class="log-status log-<?php echo esc_attr($import['status']); ?>"><?php echo esc_html($import['status']); ?></span>
                    </div>
                    <div class="log-message"><?php echo esc_html($import['message']); ?></div>
                    <?php if (!empty($import['details'])): ?>
                    <div class="log-details"><?php echo esc_html($import['details']); ?></div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
    }
    
    public function test_feed() {
        check_ajax_referer('rssi_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Insufficient permissions');
        }
        
        $feed_url = esc_url_raw($_POST['feed_url']);
        $result = $this->test_rss_feed($feed_url);
        
        wp_send_json($result);
    }
    
    public function import_feed() {
        check_ajax_referer('rssi_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Insufficient permissions');
        }
        
        $feed_id = intval($_POST['feed_id']);
        $result = $this->import_single_feed($feed_id);
        
        wp_send_json($result);
    }
    
    public function get_imports() {
        check_ajax_referer('rssi_nonce', 'nonce');
        
        $imports = $this->get_feeds_list();
        wp_send_json_success($imports);
    }
    
    public function delete_import() {
        check_ajax_referer('rssi_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Insufficient permissions');
        }
        
        $feed_id = intval($_POST['feed_id']);
        $result = $this->delete_feed($feed_id);
        
        wp_send_json($result);
    }
    
    public function start_import() {
        check_ajax_referer('rssi_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Insufficient permissions');
        }
        
        $feed_id = intval($_POST['feed_id']);
        $result = $this->start_feed_import($feed_id);
        
        wp_send_json($result);
    }
    
    public function stop_import() {
        check_ajax_referer('rssi_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Insufficient permissions');
        }
        
        $feed_id = intval($_POST['feed_id']);
        $result = $this->stop_feed_import($feed_id);
        
        wp_send_json($result);
    }
    
    public function scheduled_import() {
        $feeds = $this->get_active_feeds();
        
        foreach ($feeds as $feed) {
            $this->import_single_feed($feed['id']);
        }
    }
    
    private function test_rss_feed($feed_url) {
        $feed = fetch_feed($feed_url);
        
        if (is_wp_error($feed)) {
            return array('success' => false, 'message' => 'Invalid RSS feed: ' . $feed->get_error_message());
        }
        
        $items = $feed->get_items(0, 5);
        $item_count = count($items);
        
        if ($item_count === 0) {
            return array('success' => false, 'message' => 'No items found in RSS feed');
        }
        
        $sample_item = $items[0];
        
        return array(
            'success' => true,
            'message' => "RSS feed is valid. Found {$item_count} items.",
            'data' => array(
                'title' => $feed->get_title(),
                'description' => $feed->get_description(),
                'item_count' => $item_count,
                'sample_title' => $sample_item->get_title(),
                'sample_link' => $sample_item->get_link(),
                'sample_date' => $sample_item->get_date()
            )
        );
    }
    
    private function import_single_feed($feed_id) {
        $feed = $this->get_feed($feed_id);
        
        if (!$feed) {
            return array('success' => false, 'message' => 'Feed not found');
        }
        
        $rss_feed = fetch_feed($feed['url']);
        
        if (is_wp_error($rss_feed)) {
            $this->log_import('error', "Failed to fetch feed: {$rss_feed->get_error_message()}", $feed['name']);
            return array('success' => false, 'message' => 'Failed to fetch RSS feed');
        }
        
        $items = $rss_feed->get_items(0, $feed['max_items']);
        $imported_count = 0;
        $skipped_count = 0;
        
        foreach ($items as $item) {
            $post_data = $this->process_rss_item($item, $feed);
            
            if ($this->is_duplicate($post_data['title'], $post_data['content'])) {
                $skipped_count++;
                continue;
            }
            
            $post_id = $this->create_post($post_data, $feed);
            
            if ($post_id) {
                $imported_count++;
                $this->log_import('success', "Imported: {$post_data['title']}", $feed['name']);
            } else {
                $this->log_import('error', "Failed to import: {$post_data['title']}", $feed['name']);
            }
        }
        
        $this->log_import('success', "Import completed. Imported: {$imported_count}, Skipped: {$skipped_count}", $feed['name']);
        
        return array(
            'success' => true,
            'message' => "Import completed. Imported: {$imported_count}, Skipped: {$skipped_count}",
            'imported' => $imported_count,
            'skipped' => $skipped_count
        );
    }
    
    private function process_rss_item($item, $feed) {
        $title = $item->get_title();
        $content = $item->get_content();
        $excerpt = $item->get_description();
        $link = $item->get_link();
        $date = $item->get_date('Y-m-d H:i:s');
        
        // Process content if enabled
        if ($this->get_settings()['process_content']) {
            $content = $this->clean_content($content);
        }
        
        // Download images if enabled
        if ($this->get_settings()['download_images']) {
            $content = $this->process_images($content);
        }
        
        return array(
            'title' => $title,
            'content' => $content,
            'excerpt' => $excerpt,
            'link' => $link,
            'date' => $date,
            'author' => $feed['author'],
            'status' => $feed['status'],
            'categories' => $feed['categories']
        );
    }
    
    private function clean_content($content) {
        // Remove unwanted HTML tags
        $content = strip_tags($content, '<p><br><strong><em><ul><ol><li><a><img><h1><h2><h3><h4><h5><h6>');
        
        // Clean up whitespace
        $content = preg_replace('/\s+/', ' ', $content);
        
        // Remove empty paragraphs
        $content = preg_replace('/<p>\s*<\/p>/', '', $content);
        
        return trim($content);
    }
    
    private function process_images($content) {
        // Find images in content
        preg_match_all('/<img[^>]+src="([^"]+)"[^>]*>/i', $content, $matches);
        
        foreach ($matches[1] as $image_url) {
            $attachment_id = $this->download_image($image_url);
            
            if ($attachment_id) {
                $new_url = wp_get_attachment_url($attachment_id);
                $content = str_replace($image_url, $new_url, $content);
            }
        }
        
        return $content;
    }
    
    private function download_image($image_url) {
        $upload_dir = wp_upload_dir();
        $image_data = wp_remote_get($image_url);
        
        if (is_wp_error($image_data)) {
            return false;
        }
        
        $image_body = wp_remote_retrieve_body($image_data);
        $image_type = wp_remote_retrieve_header($image_data, 'content-type');
        
        if (!$image_body || !$image_type) {
            return false;
        }
        
        $filename = basename(parse_url($image_url, PHP_URL_PATH));
        if (!$filename) {
            $filename = 'imported-image-' . time() . '.jpg';
        }
        
        $file_path = $upload_dir['path'] . '/' . $filename;
        file_put_contents($file_path, $image_body);
        
        $attachment = array(
            'post_mime_type' => $image_type,
            'post_title' => sanitize_file_name($filename),
            'post_content' => '',
            'post_status' => 'inherit'
        );
        
        $attachment_id = wp_insert_attachment($attachment, $file_path);
        
        if ($attachment_id) {
            require_once(ABSPATH . 'wp-admin/includes/image.php');
            $attachment_data = wp_generate_attachment_metadata($attachment_id, $file_path);
            wp_update_attachment_metadata($attachment_id, $attachment_data);
        }
        
        return $attachment_id;
    }
    
    private function is_duplicate($title, $content) {
        $settings = $this->get_settings();
        
        if ($settings['duplicate_handling'] === 'create') {
            return false;
        }
        
        $existing_posts = get_posts(array(
            'post_type' => 'post',
            'post_status' => 'any',
            'meta_query' => array(
                array(
                    'key' => '_rss_import_title',
                    'value' => $title,
                    'compare' => '='
                )
            )
        ));
        
        return !empty($existing_posts);
    }
    
    private function create_post($post_data, $feed) {
        $post_id = wp_insert_post(array(
            'post_title' => $post_data['title'],
            'post_content' => $post_data['content'],
            'post_excerpt' => $post_data['excerpt'],
            'post_status' => $post_data['status'],
            'post_author' => $post_data['author'],
            'post_date' => $post_data['date'],
            'post_type' => 'post'
        ));
        
        if ($post_id) {
            // Add meta data
            update_post_meta($post_id, '_rss_import_title', $post_data['title']);
            update_post_meta($post_id, '_rss_import_link', $post_data['link']);
            update_post_meta($post_id, '_rss_import_feed', $feed['id']);
            
            // Add categories
            if (!empty($post_data['categories'])) {
                wp_set_post_categories($post_id, $post_data['categories']);
            }
        }
        
        return $post_id;
    }
    
    private function get_feeds_list() {
        return get_option('rssi_feeds', array());
    }
    
    private function get_feed($feed_id) {
        $feeds = $this->get_feeds_list();
        return isset($feeds[$feed_id]) ? $feeds[$feed_id] : false;
    }
    
    private function get_active_feeds() {
        $feeds = $this->get_feeds_list();
        return array_filter($feeds, function($feed) {
            return $feed['active'] == 1;
        });
    }
    
    private function delete_feed($feed_id) {
        $feeds = $this->get_feeds_list();
        
        if (isset($feeds[$feed_id])) {
            unset($feeds[$feed_id]);
            update_option('rssi_feeds', $feeds);
            return array('success' => true, 'message' => 'Feed deleted successfully');
        }
        
        return array('success' => false, 'message' => 'Feed not found');
    }
    
    private function start_feed_import($feed_id) {
        // Implementation for starting import
        return array('success' => true, 'message' => 'Import started');
    }
    
    private function stop_feed_import($feed_id) {
        // Implementation for stopping import
        return array('success' => true, 'message' => 'Import stopped');
    }
    
    private function log_import($status, $message, $feed_name = '') {
        $logs = get_option('rssi_import_logs', array());
        
        $logs[] = array(
            'time' => current_time('Y-m-d H:i:s'),
            'status' => $status,
            'message' => $message,
            'feed' => $feed_name
        );
        
        // Keep only last 100 logs
        if (count($logs) > 100) {
            $logs = array_slice($logs, -100);
        }
        
        update_option('rssi_import_logs', $logs);
    }
    
    private function get_import_logs() {
        return get_option('rssi_import_logs', array());
    }
    
    private function get_settings() {
        return wp_parse_args($this->options, array(
            'default_status' => 'draft',
            'default_author' => 1,
            'import_frequency' => 'daily',
            'duplicate_handling' => 'skip',
            'download_images' => 1,
            'process_content' => 1
        ));
    }
    
    private function get_active_feed_count() {
        $feeds = $this->get_feeds_list();
        return count(array_filter($feeds, function($feed) {
            return $feed['active'] == 1;
        }));
    }
    
    private function get_total_import_count() {
        $logs = $this->get_import_logs();
        return count(array_filter($logs, function($log) {
            return $log['status'] === 'success';
        }));
    }
    
    private function get_last_import_date() {
        $logs = $this->get_import_logs();
        $last_log = end($logs);
        return $last_log ? $last_log['time'] : 'Never';
    }
    
    public function sanitize_settings($input) {
        return $input;
    }
}

// Initialize the plugin
new RSSToWPImport();
