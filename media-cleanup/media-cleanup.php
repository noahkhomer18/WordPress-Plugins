<?php
/**
 * Plugin Name: Media Cleanup
 * Plugin URI: https://github.com/yourusername/wordpress-plugins
 * Description: Identify and safely delete unused images and media files. Detects orphaned media even in custom fields and page builders like Elementor.
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://yourwebsite.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: media-cleanup
 * Domain Path: /languages
 * 
 * Based on Reddit request: "I would like a plugin that helps me identify and delete unused images in the media library in Elementor."
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('MC_PLUGIN_URL', plugin_dir_url(__FILE__));
define('MC_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('MC_VERSION', '1.0.0');

/**
 * Main Media Cleanup Plugin Class
 */
class MediaCleanup {
    
    private $unused_media = array();
    private $scan_results = array();
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('init', array($this, 'init'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_action('wp_ajax_mc_scan_media', array($this, 'ajax_scan_media'));
        add_action('wp_ajax_mc_delete_media', array($this, 'ajax_delete_media'));
        add_action('wp_ajax_mc_get_media_details', array($this, 'ajax_get_media_details'));
    }
    
    /**
     * Initialize the plugin
     */
    public function init() {
        // Load text domain for translations
        load_plugin_textdomain('media-cleanup', false, dirname(plugin_basename(__FILE__)) . '/languages');
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_media_page(
            __('Media Cleanup', 'media-cleanup'),
            __('Cleanup', 'media-cleanup'),
            'manage_options',
            'media-cleanup',
            array($this, 'admin_page')
        );
    }
    
    /**
     * Enqueue admin scripts and styles
     */
    public function enqueue_admin_scripts($hook) {
        if ($hook !== 'upload_page_media-cleanup') {
            return;
        }
        
        wp_enqueue_style('mc-admin-style', MC_PLUGIN_URL . 'assets/admin-style.css', array(), MC_VERSION);
        wp_enqueue_script('mc-admin-script', MC_PLUGIN_URL . 'assets/admin-script.js', array('jquery'), MC_VERSION, true);
        
        wp_localize_script('mc-admin-script', 'mc_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('mc_nonce'),
            'strings' => array(
                'scanning' => __('Scanning media files...', 'media-cleanup'),
                'scan_complete' => __('Scan complete!', 'media-cleanup'),
                'deleting' => __('Deleting selected files...', 'media-cleanup'),
                'delete_complete' => __('Deletion complete!', 'media-cleanup'),
                'confirm_delete' => __('Are you sure you want to delete the selected files? This action cannot be undone.', 'media-cleanup'),
                'no_unused_media' => __('No unused media files found!', 'media-cleanup'),
                'error' => __('An error occurred. Please try again.', 'media-cleanup')
            )
        ));
    }
    
    /**
     * Admin page content
     */
    public function admin_page() {
        ?>
        <div class="wrap">
            <h1><?php _e('Media Cleanup', 'media-cleanup'); ?></h1>
            <p><?php _e('Identify and safely delete unused images and media files. This tool scans your content for media references to find orphaned files.', 'media-cleanup'); ?></p>
            
            <div class="mc-dashboard">
                <!-- Statistics Cards -->
                <div class="mc-stats">
                    <div class="mc-stat-card">
                        <h3><?php echo $this->get_total_media_count(); ?></h3>
                        <p><?php _e('Total Media Files', 'media-cleanup'); ?></p>
                    </div>
                    <div class="mc-stat-card">
                        <h3 id="mc-unused-count">-</h3>
                        <p><?php _e('Unused Files', 'media-cleanup'); ?></p>
                    </div>
                    <div class="mc-stat-card">
                        <h3 id="mc-potential-savings">-</h3>
                        <p><?php _e('Potential Savings', 'media-cleanup'); ?></p>
                    </div>
                </div>
                
                <!-- Scan Controls -->
                <div class="mc-scan-controls">
                    <h2><?php _e('Scan for Unused Media', 'media-cleanup'); ?></h2>
                    <p><?php _e('Click the button below to scan your site for unused media files. This may take a few minutes for large sites.', 'media-cleanup'); ?></p>
                    
                    <div class="mc-scan-options">
                        <label>
                            <input type="checkbox" id="mc-scan-posts" checked>
                            <?php _e('Scan Posts and Pages', 'media-cleanup'); ?>
                        </label>
                        <label>
                            <input type="checkbox" id="mc-scan-custom-fields" checked>
                            <?php _e('Scan Custom Fields', 'media-cleanup'); ?>
                        </label>
                        <label>
                            <input type="checkbox" id="mc-scan-elementor" checked>
                            <?php _e('Scan Elementor Content', 'media-cleanup'); ?>
                        </label>
                        <label>
                            <input type="checkbox" id="mc-scan-theme-files" checked>
                            <?php _e('Scan Theme Files', 'media-cleanup'); ?>
                        </label>
                    </div>
                    
                    <button id="mc-start-scan" class="button button-primary button-large">
                        <?php _e('Start Scan', 'media-cleanup'); ?>
                    </button>
                    
                    <div id="mc-scan-progress" class="mc-progress" style="display: none;">
                        <div class="mc-progress-bar">
                            <div class="mc-progress-fill"></div>
                        </div>
                        <p class="mc-progress-text"><?php _e('Scanning...', 'media-cleanup'); ?></p>
                    </div>
                </div>
                
                <!-- Results -->
                <div id="mc-results" class="mc-results" style="display: none;">
                    <h2><?php _e('Scan Results', 'media-cleanup'); ?></h2>
                    <div class="mc-results-actions">
                        <button id="mc-select-all" class="button"><?php _e('Select All', 'media-cleanup'); ?></button>
                        <button id="mc-deselect-all" class="button"><?php _e('Deselect All', 'media-cleanup'); ?></button>
                        <button id="mc-delete-selected" class="button button-danger" disabled>
                            <?php _e('Delete Selected', 'media-cleanup'); ?>
                        </button>
                    </div>
                    <div id="mc-results-list" class="mc-results-list">
                        <!-- Results will be populated via AJAX -->
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
    
    /**
     * AJAX handler for media scanning
     */
    public function ajax_scan_media() {
        check_ajax_referer('mc_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Insufficient permissions.', 'media-cleanup'));
        }
        
        $scan_posts = isset($_POST['scan_posts']) ? (bool) $_POST['scan_posts'] : true;
        $scan_custom_fields = isset($_POST['scan_custom_fields']) ? (bool) $_POST['scan_custom_fields'] : true;
        $scan_elementor = isset($_POST['scan_elementor']) ? (bool) $_POST['scan_elementor'] : true;
        $scan_theme_files = isset($_POST['scan_theme_files']) ? (bool) $_POST['scan_theme_files'] : true;
        
        $unused_media = $this->scan_for_unused_media($scan_posts, $scan_custom_fields, $scan_elementor, $scan_theme_files);
        
        wp_send_json_success(array(
            'unused_media' => $unused_media,
            'total_found' => count($unused_media),
            'total_size' => $this->calculate_total_size($unused_media)
        ));
    }
    
    /**
     * AJAX handler for media deletion
     */
    public function ajax_delete_media() {
        check_ajax_referer('mc_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Insufficient permissions.', 'media-cleanup'));
        }
        
        $media_ids = isset($_POST['media_ids']) ? array_map('intval', $_POST['media_ids']) : array();
        $deleted_count = 0;
        $deleted_size = 0;
        $errors = array();
        
        foreach ($media_ids as $media_id) {
            $attachment = get_post($media_id);
            if (!$attachment || $attachment->post_type !== 'attachment') {
                continue;
            }
            
            $file_path = get_attached_file($media_id);
            $file_size = $file_path ? filesize($file_path) : 0;
            
            if (wp_delete_attachment($media_id, true)) {
                $deleted_count++;
                $deleted_size += $file_size;
            } else {
                $errors[] = sprintf(__('Failed to delete attachment ID %d', 'media-cleanup'), $media_id);
            }
        }
        
        wp_send_json_success(array(
            'deleted_count' => $deleted_count,
            'deleted_size' => $deleted_size,
            'errors' => $errors
        ));
    }
    
    /**
     * AJAX handler for media details
     */
    public function ajax_get_media_details() {
        check_ajax_referer('mc_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Insufficient permissions.', 'media-cleanup'));
        }
        
        $media_id = intval($_POST['media_id']);
        $attachment = get_post($media_id);
        
        if (!$attachment || $attachment->post_type !== 'attachment') {
            wp_send_json_error(__('Invalid media ID.', 'media-cleanup'));
        }
        
        $file_path = get_attached_file($media_id);
        $file_size = $file_path ? filesize($file_path) : 0;
        $file_url = wp_get_attachment_url($media_id);
        $thumbnail = wp_get_attachment_image($media_id, 'thumbnail');
        
        wp_send_json_success(array(
            'id' => $media_id,
            'title' => $attachment->post_title,
            'filename' => basename($file_path),
            'file_size' => $file_size,
            'file_url' => $file_url,
            'thumbnail' => $thumbnail,
            'date' => $attachment->post_date,
            'author' => get_the_author_meta('display_name', $attachment->post_author)
        ));
    }
    
    /**
     * Scan for unused media files
     */
    private function scan_for_unused_media($scan_posts = true, $scan_custom_fields = true, $scan_elementor = true, $scan_theme_files = true) {
        $unused_media = array();
        $all_media = get_posts(array(
            'post_type' => 'attachment',
            'post_status' => 'inherit',
            'numberposts' => -1,
            'fields' => 'ids'
        ));
        
        $used_media = array();
        
        if ($scan_posts) {
            $used_media = array_merge($used_media, $this->scan_posts_for_media());
        }
        
        if ($scan_custom_fields) {
            $used_media = array_merge($used_media, $this->scan_custom_fields_for_media());
        }
        
        if ($scan_elementor) {
            $used_media = array_merge($used_media, $this->scan_elementor_for_media());
        }
        
        if ($scan_theme_files) {
            $used_media = array_merge($used_media, $this->scan_theme_files_for_media());
        }
        
        // Find unused media
        foreach ($all_media as $media_id) {
            if (!in_array($media_id, $used_media)) {
                $unused_media[] = $media_id;
            }
        }
        
        return $unused_media;
    }
    
    /**
     * Scan posts and pages for media references
     */
    private function scan_posts_for_media() {
        global $wpdb;
        
        $used_media = array();
        
        // Get all post content
        $posts = $wpdb->get_results("SELECT ID, post_content FROM {$wpdb->posts} WHERE post_status = 'publish'");
        
        foreach ($posts as $post) {
            // Find attachment IDs in content
            preg_match_all('/wp-image-(\d+)/', $post->post_content, $matches);
            if (!empty($matches[1])) {
                $used_media = array_merge($used_media, $matches[1]);
            }
            
            // Find attachment URLs
            preg_match_all('/wp-content\/uploads\/[^"\']*\.(jpg|jpeg|png|gif|webp|svg|pdf|doc|docx|mp4|mp3|wav|avi|mov)/i', $post->post_content, $url_matches);
            if (!empty($url_matches[0])) {
                foreach ($url_matches[0] as $url) {
                    $attachment_id = attachment_url_to_postid($url);
                    if ($attachment_id) {
                        $used_media[] = $attachment_id;
                    }
                }
            }
        }
        
        return array_unique($used_media);
    }
    
    /**
     * Scan custom fields for media references
     */
    private function scan_custom_fields_for_media() {
        global $wpdb;
        
        $used_media = array();
        
        // Get all meta values that might contain media references
        $meta_values = $wpdb->get_results("
            SELECT meta_value 
            FROM {$wpdb->postmeta} 
            WHERE meta_value LIKE '%wp-content/uploads%' 
            OR meta_value LIKE '%wp-image-%'
            OR meta_value REGEXP '[0-9]+'
        ");
        
        foreach ($meta_values as $meta) {
            // Find attachment URLs
            preg_match_all('/wp-content\/uploads\/[^"\']*\.(jpg|jpeg|png|gif|webp|svg|pdf|doc|docx|mp4|mp3|wav|avi|mov)/i', $meta->meta_value, $url_matches);
            if (!empty($url_matches[0])) {
                foreach ($url_matches[0] as $url) {
                    $attachment_id = attachment_url_to_postid($url);
                    if ($attachment_id) {
                        $used_media[] = $attachment_id;
                    }
                }
            }
            
            // Find numeric IDs that might be attachment IDs
            preg_match_all('/\b(\d+)\b/', $meta->meta_value, $id_matches);
            if (!empty($id_matches[1])) {
                foreach ($id_matches[1] as $id) {
                    $attachment = get_post($id);
                    if ($attachment && $attachment->post_type === 'attachment') {
                        $used_media[] = $id;
                    }
                }
            }
        }
        
        return array_unique($used_media);
    }
    
    /**
     * Scan Elementor content for media references
     */
    private function scan_elementor_for_media() {
        global $wpdb;
        
        $used_media = array();
        
        // Get Elementor meta data
        $elementor_data = $wpdb->get_results("
            SELECT meta_value 
            FROM {$wpdb->postmeta} 
            WHERE meta_key = '_elementor_data'
        ");
        
        foreach ($elementor_data as $data) {
            $elementor_content = json_decode($data->meta_value, true);
            if ($elementor_content) {
                $used_media = array_merge($used_media, $this->extract_media_from_elementor_data($elementor_content));
            }
        }
        
        return array_unique($used_media);
    }
    
    /**
     * Extract media IDs from Elementor data structure
     */
    private function extract_media_from_elementor_data($data) {
        $media_ids = array();
        
        if (is_array($data)) {
            foreach ($data as $item) {
                if (isset($item['settings'])) {
                    foreach ($item['settings'] as $key => $value) {
                        if (is_string($value) && (strpos($value, 'wp-content/uploads') !== false || is_numeric($value))) {
                            if (is_numeric($value)) {
                                $media_ids[] = intval($value);
                            } else {
                                $attachment_id = attachment_url_to_postid($value);
                                if ($attachment_id) {
                                    $media_ids[] = $attachment_id;
                                }
                            }
                        }
                    }
                }
                
                if (isset($item['elements'])) {
                    $media_ids = array_merge($media_ids, $this->extract_media_from_elementor_data($item['elements']));
                }
            }
        }
        
        return $media_ids;
    }
    
    /**
     * Scan theme files for media references
     */
    private function scan_theme_files_for_media() {
        $used_media = array();
        $theme_dir = get_template_directory();
        $files = $this->get_php_files($theme_dir);
        
        foreach ($files as $file) {
            $content = file_get_contents($file);
            if ($content) {
                // Find attachment URLs in theme files
                preg_match_all('/wp-content\/uploads\/[^"\']*\.(jpg|jpeg|png|gif|webp|svg|pdf|doc|docx|mp4|mp3|wav|avi|mov)/i', $content, $url_matches);
                if (!empty($url_matches[0])) {
                    foreach ($url_matches[0] as $url) {
                        $attachment_id = attachment_url_to_postid($url);
                        if ($attachment_id) {
                            $used_media[] = $attachment_id;
                        }
                    }
                }
            }
        }
        
        return array_unique($used_media);
    }
    
    /**
     * Get all PHP files in a directory
     */
    private function get_php_files($dir) {
        $files = array();
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
        
        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $files[] = $file->getPathname();
            }
        }
        
        return $files;
    }
    
    /**
     * Calculate total size of media files
     */
    private function calculate_total_size($media_ids) {
        $total_size = 0;
        
        foreach ($media_ids as $media_id) {
            $file_path = get_attached_file($media_id);
            if ($file_path && file_exists($file_path)) {
                $total_size += filesize($file_path);
            }
        }
        
        return $total_size;
    }
    
    /**
     * Format file size
     */
    private function format_file_size($bytes) {
        $units = array('B', 'KB', 'MB', 'GB', 'TB');
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        
        $bytes /= pow(1024, $pow);
        
        return round($bytes, 2) . ' ' . $units[$pow];
    }
    
    /**
     * Get total media count
     */
    private function get_total_media_count() {
        $count = wp_count_posts('attachment');
        return $count->inherit;
    }
}

// Initialize the plugin
new MediaCleanup();
