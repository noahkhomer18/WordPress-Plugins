<?php
/**
 * Plugin Name: Site Change Log
 * Plugin URI: https://github.com/yourusername/wordpress-plugins
 * Description: Keep a record of site changes, plugin installations, and modifications. Track why plugins were installed and what they're used for.
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://yourwebsite.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: site-change-log
 * Domain Path: /languages
 * 
 * Based on Reddit request: "I wish there was a plugin that let one keep a record of site changes, etc. Like a record of why a plugin was installed, what it's used for..."
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('SCL_PLUGIN_URL', plugin_dir_url(__FILE__));
define('SCL_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('SCL_VERSION', '1.0.0');

/**
 * Main Site Change Log Plugin Class
 */
class SiteChangeLog {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('init', array($this, 'init'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        
        // Hook into plugin activation/deactivation
        add_action('activated_plugin', array($this, 'log_plugin_activation'));
        add_action('deactivated_plugin', array($this, 'log_plugin_deactivation'));
        
        // Hook into theme changes
        add_action('switch_theme', array($this, 'log_theme_change'));
        
        // Hook into WordPress updates
        add_action('upgrader_process_complete', array($this, 'log_core_update'), 10, 2);
    }
    
    /**
     * Initialize the plugin
     */
    public function init() {
        // Create database table on activation
        register_activation_hook(__FILE__, array($this, 'create_tables'));
        
        // Load text domain for translations
        load_plugin_textdomain('site-change-log', false, dirname(plugin_basename(__FILE__)) . '/languages');
    }
    
    /**
     * Create database tables
     */
    public function create_tables() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'site_change_log';
        
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            change_type varchar(50) NOT NULL,
            change_description text NOT NULL,
            change_reason text,
            user_id bigint(20) NOT NULL,
            change_date datetime DEFAULT CURRENT_TIMESTAMP,
            metadata longtext,
            PRIMARY KEY (id)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
        
        // Log the plugin activation itself
        $this->log_change('plugin_activation', 'Site Change Log plugin activated', 'Initial setup and database table creation');
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_management_page(
            __('Site Change Log', 'site-change-log'),
            __('Change Log', 'site-change-log'),
            'manage_options',
            'site-change-log',
            array($this, 'admin_page')
        );
    }
    
    /**
     * Enqueue admin scripts and styles
     */
    public function enqueue_admin_scripts($hook) {
        if ($hook !== 'tools_page_site-change-log') {
            return;
        }
        
        wp_enqueue_style('scl-admin-style', SCL_PLUGIN_URL . 'assets/admin-style.css', array(), SCL_VERSION);
        wp_enqueue_script('scl-admin-script', SCL_PLUGIN_URL . 'assets/admin-script.js', array('jquery'), SCL_VERSION, true);
    }
    
    /**
     * Admin page content
     */
    public function admin_page() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'site_change_log';
        
        // Handle form submissions
        if (isset($_POST['add_change']) && wp_verify_nonce($_POST['scl_nonce'], 'add_change')) {
            $this->add_manual_change();
        }
        
        // Get change log entries
        $entries = $wpdb->get_results("SELECT * FROM $table_name ORDER BY change_date DESC LIMIT 50");
        
        ?>
        <div class="wrap">
            <h1><?php _e('Site Change Log', 'site-change-log'); ?></h1>
            <p><?php _e('Track all changes made to your WordPress site, including plugin installations, theme changes, and custom modifications.', 'site-change-log'); ?></p>
            
            <!-- Add New Change Form -->
            <div class="scl-add-change">
                <h2><?php _e('Add Manual Change Entry', 'site-change-log'); ?></h2>
                <form method="post" action="">
                    <?php wp_nonce_field('add_change', 'scl_nonce'); ?>
                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="change_type"><?php _e('Change Type', 'site-change-log'); ?></label>
                            </th>
                            <td>
                                <select name="change_type" id="change_type" required>
                                    <option value=""><?php _e('Select Change Type', 'site-change-log'); ?></option>
                                    <option value="plugin_installation"><?php _e('Plugin Installation', 'site-change-log'); ?></option>
                                    <option value="plugin_removal"><?php _e('Plugin Removal', 'site-change-log'); ?></option>
                                    <option value="theme_change"><?php _e('Theme Change', 'site-change-log'); ?></option>
                                    <option value="custom_modification"><?php _e('Custom Modification', 'site-change-log'); ?></option>
                                    <option value="content_update"><?php _e('Content Update', 'site-change-log'); ?></option>
                                    <option value="other"><?php _e('Other', 'site-change-log'); ?></option>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="change_description"><?php _e('Description', 'site-change-log'); ?></label>
                            </th>
                            <td>
                                <textarea name="change_description" id="change_description" rows="3" cols="50" required placeholder="<?php _e('Describe what was changed...', 'site-change-log'); ?>"></textarea>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="change_reason"><?php _e('Reason/Purpose', 'site-change-log'); ?></label>
                            </th>
                            <td>
                                <textarea name="change_reason" id="change_reason" rows="3" cols="50" placeholder="<?php _e('Why was this change made? What problem does it solve?', 'site-change-log'); ?>"></textarea>
                            </td>
                        </tr>
                    </table>
                    <?php submit_button(__('Add Change Entry', 'site-change-log')); ?>
                </form>
            </div>
            
            <!-- Change Log Display -->
            <div class="scl-change-log">
                <h2><?php _e('Recent Changes', 'site-change-log'); ?></h2>
                <div class="scl-entries">
                    <?php if (empty($entries)): ?>
                        <p><?php _e('No changes recorded yet.', 'site-change-log'); ?></p>
                    <?php else: ?>
                        <?php foreach ($entries as $entry): ?>
                            <div class="scl-entry">
                                <div class="scl-entry-header">
                                    <span class="scl-change-type scl-type-<?php echo esc_attr($entry->change_type); ?>">
                                        <?php echo esc_html($this->get_change_type_label($entry->change_type)); ?>
                                    </span>
                                    <span class="scl-change-date">
                                        <?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($entry->change_date))); ?>
                                    </span>
                                </div>
                                <div class="scl-entry-content">
                                    <h4><?php echo esc_html($entry->change_description); ?></h4>
                                    <?php if (!empty($entry->change_reason)): ?>
                                        <p class="scl-reason"><strong><?php _e('Reason:', 'site-change-log'); ?></strong> <?php echo esc_html($entry->change_reason); ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
    }
    
    /**
     * Add manual change entry
     */
    private function add_manual_change() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'site_change_log';
        
        $change_type = sanitize_text_field($_POST['change_type']);
        $change_description = sanitize_textarea_field($_POST['change_description']);
        $change_reason = sanitize_textarea_field($_POST['change_reason']);
        
        $wpdb->insert(
            $table_name,
            array(
                'change_type' => $change_type,
                'change_description' => $change_description,
                'change_reason' => $change_reason,
                'user_id' => get_current_user_id(),
                'change_date' => current_time('mysql')
            )
        );
        
        if ($wpdb->insert_id) {
            add_action('admin_notices', function() {
                echo '<div class="notice notice-success"><p>' . __('Change entry added successfully!', 'site-change-log') . '</p></div>';
            });
        }
    }
    
    /**
     * Log plugin activation
     */
    public function log_plugin_activation($plugin) {
        $plugin_data = get_plugin_data(WP_PLUGIN_DIR . '/' . $plugin);
        $this->log_change(
            'plugin_activation',
            sprintf(__('Plugin "%s" activated', 'site-change-log'), $plugin_data['Name']),
            sprintf(__('Plugin version: %s', 'site-change-log'), $plugin_data['Version'])
        );
    }
    
    /**
     * Log plugin deactivation
     */
    public function log_plugin_deactivation($plugin) {
        $plugin_data = get_plugin_data(WP_PLUGIN_DIR . '/' . $plugin);
        $this->log_change(
            'plugin_deactivation',
            sprintf(__('Plugin "%s" deactivated', 'site-change-log'), $plugin_data['Name']),
            __('Plugin was deactivated by user', 'site-change-log')
        );
    }
    
    /**
     * Log theme change
     */
    public function log_theme_change($new_theme) {
        $this->log_change(
            'theme_change',
            sprintf(__('Theme changed to "%s"', 'site-change-log'), $new_theme->get('Name')),
            sprintf(__('New theme version: %s', 'site-change-log'), $new_theme->get('Version'))
        );
    }
    
    /**
     * Log WordPress core updates
     */
    public function log_core_update($upgrader, $options) {
        if ($options['type'] === 'core') {
            $this->log_change(
                'core_update',
                sprintf(__('WordPress updated to version %s', 'site-change-log'), get_bloginfo('version')),
                __('Automatic core update', 'site-change-log')
            );
        }
    }
    
    /**
     * Log a change
     */
    private function log_change($type, $description, $reason = '') {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'site_change_log';
        
        $wpdb->insert(
            $table_name,
            array(
                'change_type' => $type,
                'change_description' => $description,
                'change_reason' => $reason,
                'user_id' => get_current_user_id(),
                'change_date' => current_time('mysql')
            )
        );
    }
    
    /**
     * Get change type label
     */
    private function get_change_type_label($type) {
        $labels = array(
            'plugin_activation' => __('Plugin Activated', 'site-change-log'),
            'plugin_deactivation' => __('Plugin Deactivated', 'site-change-log'),
            'plugin_installation' => __('Plugin Installation', 'site-change-log'),
            'plugin_removal' => __('Plugin Removal', 'site-change-log'),
            'theme_change' => __('Theme Change', 'site-change-log'),
            'core_update' => __('WordPress Update', 'site-change-log'),
            'custom_modification' => __('Custom Modification', 'site-change-log'),
            'content_update' => __('Content Update', 'site-change-log'),
            'other' => __('Other', 'site-change-log')
        );
        
        return isset($labels[$type]) ? $labels[$type] : ucfirst(str_replace('_', ' ', $type));
    }
}

// Initialize the plugin
new SiteChangeLog();
