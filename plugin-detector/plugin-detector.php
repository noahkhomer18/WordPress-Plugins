<?php
/**
 * Plugin Name: Plugin Usage Detector
 * Plugin URI: https://github.com/yourusername/wordpress-plugins
 * Description: The plugin that detects what plugin is not in use. Not like active or anything. Like if you ever build any section with it, so you don't mess up your site by deleting it.
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://yourwebsite.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: plugin-detector
 * Domain Path: /languages
 * 
 * Based on Reddit request: "The plugin that's detects what plugin is not in use. Not like active or anything. Like if you ever build any section with it, so you don't mess up your site by deleting it."
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('PD_PLUGIN_URL', plugin_dir_url(__FILE__));
define('PD_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('PD_VERSION', '1.0.0');

/**
 * Main Plugin Usage Detector Class
 */
class PluginDetector {
    
    private $scan_results = array();
    private $plugin_usage = array();
    private $scan_options = array();
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('init', array($this, 'init'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_action('wp_ajax_pd_scan_plugins', array($this, 'ajax_scan_plugins'));
        add_action('wp_ajax_pd_get_plugin_details', array($this, 'ajax_get_plugin_details'));
        add_action('wp_ajax_pd_save_scan_results', array($this, 'ajax_save_scan_results'));
        add_action('wp_ajax_pd_export_results', array($this, 'ajax_export_results'));
        
        // Initialize scan options
        $this->init_scan_options();
    }
    
    /**
     * Initialize the plugin
     */
    public function init() {
        // Load text domain for translations
        load_plugin_textdomain('plugin-detector', false, dirname(plugin_basename(__FILE__)) . '/languages');
    }
    
    /**
     * Initialize scan options
     */
    private function init_scan_options() {
        $this->scan_options = get_option('plugin_detector_options', array(
            'scan_database' => true,
            'scan_files' => true,
            'scan_shortcodes' => true,
            'scan_widgets' => true,
            'scan_menus' => true,
            'scan_custom_fields' => true,
            'scan_theme_files' => true,
            'scan_uploads' => true,
            'scan_comments' => true,
            'scan_users' => true,
            'scan_options' => true,
            'scan_transients' => true,
            'scan_cron_jobs' => true,
            'scan_htaccess' => true,
            'scan_wp_config' => true,
            'deep_scan' => false,
            'include_inactive' => true,
            'include_mu_plugins' => true,
            'include_network_plugins' => true,
            'exclude_core_plugins' => true,
            'scan_timeout' => 300,
            'max_memory' => '256M'
        ));
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_management_page(
            __('Plugin Usage Detector', 'plugin-detector'),
            __('Plugin Detector', 'plugin-detector'),
            'manage_options',
            'plugin-detector',
            array($this, 'admin_page')
        );
    }
    
    /**
     * Enqueue admin scripts
     */
    public function enqueue_admin_scripts($hook) {
        if ($hook === 'tools_page_plugin-detector') {
            wp_enqueue_style('pd-admin-style', PD_PLUGIN_URL . 'assets/admin-style.css', array(), PD_VERSION);
            wp_enqueue_script('pd-admin-script', PD_PLUGIN_URL . 'assets/admin-script.js', array('jquery'), PD_VERSION, true);
            
            wp_localize_script('pd-admin-script', 'pd_ajax', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('pd_nonce'),
                'strings' => array(
                    'scanning' => __('Scanning plugins...', 'plugin-detector'),
                    'scan_complete' => __('Scan complete!', 'plugin-detector'),
                    'error' => __('An error occurred.', 'plugin-detector'),
                    'no_plugins' => __('No plugins found.', 'plugin-detector'),
                    'scanning_plugin' => __('Scanning plugin: ', 'plugin-detector'),
                    'found_usage' => __('Found usage in: ', 'plugin-detector'),
                    'no_usage' => __('No usage found.', 'plugin-detector')
                )
            ));
        }
    }
    
    /**
     * Admin page
     */
    public function admin_page() {
        ?>
        <div class="wrap">
            <h1><?php _e('Plugin Usage Detector', 'plugin-detector'); ?></h1>
            <p><?php _e('Detect which plugins are actually being used on your site, not just active ones.', 'plugin-detector'); ?></p>
            
            <div class="pd-admin-container">
                <div class="pd-admin-main">
                    <div class="pd-scan-section">
                        <h2><?php _e('Plugin Usage Scan', 'plugin-detector'); ?></h2>
                        
                        <div class="pd-scan-controls">
                            <button type="button" class="button button-primary" id="pd-start-scan">
                                <?php _e('Start Scan', 'plugin-detector'); ?>
                            </button>
                            <button type="button" class="button button-secondary" id="pd-stop-scan" style="display: none;">
                                <?php _e('Stop Scan', 'plugin-detector'); ?>
                            </button>
                            <button type="button" class="button button-secondary" id="pd-export-results">
                                <?php _e('Export Results', 'plugin-detector'); ?>
                            </button>
                        </div>
                        
                        <div class="pd-scan-progress" style="display: none;">
                            <div class="pd-progress-bar">
                                <div class="pd-progress-fill"></div>
                            </div>
                            <div class="pd-progress-text"><?php _e('Preparing scan...', 'plugin-detector'); ?></div>
                        </div>
                        
                        <div class="pd-scan-results" id="pd-scan-results">
                            <!-- Results will be populated here -->
                        </div>
                    </div>
                    
                    <div class="pd-settings-section">
                        <h2><?php _e('Scan Settings', 'plugin-detector'); ?></h2>
                        
                        <form id="pd-settings-form">
                            <table class="form-table">
                                <tr>
                                    <th scope="row"><?php _e('Scan Areas', 'plugin-detector'); ?></th>
                                    <td>
                                        <fieldset>
                                            <label>
                                                <input type="checkbox" name="scan_database" value="1" <?php checked($this->scan_options['scan_database'], 1); ?>>
                                                <?php _e('Database Tables', 'plugin-detector'); ?>
                                            </label><br>
                                            <label>
                                                <input type="checkbox" name="scan_files" value="1" <?php checked($this->scan_options['scan_files'], 1); ?>>
                                                <?php _e('File System', 'plugin-detector'); ?>
                                            </label><br>
                                            <label>
                                                <input type="checkbox" name="scan_shortcodes" value="1" <?php checked($this->scan_options['scan_shortcodes'], 1); ?>>
                                                <?php _e('Shortcodes', 'plugin-detector'); ?>
                                            </label><br>
                                            <label>
                                                <input type="checkbox" name="scan_widgets" value="1" <?php checked($this->scan_options['scan_widgets'], 1); ?>>
                                                <?php _e('Widgets', 'plugin-detector'); ?>
                                            </label><br>
                                            <label>
                                                <input type="checkbox" name="scan_menus" value="1" <?php checked($this->scan_options['scan_menus'], 1); ?>>
                                                <?php _e('Menus', 'plugin-detector'); ?>
                                            </label><br>
                                            <label>
                                                <input type="checkbox" name="scan_custom_fields" value="1" <?php checked($this->scan_options['scan_custom_fields'], 1); ?>>
                                                <?php _e('Custom Fields', 'plugin-detector'); ?>
                                            </label><br>
                                            <label>
                                                <input type="checkbox" name="scan_theme_files" value="1" <?php checked($this->scan_options['scan_theme_files'], 1); ?>>
                                                <?php _e('Theme Files', 'plugin-detector'); ?>
                                            </label><br>
                                            <label>
                                                <input type="checkbox" name="scan_uploads" value="1" <?php checked($this->scan_options['scan_uploads'], 1); ?>>
                                                <?php _e('Uploads Directory', 'plugin-detector'); ?>
                                            </label>
                                        </fieldset>
                                    </td>
                                </tr>
                                
                                <tr>
                                    <th scope="row"><?php _e('Advanced Options', 'plugin-detector'); ?></th>
                                    <td>
                                        <fieldset>
                                            <label>
                                                <input type="checkbox" name="deep_scan" value="1" <?php checked($this->scan_options['deep_scan'], 1); ?>>
                                                <?php _e('Deep Scan (slower but more thorough)', 'plugin-detector'); ?>
                                            </label><br>
                                            <label>
                                                <input type="checkbox" name="include_inactive" value="1" <?php checked($this->scan_options['include_inactive'], 1); ?>>
                                                <?php _e('Include Inactive Plugins', 'plugin-detector'); ?>
                                            </label><br>
                                            <label>
                                                <input type="checkbox" name="include_mu_plugins" value="1" <?php checked($this->scan_options['include_mu_plugins'], 1); ?>>
                                                <?php _e('Include Must-Use Plugins', 'plugin-detector'); ?>
                                            </label><br>
                                            <label>
                                                <input type="checkbox" name="include_network_plugins" value="1" <?php checked($this->scan_options['include_network_plugins'], 1); ?>>
                                                <?php _e('Include Network Plugins', 'plugin-detector'); ?>
                                            </label><br>
                                            <label>
                                                <input type="checkbox" name="exclude_core_plugins" value="1" <?php checked($this->scan_options['exclude_core_plugins'], 1); ?>>
                                                <?php _e('Exclude Core Plugins', 'plugin-detector'); ?>
                                            </label>
                                        </fieldset>
                                    </td>
                                </tr>
                                
                                <tr>
                                    <th scope="row">
                                        <label for="scan_timeout"><?php _e('Scan Timeout (seconds)', 'plugin-detector'); ?></label>
                                    </th>
                                    <td>
                                        <input type="number" id="scan_timeout" name="scan_timeout" value="<?php echo esc_attr($this->scan_options['scan_timeout']); ?>" min="30" max="600">
                                        <p class="description"><?php _e('Maximum time to spend on each scan operation.', 'plugin-detector'); ?></p>
                                    </td>
                                </tr>
                                
                                <tr>
                                    <th scope="row">
                                        <label for="max_memory"><?php _e('Maximum Memory', 'plugin-detector'); ?></label>
                                    </th>
                                    <td>
                                        <select id="max_memory" name="max_memory">
                                            <option value="128M" <?php selected($this->scan_options['max_memory'], '128M'); ?>>128M</option>
                                            <option value="256M" <?php selected($this->scan_options['max_memory'], '256M'); ?>>256M</option>
                                            <option value="512M" <?php selected($this->scan_options['max_memory'], '512M'); ?>>512M</option>
                                            <option value="1G" <?php selected($this->scan_options['max_memory'], '1G'); ?>>1G</option>
                                        </select>
                                        <p class="description"><?php _e('Maximum memory to use during scanning.', 'plugin-detector'); ?></p>
                                    </td>
                                </tr>
                            </table>
                            
                            <div class="pd-settings-actions">
                                <button type="submit" class="button button-primary"><?php _e('Save Settings', 'plugin-detector'); ?></button>
                                <button type="button" class="button button-secondary" id="pd-reset-settings"><?php _e('Reset to Defaults', 'plugin-detector'); ?></button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <div class="pd-admin-sidebar">
                    <div class="pd-info-box">
                        <h3><?php _e('How It Works', 'plugin-detector'); ?></h3>
                        <p><?php _e('This plugin scans your WordPress site to find actual usage of plugins, not just whether they are active.', 'plugin-detector'); ?></p>
                        <ul>
                            <li><?php _e('Scans database for plugin data', 'plugin-detector'); ?></li>
                            <li><?php _e('Checks files for plugin references', 'plugin-detector'); ?></li>
                            <li><?php _e('Finds shortcodes and widgets', 'plugin-detector'); ?></li>
                            <li><?php _e('Analyzes custom fields and menus', 'plugin-detector'); ?></li>
                            <li><?php _e('Reports unused plugins safely', 'plugin-detector'); ?></li>
                        </ul>
                    </div>
                    
                    <div class="pd-stats-box">
                        <h3><?php _e('Site Statistics', 'plugin-detector'); ?></h3>
                        <div class="pd-stats">
                            <div class="pd-stat-item">
                                <span class="pd-stat-label"><?php _e('Total Plugins:', 'plugin-detector'); ?></span>
                                <span class="pd-stat-value"><?php echo count(get_plugins()); ?></span>
                            </div>
                            <div class="pd-stat-item">
                                <span class="pd-stat-label"><?php _e('Active Plugins:', 'plugin-detector'); ?></span>
                                <span class="pd-stat-value"><?php echo count(get_option('active_plugins', array())); ?></span>
                            </div>
                            <div class="pd-stat-item">
                                <span class="pd-stat-label"><?php _e('Must-Use Plugins:', 'plugin-detector'); ?></span>
                                <span class="pd-stat-value"><?php echo count(get_mu_plugins()); ?></span>
                            </div>
                            <div class="pd-stat-item">
                                <span class="pd-stat-label"><?php _e('Network Plugins:', 'plugin-detector'); ?></span>
                                <span class="pd-stat-value"><?php echo is_multisite() ? count(get_site_option('active_sitewide_plugins', array())) : 0; ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
    
    /**
     * AJAX handler for scanning plugins
     */
    public function ajax_scan_plugins() {
        check_ajax_referer('pd_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Insufficient permissions.', 'plugin-detector'));
        }
        
        // Set memory and time limits
        ini_set('memory_limit', $this->scan_options['max_memory']);
        set_time_limit($this->scan_options['scan_timeout']);
        
        // Get all plugins
        $all_plugins = get_plugins();
        $active_plugins = get_option('active_plugins', array());
        $mu_plugins = get_mu_plugins();
        $network_plugins = is_multisite() ? get_site_option('active_sitewide_plugins', array()) : array();
        
        $plugins_to_scan = array();
        
        // Add active plugins
        foreach ($active_plugins as $plugin) {
            if (isset($all_plugins[$plugin])) {
                $plugins_to_scan[$plugin] = $all_plugins[$plugin];
            }
        }
        
        // Add inactive plugins if setting is enabled
        if ($this->scan_options['include_inactive']) {
            foreach ($all_plugins as $plugin => $plugin_data) {
                if (!in_array($plugin, $active_plugins)) {
                    $plugins_to_scan[$plugin] = $plugin_data;
                }
            }
        }
        
        // Add must-use plugins if setting is enabled
        if ($this->scan_options['include_mu_plugins']) {
            foreach ($mu_plugins as $plugin => $plugin_data) {
                $plugins_to_scan[$plugin] = $plugin_data;
            }
        }
        
        // Add network plugins if setting is enabled
        if ($this->scan_options['include_network_plugins'] && is_multisite()) {
            foreach ($network_plugins as $plugin => $timestamp) {
                if (isset($all_plugins[$plugin])) {
                    $plugins_to_scan[$plugin] = $all_plugins[$plugin];
                }
            }
        }
        
        // Exclude core plugins if setting is enabled
        if ($this->scan_options['exclude_core_plugins']) {
            $core_plugins = array(
                'akismet/akismet.php',
                'hello.php'
            );
            
            foreach ($core_plugins as $core_plugin) {
                unset($plugins_to_scan[$core_plugin]);
            }
        }
        
        $scan_results = array();
        $total_plugins = count($plugins_to_scan);
        $current_plugin = 0;
        
        foreach ($plugins_to_scan as $plugin => $plugin_data) {
            $current_plugin++;
            $progress = round(($current_plugin / $total_plugins) * 100);
            
            // Send progress update
            wp_send_json_success(array(
                'progress' => $progress,
                'current_plugin' => $plugin_data['Name'],
                'total_plugins' => $total_plugins,
                'current_number' => $current_plugin,
                'scanning' => true
            ));
            
            // Scan this plugin
            $plugin_usage = $this->scan_plugin_usage($plugin, $plugin_data);
            $scan_results[$plugin] = $plugin_usage;
        }
        
        // Save results
        update_option('plugin_detector_results', $scan_results);
        
        // Send final results
        wp_send_json_success(array(
            'progress' => 100,
            'scanning' => false,
            'results' => $scan_results,
            'message' => __('Scan complete!', 'plugin-detector')
        ));
    }
    
    /**
     * Scan plugin usage
     */
    private function scan_plugin_usage($plugin, $plugin_data) {
        $usage = array(
            'plugin' => $plugin,
            'name' => $plugin_data['Name'],
            'version' => $plugin_data['Version'],
            'active' => is_plugin_active($plugin),
            'usage_found' => false,
            'usage_locations' => array(),
            'database_tables' => array(),
            'files' => array(),
            'shortcodes' => array(),
            'widgets' => array(),
            'menus' => array(),
            'custom_fields' => array(),
            'theme_files' => array(),
            'uploads' => array(),
            'comments' => array(),
            'users' => array(),
            'options' => array(),
            'transients' => array(),
            'cron_jobs' => array(),
            'htaccess' => array(),
            'wp_config' => array(),
            'risk_level' => 'low',
            'recommendations' => array()
        );
        
        // Extract plugin slug
        $plugin_slug = dirname($plugin);
        $plugin_main_file = basename($plugin);
        
        // Scan database tables
        if ($this->scan_options['scan_database']) {
            $usage['database_tables'] = $this->scan_database_tables($plugin_slug);
        }
        
        // Scan files
        if ($this->scan_options['scan_files']) {
            $usage['files'] = $this->scan_files($plugin_slug);
        }
        
        // Scan shortcodes
        if ($this->scan_options['scan_shortcodes']) {
            $usage['shortcodes'] = $this->scan_shortcodes($plugin_slug);
        }
        
        // Scan widgets
        if ($this->scan_options['scan_widgets']) {
            $usage['widgets'] = $this->scan_widgets($plugin_slug);
        }
        
        // Scan menus
        if ($this->scan_options['scan_menus']) {
            $usage['menus'] = $this->scan_menus($plugin_slug);
        }
        
        // Scan custom fields
        if ($this->scan_options['scan_custom_fields']) {
            $usage['custom_fields'] = $this->scan_custom_fields($plugin_slug);
        }
        
        // Scan theme files
        if ($this->scan_options['scan_theme_files']) {
            $usage['theme_files'] = $this->scan_theme_files($plugin_slug);
        }
        
        // Scan uploads
        if ($this->scan_options['scan_uploads']) {
            $usage['uploads'] = $this->scan_uploads($plugin_slug);
        }
        
        // Scan comments
        if ($this->scan_options['scan_comments']) {
            $usage['comments'] = $this->scan_comments($plugin_slug);
        }
        
        // Scan users
        if ($this->scan_options['scan_users']) {
            $usage['users'] = $this->scan_users($plugin_slug);
        }
        
        // Scan options
        if ($this->scan_options['scan_options']) {
            $usage['options'] = $this->scan_options($plugin_slug);
        }
        
        // Scan transients
        if ($this->scan_options['scan_transients']) {
            $usage['transients'] = $this->scan_transients($plugin_slug);
        }
        
        // Scan cron jobs
        if ($this->scan_options['scan_cron_jobs']) {
            $usage['cron_jobs'] = $this->scan_cron_jobs($plugin_slug);
        }
        
        // Scan .htaccess
        if ($this->scan_options['scan_htaccess']) {
            $usage['htaccess'] = $this->scan_htaccess($plugin_slug);
        }
        
        // Scan wp-config.php
        if ($this->scan_options['scan_wp_config']) {
            $usage['wp_config'] = $this->scan_wp_config($plugin_slug);
        }
        
        // Determine if usage was found
        $usage['usage_found'] = !empty($usage['database_tables']) || 
                                !empty($usage['files']) || 
                                !empty($usage['shortcodes']) || 
                                !empty($usage['widgets']) || 
                                !empty($usage['menus']) || 
                                !empty($usage['custom_fields']) || 
                                !empty($usage['theme_files']) || 
                                !empty($usage['uploads']) || 
                                !empty($usage['comments']) || 
                                !empty($usage['users']) || 
                                !empty($usage['options']) || 
                                !empty($usage['transients']) || 
                                !empty($usage['cron_jobs']) || 
                                !empty($usage['htaccess']) || 
                                !empty($usage['wp_config']);
        
        // Determine risk level
        if ($usage['usage_found']) {
            $usage['risk_level'] = 'high';
            $usage['recommendations'][] = __('Plugin is being used. Do not delete.', 'plugin-detector');
        } else {
            $usage['risk_level'] = 'low';
            $usage['recommendations'][] = __('Plugin appears unused. Safe to deactivate and test.', 'plugin-detector');
        }
        
        return $usage;
    }
    
    /**
     * Scan database tables
     */
    private function scan_database_tables($plugin_slug) {
        global $wpdb;
        
        $tables = array();
        $plugin_tables = $wpdb->get_results("SHOW TABLES LIKE '%{$plugin_slug}%'", ARRAY_N);
        
        foreach ($plugin_tables as $table) {
            $tables[] = $table[0];
        }
        
        return $tables;
    }
    
    /**
     * Scan files
     */
    private function scan_files($plugin_slug) {
        $files = array();
        $upload_dir = wp_upload_dir();
        $plugin_dir = WP_PLUGIN_DIR . '/' . $plugin_slug;
        
        if (is_dir($plugin_dir)) {
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($plugin_dir));
            foreach ($iterator as $file) {
                if ($file->isFile()) {
                    $files[] = $file->getPathname();
                }
            }
        }
        
        return $files;
    }
    
    /**
     * Scan shortcodes
     */
    private function scan_shortcodes($plugin_slug) {
        global $wpdb;
        
        $shortcodes = array();
        $posts = $wpdb->get_results($wpdb->prepare("
            SELECT ID, post_title, post_content 
            FROM {$wpdb->posts} 
            WHERE post_content LIKE %s 
            AND post_status = 'publish'
        ", '%[' . $plugin_slug . '%'));
        
        foreach ($posts as $post) {
            $shortcodes[] = array(
                'post_id' => $post->ID,
                'post_title' => $post->post_title,
                'content' => $post->post_content
            );
        }
        
        return $shortcodes;
    }
    
    /**
     * Scan widgets
     */
    private function scan_widgets($plugin_slug) {
        $widgets = array();
        $sidebars_widgets = get_option('sidebars_widgets', array());
        
        foreach ($sidebars_widgets as $sidebar => $widgets_list) {
            if (is_array($widgets_list)) {
                foreach ($widgets_list as $widget) {
                    if (strpos($widget, $plugin_slug) !== false) {
                        $widgets[] = array(
                            'sidebar' => $sidebar,
                            'widget' => $widget
                        );
                    }
                }
            }
        }
        
        return $widgets;
    }
    
    /**
     * Scan menus
     */
    private function scan_menus($plugin_slug) {
        $menus = array();
        $menu_locations = get_nav_menu_locations();
        
        foreach ($menu_locations as $location => $menu_id) {
            $menu_items = wp_get_nav_menu_items($menu_id);
            if ($menu_items) {
                foreach ($menu_items as $item) {
                    if (strpos($item->url, $plugin_slug) !== false) {
                        $menus[] = array(
                            'location' => $location,
                            'menu_id' => $menu_id,
                            'item' => $item
                        );
                    }
                }
            }
        }
        
        return $menus;
    }
    
    /**
     * Scan custom fields
     */
    private function scan_custom_fields($plugin_slug) {
        global $wpdb;
        
        $custom_fields = array();
        $meta = $wpdb->get_results($wpdb->prepare("
            SELECT post_id, meta_key, meta_value 
            FROM {$wpdb->postmeta} 
            WHERE meta_key LIKE %s 
            OR meta_value LIKE %s
        ", '%' . $plugin_slug . '%', '%' . $plugin_slug . '%'));
        
        foreach ($meta as $field) {
            $custom_fields[] = array(
                'post_id' => $field->post_id,
                'meta_key' => $field->meta_key,
                'meta_value' => $field->meta_value
            );
        }
        
        return $custom_fields;
    }
    
    /**
     * Scan theme files
     */
    private function scan_theme_files($plugin_slug) {
        $theme_files = array();
        $theme_dir = get_template_directory();
        $child_theme_dir = get_stylesheet_directory();
        
        $directories = array($theme_dir);
        if ($child_theme_dir !== $theme_dir) {
            $directories[] = $child_theme_dir;
        }
        
        foreach ($directories as $dir) {
            if (is_dir($dir)) {
                $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
                foreach ($iterator as $file) {
                    if ($file->isFile() && in_array($file->getExtension(), array('php', 'css', 'js'))) {
                        $content = file_get_contents($file->getPathname());
                        if (strpos($content, $plugin_slug) !== false) {
                            $theme_files[] = $file->getPathname();
                        }
                    }
                }
            }
        }
        
        return $theme_files;
    }
    
    /**
     * Scan uploads
     */
    private function scan_uploads($plugin_slug) {
        $uploads = array();
        $upload_dir = wp_upload_dir();
        $plugin_upload_dir = $upload_dir['basedir'] . '/' . $plugin_slug;
        
        if (is_dir($plugin_upload_dir)) {
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($plugin_upload_dir));
            foreach ($iterator as $file) {
                if ($file->isFile()) {
                    $uploads[] = $file->getPathname();
                }
            }
        }
        
        return $uploads;
    }
    
    /**
     * Scan comments
     */
    private function scan_comments($plugin_slug) {
        global $wpdb;
        
        $comments = array();
        $comment_meta = $wpdb->get_results($wpdb->prepare("
            SELECT comment_id, meta_key, meta_value 
            FROM {$wpdb->commentmeta} 
            WHERE meta_key LIKE %s 
            OR meta_value LIKE %s
        ", '%' . $plugin_slug . '%', '%' . $plugin_slug . '%'));
        
        foreach ($comment_meta as $meta) {
            $comments[] = array(
                'comment_id' => $meta->comment_id,
                'meta_key' => $meta->meta_key,
                'meta_value' => $meta->meta_value
            );
        }
        
        return $comments;
    }
    
    /**
     * Scan users
     */
    private function scan_users($plugin_slug) {
        global $wpdb;
        
        $users = array();
        $user_meta = $wpdb->get_results($wpdb->prepare("
            SELECT user_id, meta_key, meta_value 
            FROM {$wpdb->usermeta} 
            WHERE meta_key LIKE %s 
            OR meta_value LIKE %s
        ", '%' . $plugin_slug . '%', '%' . $plugin_slug . '%'));
        
        foreach ($user_meta as $meta) {
            $users[] = array(
                'user_id' => $meta->user_id,
                'meta_key' => $meta->meta_key,
                'meta_value' => $meta->meta_value
            );
        }
        
        return $users;
    }
    
    /**
     * Scan options
     */
    private function scan_options($plugin_slug) {
        global $wpdb;
        
        $options = array();
        $option_meta = $wpdb->get_results($wpdb->prepare("
            SELECT option_name, option_value 
            FROM {$wpdb->options} 
            WHERE option_name LIKE %s 
            OR option_value LIKE %s
        ", '%' . $plugin_slug . '%', '%' . $plugin_slug . '%'));
        
        foreach ($option_meta as $option) {
            $options[] = array(
                'option_name' => $option->option_name,
                'option_value' => $option->option_value
            );
        }
        
        return $options;
    }
    
    /**
     * Scan transients
     */
    private function scan_transients($plugin_slug) {
        global $wpdb;
        
        $transients = array();
        $transient_meta = $wpdb->get_results($wpdb->prepare("
            SELECT option_name, option_value 
            FROM {$wpdb->options} 
            WHERE option_name LIKE %s 
            OR option_value LIKE %s
        ", '%_transient_' . $plugin_slug . '%', '%' . $plugin_slug . '%'));
        
        foreach ($transient_meta as $transient) {
            $transients[] = array(
                'option_name' => $transient->option_name,
                'option_value' => $transient->option_value
            );
        }
        
        return $transients;
    }
    
    /**
     * Scan cron jobs
     */
    private function scan_cron_jobs($plugin_slug) {
        $cron_jobs = array();
        $cron = get_option('cron', array());
        
        foreach ($cron as $timestamp => $hooks) {
            if (is_array($hooks)) {
                foreach ($hooks as $hook => $jobs) {
                    if (strpos($hook, $plugin_slug) !== false) {
                        $cron_jobs[] = array(
                            'timestamp' => $timestamp,
                            'hook' => $hook,
                            'jobs' => $jobs
                        );
                    }
                }
            }
        }
        
        return $cron_jobs;
    }
    
    /**
     * Scan .htaccess
     */
    private function scan_htaccess($plugin_slug) {
        $htaccess = array();
        $htaccess_file = ABSPATH . '.htaccess';
        
        if (file_exists($htaccess_file)) {
            $content = file_get_contents($htaccess_file);
            if (strpos($content, $plugin_slug) !== false) {
                $htaccess[] = $htaccess_file;
            }
        }
        
        return $htaccess;
    }
    
    /**
     * Scan wp-config.php
     */
    private function scan_wp_config($plugin_slug) {
        $wp_config = array();
        $wp_config_file = ABSPATH . 'wp-config.php';
        
        if (file_exists($wp_config_file)) {
            $content = file_get_contents($wp_config_file);
            if (strpos($content, $plugin_slug) !== false) {
                $wp_config[] = $wp_config_file;
            }
        }
        
        return $wp_config;
    }
    
    /**
     * AJAX handler for getting plugin details
     */
    public function ajax_get_plugin_details() {
        check_ajax_referer('pd_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Insufficient permissions.', 'plugin-detector'));
        }
        
        $plugin = sanitize_text_field($_POST['plugin']);
        $results = get_option('plugin_detector_results', array());
        
        if (isset($results[$plugin])) {
            wp_send_json_success($results[$plugin]);
        } else {
            wp_send_json_error(__('Plugin details not found.', 'plugin-detector'));
        }
    }
    
    /**
     * AJAX handler for saving scan results
     */
    public function ajax_save_scan_results() {
        check_ajax_referer('pd_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Insufficient permissions.', 'plugin-detector'));
        }
        
        $results = $_POST['results'];
        update_option('plugin_detector_results', $results);
        
        wp_send_json_success(__('Results saved successfully!', 'plugin-detector'));
    }
    
    /**
     * AJAX handler for exporting results
     */
    public function ajax_export_results() {
        check_ajax_referer('pd_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Insufficient permissions.', 'plugin-detector'));
        }
        
        $results = get_option('plugin_detector_results', array());
        $export_data = array(
            'scan_date' => current_time('mysql'),
            'site_url' => get_site_url(),
            'results' => $results
        );
        
        $json_data = json_encode($export_data, JSON_PRETTY_PRINT);
        $filename = 'plugin-detector-results-' . date('Y-m-d-H-i-s') . '.json';
        
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        echo $json_data;
        exit;
    }
}

// Initialize the plugin
new PluginDetector();
