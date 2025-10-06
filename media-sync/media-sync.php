<?php
/**
 * Plugin Name: Media Sync
 * Plugin URI: https://github.com/yourusername/wordpress-plugins
 * Description: Synchronize media files and maintain ID references between staging and production environments. Smartly syncs media while keeping references intact.
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://yourwebsite.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: media-sync
 * Domain Path: /languages
 * 
 * Based on Reddit request: "Something to synchronize media between sites (ie staging → prod). Not just copy the uploads folder but synchronize media ID references."
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('MS_PLUGIN_URL', plugin_dir_url(__FILE__));
define('MS_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('MS_VERSION', '1.0.0');

/**
 * Main Media Sync Plugin Class
 */
class MediaSync {
    
    private $source_site = '';
    private $sync_log = array();
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('init', array($this, 'init'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_action('wp_ajax_ms_test_connection', array($this, 'ajax_test_connection'));
        add_action('wp_ajax_ms_sync_media', array($this, 'ajax_sync_media'));
        add_action('wp_ajax_ms_get_sync_log', array($this, 'ajax_get_sync_log'));
        add_action('wp_ajax_ms_update_references', array($this, 'ajax_update_references'));
    }
    
    /**
     * Initialize the plugin
     */
    public function init() {
        // Load text domain for translations
        load_plugin_textdomain('media-sync', false, dirname(plugin_basename(__FILE__)) . '/languages');
        
        // Create sync log table
        $this->create_sync_log_table();
    }
    
    /**
     * Create sync log table
     */
    private function create_sync_log_table() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'media_sync_log';
        
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE IF NOT EXISTS $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            source_id bigint(20) NOT NULL,
            target_id bigint(20) NOT NULL,
            sync_type varchar(50) NOT NULL,
            sync_status varchar(20) NOT NULL,
            sync_date datetime DEFAULT CURRENT_TIMESTAMP,
            error_message text,
            file_path varchar(500),
            file_size bigint(20),
            PRIMARY KEY (id),
            KEY source_id (source_id),
            KEY target_id (target_id),
            KEY sync_status (sync_status)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_management_page(
            __('Media Sync', 'media-sync'),
            __('Media Sync', 'media-sync'),
            'manage_options',
            'media-sync',
            array($this, 'admin_page')
        );
    }
    
    /**
     * Enqueue admin scripts and styles
     */
    public function enqueue_admin_scripts($hook) {
        if ($hook !== 'tools_page_media-sync') {
            return;
        }
        
        wp_enqueue_style('ms-admin-style', MS_PLUGIN_URL . 'assets/admin-style.css', array(), MS_VERSION);
        wp_enqueue_script('ms-admin-script', MS_PLUGIN_URL . 'assets/admin-script.js', array('jquery'), MS_VERSION, true);
        
        wp_localize_script('ms-admin-script', 'ms_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('ms_nonce'),
            'strings' => array(
                'testing_connection' => __('Testing connection...', 'media-sync'),
                'connection_success' => __('Connection successful!', 'media-sync'),
                'connection_failed' => __('Connection failed. Please check your settings.', 'media-sync'),
                'syncing_media' => __('Syncing media files...', 'media-sync'),
                'sync_complete' => __('Sync complete!', 'media-sync'),
                'updating_references' => __('Updating content references...', 'media-sync'),
                'references_updated' => __('Content references updated!', 'media-sync'),
                'error' => __('An error occurred. Please try again.', 'media-sync'),
                'confirm_sync' => __('Are you sure you want to sync media? This may take a while.', 'media-sync')
            )
        ));
    }
    
    /**
     * Admin page content
     */
    public function admin_page() {
        $sync_log = $this->get_sync_log();
        ?>
        <div class="wrap">
            <h1><?php _e('Media Sync', 'media-sync'); ?></h1>
            <p><?php _e('Synchronize media files between staging and production environments while maintaining ID references.', 'media-sync'); ?></p>
            
            <div class="ms-dashboard">
                <!-- Connection Settings -->
                <div class="ms-settings">
                    <h2><?php _e('Source Site Settings', 'media-sync'); ?></h2>
                    <form id="ms-connection-form">
                        <table class="form-table">
                            <tr>
                                <th scope="row">
                                    <label for="source_url"><?php _e('Source Site URL', 'media-sync'); ?></label>
                                </th>
                                <td>
                                    <input type="url" id="source_url" name="source_url" class="regular-text" 
                                           placeholder="https://staging.yoursite.com" required>
                                    <p class="description"><?php _e('Enter the URL of your staging or source site.', 'media-sync'); ?></p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="api_key"><?php _e('API Key', 'media-sync'); ?></label>
                                </th>
                                <td>
                                    <input type="text" id="api_key" name="api_key" class="regular-text" required>
                                    <p class="description"><?php _e('API key for authentication with the source site.', 'media-sync'); ?></p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="sync_mode"><?php _e('Sync Mode', 'media-sync'); ?></label>
                                </th>
                                <td>
                                    <select id="sync_mode" name="sync_mode">
                                        <option value="full"><?php _e('Full Sync (All Media)', 'media-sync'); ?></option>
                                        <option value="incremental"><?php _e('Incremental Sync (New/Modified)', 'media-sync'); ?></option>
                                        <option value="selective"><?php _e('Selective Sync (Choose Files)', 'media-sync'); ?></option>
                                    </select>
                                    <p class="description"><?php _e('Choose how to sync media files.', 'media-sync'); ?></p>
                                </td>
                            </tr>
                        </table>
                        
                        <div class="ms-connection-actions">
                            <button type="button" id="ms-test-connection" class="button">
                                <?php _e('Test Connection', 'media-sync'); ?>
                            </button>
                            <span id="ms-connection-status" class="ms-status"></span>
                        </div>
                    </form>
                </div>
                
                <!-- Sync Controls -->
                <div class="ms-sync-controls">
                    <h2><?php _e('Media Synchronization', 'media-sync'); ?></h2>
                    
                    <div class="ms-sync-options">
                        <label>
                            <input type="checkbox" id="ms-sync-images" checked>
                            <?php _e('Sync Images', 'media-sync'); ?>
                        </label>
                        <label>
                            <input type="checkbox" id="ms-sync-documents" checked>
                            <?php _e('Sync Documents', 'media-sync'); ?>
                        </label>
                        <label>
                            <input type="checkbox" id="ms-sync-videos" checked>
                            <?php _e('Sync Videos', 'media-sync'); ?>
                        </label>
                        <label>
                            <input type="checkbox" id="ms-update-references" checked>
                            <?php _e('Update Content References', 'media-sync'); ?>
                        </label>
                        <label>
                            <input type="checkbox" id="ms-backup-existing">
                            <?php _e('Backup Existing Files', 'media-sync'); ?>
                        </label>
                    </div>
                    
                    <div class="ms-sync-actions">
                        <button id="ms-start-sync" class="button button-primary button-large" disabled>
                            <?php _e('Start Sync', 'media-sync'); ?>
                        </button>
                        <button id="ms-stop-sync" class="button button-secondary" style="display: none;">
                            <?php _e('Stop Sync', 'media-sync'); ?>
                        </button>
                    </div>
                    
                    <div id="ms-sync-progress" class="ms-progress" style="display: none;">
                        <div class="ms-progress-bar">
                            <div class="ms-progress-fill"></div>
                        </div>
                        <p class="ms-progress-text"><?php _e('Preparing sync...', 'media-sync'); ?></p>
                        <div class="ms-progress-details">
                            <span id="ms-synced-count">0</span> / <span id="ms-total-count">0</span> files
                        </div>
                    </div>
                </div>
                
                <!-- Sync Log -->
                <div class="ms-sync-log">
                    <h2><?php _e('Sync Log', 'media-sync'); ?></h2>
                    <div class="ms-log-controls">
                        <button id="ms-refresh-log" class="button"><?php _e('Refresh Log', 'media-sync'); ?></button>
                        <button id="ms-clear-log" class="button"><?php _e('Clear Log', 'media-sync'); ?></button>
                    </div>
                    <div id="ms-log-content" class="ms-log-content">
                        <?php $this->display_sync_log($sync_log); ?>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
    
    /**
     * AJAX handler for testing connection
     */
    public function ajax_test_connection() {
        check_ajax_referer('ms_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Insufficient permissions.', 'media-sync'));
        }
        
        $source_url = sanitize_url($_POST['source_url']);
        $api_key = sanitize_text_field($_POST['api_key']);
        
        if (empty($source_url) || empty($api_key)) {
            wp_send_json_error(__('Please provide both source URL and API key.', 'media-sync'));
        }
        
        // Test connection to source site
        $response = wp_remote_get($source_url . '/wp-json/media-sync/v1/test', array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type' => 'application/json'
            ),
            'timeout' => 30
        ));
        
        if (is_wp_error($response)) {
            wp_send_json_error($response->get_error_message());
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        if ($status_code !== 200) {
            wp_send_json_error(__('Connection failed. Please check your URL and API key.', 'media-sync'));
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if (!$data || !isset($data['success'])) {
            wp_send_json_error(__('Invalid response from source site.', 'media-sync'));
        }
        
        wp_send_json_success(array(
            'message' => __('Connection successful!', 'media-sync'),
            'source_info' => $data
        ));
    }
    
    /**
     * AJAX handler for media sync
     */
    public function ajax_sync_media() {
        check_ajax_referer('ms_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Insufficient permissions.', 'media-sync'));
        }
        
        $source_url = sanitize_url($_POST['source_url']);
        $api_key = sanitize_text_field($_POST['api_key']);
        $sync_mode = sanitize_text_field($_POST['sync_mode']);
        $sync_options = array(
            'images' => isset($_POST['sync_images']) ? (bool) $_POST['sync_images'] : true,
            'documents' => isset($_POST['sync_documents']) ? (bool) $_POST['sync_documents'] : true,
            'videos' => isset($_POST['sync_videos']) ? (bool) $_POST['sync_videos'] : true,
            'update_references' => isset($_POST['update_references']) ? (bool) $_POST['update_references'] : true,
            'backup_existing' => isset($_POST['backup_existing']) ? (bool) $_POST['backup_existing'] : false
        );
        
        // Get media list from source
        $media_list = $this->get_source_media_list($source_url, $api_key, $sync_mode);
        
        if (is_wp_error($media_list)) {
            wp_send_json_error($media_list->get_error_message());
        }
        
        // Start sync process
        $sync_results = $this->sync_media_files($media_list, $source_url, $api_key, $sync_options);
        
        wp_send_json_success($sync_results);
    }
    
    /**
     * AJAX handler for getting sync log
     */
    public function ajax_get_sync_log() {
        check_ajax_referer('ms_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Insufficient permissions.', 'media-sync'));
        }
        
        $sync_log = $this->get_sync_log();
        wp_send_json_success($sync_log);
    }
    
    /**
     * AJAX handler for updating references
     */
    public function ajax_update_references() {
        check_ajax_referer('ms_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Insufficient permissions.', 'media-sync'));
        }
        
        $source_url = sanitize_url($_POST['source_url']);
        $api_key = sanitize_text_field($_POST['api_key']);
        
        $reference_updates = $this->update_content_references($source_url, $api_key);
        
        wp_send_json_success($reference_updates);
    }
    
    /**
     * Get media list from source site
     */
    private function get_source_media_list($source_url, $api_key, $sync_mode) {
        $endpoint = $source_url . '/wp-json/media-sync/v1/media-list';
        
        $response = wp_remote_get($endpoint, array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type' => 'application/json'
            ),
            'timeout' => 60
        ));
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if (!$data || !isset($data['media'])) {
            return new WP_Error('invalid_response', __('Invalid response from source site.', 'media-sync'));
        }
        
        return $data['media'];
    }
    
    /**
     * Sync media files
     */
    private function sync_media_files($media_list, $source_url, $api_key, $options) {
        $synced_count = 0;
        $error_count = 0;
        $skipped_count = 0;
        
        foreach ($media_list as $media_item) {
            $result = $this->sync_single_media($media_item, $source_url, $api_key, $options);
            
            if ($result['success']) {
                $synced_count++;
            } elseif ($result['skipped']) {
                $skipped_count++;
            } else {
                $error_count++;
            }
            
            // Log sync result
            $this->log_sync_result($media_item['id'], $result);
        }
        
        return array(
            'synced_count' => $synced_count,
            'error_count' => $error_count,
            'skipped_count' => $skipped_count,
            'total_count' => count($media_list)
        );
    }
    
    /**
     * Sync single media file
     */
    private function sync_single_media($media_item, $source_url, $api_key, $options) {
        global $wpdb;
        
        // Check if media already exists
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_title = %s",
            $media_item['title']
        ));
        
        if ($existing) {
            return array('success' => false, 'skipped' => true, 'message' => 'Already exists');
        }
        
        // Download file from source
        $file_content = $this->download_file_from_source($media_item['url'], $api_key);
        
        if (is_wp_error($file_content)) {
            return array('success' => false, 'skipped' => false, 'message' => $file_content->get_error_message());
        }
        
        // Upload file to current site
        $upload_result = $this->upload_file_to_site($file_content, $media_item);
        
        if (is_wp_error($upload_result)) {
            return array('success' => false, 'skipped' => false, 'message' => $upload_result->get_error_message());
        }
        
        return array('success' => true, 'skipped' => false, 'message' => 'Synced successfully');
    }
    
    /**
     * Download file from source site
     */
    private function download_file_from_source($file_url, $api_key) {
        $response = wp_remote_get($file_url, array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_key
            ),
            'timeout' => 60
        ));
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        $body = wp_remote_retrieve_body($response);
        if (empty($body)) {
            return new WP_Error('empty_file', __('Downloaded file is empty.', 'media-sync'));
        }
        
        return $body;
    }
    
    /**
     * Upload file to current site
     */
    private function upload_file_to_site($file_content, $media_item) {
        $upload_dir = wp_upload_dir();
        $filename = basename($media_item['url']);
        $file_path = $upload_dir['path'] . '/' . $filename;
        
        // Write file to uploads directory
        if (file_put_contents($file_path, $file_content) === false) {
            return new WP_Error('write_failed', __('Failed to write file to uploads directory.', 'media-sync'));
        }
        
        // Create attachment post
        $attachment = array(
            'post_mime_type' => $media_item['mime_type'],
            'post_title' => $media_item['title'],
            'post_content' => $media_item['description'],
            'post_status' => 'inherit'
        );
        
        $attachment_id = wp_insert_attachment($attachment, $file_path);
        
        if (is_wp_error($attachment_id)) {
            return $attachment_id;
        }
        
        // Generate attachment metadata
        require_once(ABSPATH . 'wp-admin/includes/image.php');
        $attachment_data = wp_generate_attachment_metadata($attachment_id, $file_path);
        wp_update_attachment_metadata($attachment_id, $attachment_data);
        
        return $attachment_id;
    }
    
    /**
     * Update content references
     */
    private function update_content_references($source_url, $api_key) {
        // Get mapping of old IDs to new IDs
        $id_mapping = $this->get_id_mapping($source_url, $api_key);
        
        // Update post content
        $this->update_post_content_references($id_mapping);
        
        // Update custom fields
        $this->update_custom_field_references($id_mapping);
        
        // Update Elementor content
        $this->update_elementor_references($id_mapping);
        
        return array('updated' => true);
    }
    
    /**
     * Get ID mapping from source to target
     */
    private function get_id_mapping($source_url, $api_key) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'media_sync_log';
        $mapping = array();
        
        $results = $wpdb->get_results("
            SELECT source_id, target_id 
            FROM $table_name 
            WHERE sync_status = 'success'
        ");
        
        foreach ($results as $result) {
            $mapping[$result->source_id] = $result->target_id;
        }
        
        return $mapping;
    }
    
    /**
     * Update post content references
     */
    private function update_post_content_references($id_mapping) {
        global $wpdb;
        
        foreach ($id_mapping as $old_id => $new_id) {
            // Update wp-image-{id} classes
            $wpdb->query($wpdb->prepare("
                UPDATE {$wpdb->posts} 
                SET post_content = REPLACE(post_content, %s, %s)
                WHERE post_content LIKE %s
            ", "wp-image-{$old_id}", "wp-image-{$new_id}", "%wp-image-{$old_id}%"));
            
            // Update attachment URLs
            $old_url = wp_get_attachment_url($old_id);
            $new_url = wp_get_attachment_url($new_id);
            
            if ($old_url && $new_url) {
                $wpdb->query($wpdb->prepare("
                    UPDATE {$wpdb->posts} 
                    SET post_content = REPLACE(post_content, %s, %s)
                    WHERE post_content LIKE %s
                ", $old_url, $new_url, "%{$old_url}%"));
            }
        }
    }
    
    /**
     * Update custom field references
     */
    private function update_custom_field_references($id_mapping) {
        global $wpdb;
        
        foreach ($id_mapping as $old_id => $new_id) {
            $wpdb->query($wpdb->prepare("
                UPDATE {$wpdb->postmeta} 
                SET meta_value = REPLACE(meta_value, %s, %s)
                WHERE meta_value LIKE %s
            ", $old_id, $new_id, "%{$old_id}%"));
        }
    }
    
    /**
     * Update Elementor references
     */
    private function update_elementor_references($id_mapping) {
        global $wpdb;
        
        foreach ($id_mapping as $old_id => $new_id) {
            $wpdb->query($wpdb->prepare("
                UPDATE {$wpdb->postmeta} 
                SET meta_value = REPLACE(meta_value, %s, %s)
                WHERE meta_key = '_elementor_data' 
                AND meta_value LIKE %s
            ", $old_id, $new_id, "%{$old_id}%"));
        }
    }
    
    /**
     * Log sync result
     */
    private function log_sync_result($source_id, $result) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'media_sync_log';
        
        $wpdb->insert(
            $table_name,
            array(
                'source_id' => $source_id,
                'target_id' => $result['target_id'] ?? 0,
                'sync_type' => 'media_sync',
                'sync_status' => $result['success'] ? 'success' : 'error',
                'error_message' => $result['message'] ?? '',
                'file_path' => $result['file_path'] ?? '',
                'file_size' => $result['file_size'] ?? 0
            )
        );
    }
    
    /**
     * Get sync log
     */
    private function get_sync_log() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'media_sync_log';
        
        return $wpdb->get_results("
            SELECT * FROM $table_name 
            ORDER BY sync_date DESC 
            LIMIT 100
        ");
    }
    
    /**
     * Display sync log
     */
    private function display_sync_log($sync_log) {
        if (empty($sync_log)) {
            echo '<p>' . __('No sync operations yet.', 'media-sync') . '</p>';
            return;
        }
        
        echo '<table class="widefat fixed striped">';
        echo '<thead><tr>';
        echo '<th>' . __('Date', 'media-sync') . '</th>';
        echo '<th>' . __('Source ID', 'media-sync') . '</th>';
        echo '<th>' . __('Target ID', 'media-sync') . '</th>';
        echo '<th>' . __('Status', 'media-sync') . '</th>';
        echo '<th>' . __('Message', 'media-sync') . '</th>';
        echo '</tr></thead>';
        echo '<tbody>';
        
        foreach ($sync_log as $log_entry) {
            $status_class = $log_entry->sync_status === 'success' ? 'ms-success' : 'ms-error';
            echo '<tr>';
            echo '<td>' . esc_html($log_entry->sync_date) . '</td>';
            echo '<td>' . esc_html($log_entry->source_id) . '</td>';
            echo '<td>' . esc_html($log_entry->target_id) . '</td>';
            echo '<td><span class="ms-status ' . $status_class . '">' . esc_html($log_entry->sync_status) . '</span></td>';
            echo '<td>' . esc_html($log_entry->error_message) . '</td>';
            echo '</tr>';
        }
        
        echo '</tbody></table>';
    }
}

// Initialize the plugin
new MediaSync();
