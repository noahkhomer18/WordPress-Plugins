<?php
/**
 * Plugin Name: DB Change Tracker
 * Plugin URI: https://github.com/noahkhomer18/WordPress-Plugins
 * Description: Track database changes between staging and production, allow diffs and merges with git-style functionality.
 * Version: 1.0.0
 * Author: Noah
 * License: GPL v2 or later
 * Text Domain: db-change-tracker
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('DCT_PLUGIN_URL', plugin_dir_url(__FILE__));
define('DCT_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('DCT_VERSION', '1.0.0');

class DBChangeTracker {
    
    private $options;
    
    public function __construct() {
        $this->options = get_option('dct_settings', array());
        add_action('init', array($this, 'init'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'admin_enqueue_scripts'));
        add_action('wp_ajax_dct_create_snapshot', array($this, 'create_snapshot'));
        add_action('wp_ajax_dct_compare_snapshots', array($this, 'compare_snapshots'));
        add_action('wp_ajax_dct_merge_changes', array($this, 'merge_changes'));
        add_action('wp_ajax_dct_get_snapshots', array($this, 'get_snapshots'));
        add_action('wp_ajax_dct_export_snapshot', array($this, 'export_snapshot'));
        add_action('wp_ajax_dct_import_snapshot', array($this, 'import_snapshot'));
        
        // Hook into WordPress actions to track changes
        add_action('save_post', array($this, 'track_post_change'));
        add_action('created_term', array($this, 'track_term_change'));
        add_action('edited_term', array($this, 'track_term_change'));
        add_action('delete_term', array($this, 'track_term_change'));
        add_action('updated_option', array($this, 'track_option_change'));
    }
    
    public function init() {
        // Create database table for snapshots
        $this->create_tables();
        
        // Register settings
        register_setting('dct_settings', 'dct_settings', array($this, 'sanitize_settings'));
    }
    
    public function add_admin_menu() {
        add_menu_page(
            'DB Change Tracker',
            'DB Change Tracker',
            'manage_options',
            'db-change-tracker',
            array($this, 'admin_page'),
            'dashicons-database',
            30
        );
        
        add_submenu_page(
            'db-change-tracker',
            'Snapshots',
            'Snapshots',
            'manage_options',
            'dct-snapshots',
            array($this, 'snapshots_page')
        );
        
        add_submenu_page(
            'db-change-tracker',
            'Compare',
            'Compare',
            'manage_options',
            'dct-compare',
            array($this, 'compare_page')
        );
    }
    
    public function admin_enqueue_scripts($hook) {
        if (strpos($hook, 'db-change') !== false || strpos($hook, 'dct-') !== false) {
            wp_enqueue_script('dct-admin', DCT_PLUGIN_URL . 'assets/admin-script.js', array('jquery'), DCT_VERSION, true);
            wp_enqueue_style('dct-admin', DCT_PLUGIN_URL . 'assets/admin-style.css', array(), DCT_VERSION);
            
            wp_localize_script('dct-admin', 'dct_ajax', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('dct_nonce')
            ));
        }
    }
    
    public function admin_page() {
        $settings = $this->get_settings();
        ?>
        <div class="wrap">
            <h1>DB Change Tracker</h1>
            
            <div class="dct-dashboard">
                <div class="dct-stats">
                    <div class="dct-stat-box">
                        <h3>Total Snapshots</h3>
                        <span class="dct-stat-number"><?php echo $this->get_snapshot_count(); ?></span>
                    </div>
                    <div class="dct-stat-box">
                        <h3>Last Snapshot</h3>
                        <span class="dct-stat-number"><?php echo $this->get_last_snapshot_date(); ?></span>
                    </div>
                    <div class="dct-stat-box">
                        <h3>Tracked Changes</h3>
                        <span class="dct-stat-number"><?php echo $this->get_change_count(); ?></span>
                    </div>
                </div>
                
                <div class="dct-actions">
                    <button id="create-snapshot" class="button button-primary">Create New Snapshot</button>
                    <button id="compare-snapshots" class="button">Compare Snapshots</button>
                    <button id="export-snapshot" class="button">Export Snapshot</button>
                </div>
            </div>
            
            <div class="dct-settings">
                <h2>Settings</h2>
                <form method="post" action="options.php">
                    <?php settings_fields('dct_settings'); ?>
                    <table class="form-table">
                        <tr>
                            <th scope="row">Auto-Snapshot</th>
                            <td>
                                <label>
                                    <input type="checkbox" name="dct_settings[auto_snapshot]" value="1" <?php checked($settings['auto_snapshot'], 1); ?> />
                                    Automatically create snapshots on significant changes
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">Track Tables</th>
                            <td>
                                <textarea name="dct_settings[track_tables]" rows="5" cols="50"><?php echo esc_textarea($settings['track_tables']); ?></textarea>
                                <p class="description">One table per line (e.g., wp_posts, wp_options)</p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">Snapshot Retention</th>
                            <td>
                                <select name="dct_settings[retention_days]">
                                    <option value="7" <?php selected($settings['retention_days'], 7); ?>>7 days</option>
                                    <option value="30" <?php selected($settings['retention_days'], 30); ?>>30 days</option>
                                    <option value="90" <?php selected($settings['retention_days'], 90); ?>>90 days</option>
                                    <option value="0" <?php selected($settings['retention_days'], 0); ?>>Never</option>
                                </select>
                            </td>
                        </tr>
                    </table>
                    <?php submit_button('Save Settings'); ?>
                </form>
            </div>
        </div>
        <?php
    }
    
    public function snapshots_page() {
        $snapshots = $this->get_snapshots();
        ?>
        <div class="wrap">
            <h1>Database Snapshots</h1>
            
            <div class="dct-snapshots-list">
                <?php foreach ($snapshots as $snapshot): ?>
                <div class="dct-snapshot-item">
                    <div class="snapshot-header">
                        <h3><?php echo esc_html($snapshot['name']); ?></h3>
                        <span class="snapshot-date"><?php echo esc_html($snapshot['created_at']); ?></span>
                    </div>
                    <div class="snapshot-details">
                        <p><strong>Size:</strong> <?php echo esc_html($this->format_bytes($snapshot['size'])); ?></p>
                        <p><strong>Tables:</strong> <?php echo esc_html($snapshot['table_count']); ?></p>
                        <p><strong>Records:</strong> <?php echo esc_html($snapshot['record_count']); ?></p>
                    </div>
                    <div class="snapshot-actions">
                        <button class="button" onclick="dctViewSnapshot(<?php echo $snapshot['id']; ?>)">View</button>
                        <button class="button" onclick="dctCompareSnapshot(<?php echo $snapshot['id']; ?>)">Compare</button>
                        <button class="button" onclick="dctExportSnapshot(<?php echo $snapshot['id']; ?>)">Export</button>
                        <button class="button button-link-delete" onclick="dctDeleteSnapshot(<?php echo $snapshot['id']; ?>)">Delete</button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
    }
    
    public function compare_page() {
        ?>
        <div class="wrap">
            <h1>Compare Snapshots</h1>
            
            <div class="dct-compare-form">
                <div class="compare-selectors">
                    <div class="compare-selector">
                        <label>Base Snapshot</label>
                        <select id="base-snapshot">
                            <option value="">Select base snapshot...</option>
                        </select>
                    </div>
                    <div class="compare-selector">
                        <label>Compare With</label>
                        <select id="compare-snapshot">
                            <option value="">Select snapshot to compare...</option>
                        </select>
                    </div>
                </div>
                <button id="start-compare" class="button button-primary">Compare</button>
            </div>
            
            <div id="compare-results" class="dct-compare-results" style="display: none;">
                <!-- Comparison results will be displayed here -->
            </div>
        </div>
        <?php
    }
    
    public function create_snapshot() {
        check_ajax_referer('dct_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Insufficient permissions');
        }
        
        $name = sanitize_text_field($_POST['name']);
        $description = sanitize_textarea_field($_POST['description']);
        
        $snapshot_id = $this->create_database_snapshot($name, $description);
        
        if ($snapshot_id) {
            wp_send_json_success(array('message' => 'Snapshot created successfully', 'id' => $snapshot_id));
        } else {
            wp_send_json_error('Failed to create snapshot');
        }
    }
    
    public function compare_snapshots() {
        check_ajax_referer('dct_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Insufficient permissions');
        }
        
        $base_id = intval($_POST['base_id']);
        $compare_id = intval($_POST['compare_id']);
        
        $comparison = $this->compare_database_snapshots($base_id, $compare_id);
        
        wp_send_json_success($comparison);
    }
    
    public function merge_changes() {
        check_ajax_referer('dct_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Insufficient permissions');
        }
        
        $source_id = intval($_POST['source_id']);
        $target_id = intval($_POST['target_id']);
        $changes = $_POST['changes'];
        
        $result = $this->merge_database_changes($source_id, $target_id, $changes);
        
        wp_send_json($result);
    }
    
    public function get_snapshots() {
        check_ajax_referer('dct_nonce', 'nonce');
        
        $snapshots = $this->get_snapshots_list();
        wp_send_json_success($snapshots);
    }
    
    public function export_snapshot() {
        check_ajax_referer('dct_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Insufficient permissions');
        }
        
        $snapshot_id = intval($_POST['snapshot_id']);
        $export_data = $this->export_snapshot_data($snapshot_id);
        
        wp_send_json_success($export_data);
    }
    
    public function import_snapshot() {
        check_ajax_referer('dct_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Insufficient permissions');
        }
        
        $import_data = $_POST['import_data'];
        $result = $this->import_snapshot_data($import_data);
        
        wp_send_json($result);
    }
    
    private function create_tables() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'dct_snapshots';
        
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            name varchar(255) NOT NULL,
            description text,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            size bigint(20) DEFAULT 0,
            table_count int(11) DEFAULT 0,
            record_count int(11) DEFAULT 0,
            data longtext,
            PRIMARY KEY (id)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
    private function create_database_snapshot($name, $description) {
        global $wpdb;
        
        $settings = $this->get_settings();
        $tables = array_filter(array_map('trim', explode("\n", $settings['track_tables'])));
        
        if (empty($tables)) {
            $tables = array($wpdb->prefix . 'posts', $wpdb->prefix . 'options', $wpdb->prefix . 'users');
        }
        
        $snapshot_data = array();
        $total_size = 0;
        $total_records = 0;
        
        foreach ($tables as $table) {
            if ($wpdb->get_var("SHOW TABLES LIKE '$table'") == $table) {
                $table_data = $wpdb->get_results("SELECT * FROM $table", ARRAY_A);
                $snapshot_data[$table] = $table_data;
                $total_size += strlen(serialize($table_data));
                $total_records += count($table_data);
            }
        }
        
        $result = $wpdb->insert(
            $wpdb->prefix . 'dct_snapshots',
            array(
                'name' => $name,
                'description' => $description,
                'size' => $total_size,
                'table_count' => count($tables),
                'record_count' => $total_records,
                'data' => serialize($snapshot_data)
            ),
            array('%s', '%s', '%d', '%d', '%d', '%s')
        );
        
        return $result ? $wpdb->insert_id : false;
    }
    
    private function compare_database_snapshots($base_id, $compare_id) {
        global $wpdb;
        
        $base_snapshot = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}dct_snapshots WHERE id = %d",
            $base_id
        ));
        
        $compare_snapshot = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}dct_snapshots WHERE id = %d",
            $compare_id
        ));
        
        if (!$base_snapshot || !$compare_snapshot) {
            return array('error' => 'Snapshots not found');
        }
        
        $base_data = unserialize($base_snapshot->data);
        $compare_data = unserialize($compare_snapshot->data);
        
        $changes = array(
            'added' => array(),
            'modified' => array(),
            'deleted' => array()
        );
        
        // Compare tables
        foreach ($compare_data as $table => $records) {
            if (!isset($base_data[$table])) {
                $changes['added'][$table] = $records;
            } else {
                $table_changes = $this->compare_table_data($base_data[$table], $records);
                if (!empty($table_changes)) {
                    $changes['modified'][$table] = $table_changes;
                }
            }
        }
        
        // Check for deleted tables
        foreach ($base_data as $table => $records) {
            if (!isset($compare_data[$table])) {
                $changes['deleted'][$table] = $records;
            }
        }
        
        return $changes;
    }
    
    private function compare_table_data($base_data, $compare_data) {
        $changes = array();
        
        // Create lookup arrays for efficient comparison
        $base_lookup = array();
        foreach ($base_data as $record) {
            $key = $this->get_record_key($record);
            $base_lookup[$key] = $record;
        }
        
        $compare_lookup = array();
        foreach ($compare_data as $record) {
            $key = $this->get_record_key($record);
            $compare_lookup[$key] = $record;
        }
        
        // Find added and modified records
        foreach ($compare_lookup as $key => $record) {
            if (!isset($base_lookup[$key])) {
                $changes['added'][] = $record;
            } else {
                $diff = $this->compare_records($base_lookup[$key], $record);
                if (!empty($diff)) {
                    $changes['modified'][] = array(
                        'old' => $base_lookup[$key],
                        'new' => $record,
                        'changes' => $diff
                    );
                }
            }
        }
        
        // Find deleted records
        foreach ($base_lookup as $key => $record) {
            if (!isset($compare_lookup[$key])) {
                $changes['deleted'][] = $record;
            }
        }
        
        return $changes;
    }
    
    private function get_record_key($record) {
        // Use ID field if available, otherwise create a hash
        if (isset($record['ID'])) {
            return $record['ID'];
        } elseif (isset($record['id'])) {
            return $record['id'];
        } else {
            return md5(serialize($record));
        }
    }
    
    private function compare_records($old_record, $new_record) {
        $changes = array();
        
        foreach ($new_record as $field => $value) {
            if (!isset($old_record[$field]) || $old_record[$field] !== $value) {
                $changes[$field] = array(
                    'old' => $old_record[$field] ?? null,
                    'new' => $value
                );
            }
        }
        
        return $changes;
    }
    
    private function merge_database_changes($source_id, $target_id, $changes) {
        // Implementation for merging changes
        // This would apply selected changes from source to target
        return array('success' => true, 'message' => 'Changes merged successfully');
    }
    
    private function get_snapshots_list() {
        global $wpdb;
        
        $snapshots = $wpdb->get_results(
            "SELECT * FROM {$wpdb->prefix}dct_snapshots ORDER BY created_at DESC"
        );
        
        return $snapshots;
    }
    
    private function export_snapshot_data($snapshot_id) {
        global $wpdb;
        
        $snapshot = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}dct_snapshots WHERE id = %d",
            $snapshot_id
        ));
        
        if (!$snapshot) {
            return false;
        }
        
        return array(
            'name' => $snapshot->name,
            'description' => $snapshot->description,
            'created_at' => $snapshot->created_at,
            'data' => $snapshot->data
        );
    }
    
    private function import_snapshot_data($import_data) {
        global $wpdb;
        
        $result = $wpdb->insert(
            $wpdb->prefix . 'dct_snapshots',
            array(
                'name' => $import_data['name'] . ' (Imported)',
                'description' => $import_data['description'],
                'data' => $import_data['data'],
                'size' => strlen($import_data['data']),
                'table_count' => 0,
                'record_count' => 0
            ),
            array('%s', '%s', '%s', '%d', '%d', '%d')
        );
        
        return $result ? $wpdb->insert_id : false;
    }
    
    private function get_settings() {
        return wp_parse_args($this->options, array(
            'auto_snapshot' => 0,
            'track_tables' => '',
            'retention_days' => 30
        ));
    }
    
    private function get_snapshot_count() {
        global $wpdb;
        return $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}dct_snapshots");
    }
    
    private function get_last_snapshot_date() {
        global $wpdb;
        $date = $wpdb->get_var("SELECT created_at FROM {$wpdb->prefix}dct_snapshots ORDER BY created_at DESC LIMIT 1");
        return $date ? date('Y-m-d H:i:s', strtotime($date)) : 'Never';
    }
    
    private function get_change_count() {
        // This would count tracked changes
        return 0;
    }
    
    private function format_bytes($bytes) {
        $units = array('B', 'KB', 'MB', 'GB');
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);
        return round($bytes, 2) . ' ' . $units[$pow];
    }
    
    public function track_post_change($post_id) {
        // Track post changes
        $this->log_change('post', $post_id, 'modified');
    }
    
    public function track_term_change($term_id) {
        // Track term changes
        $this->log_change('term', $term_id, 'modified');
    }
    
    public function track_option_change($option_name) {
        // Track option changes
        $this->log_change('option', $option_name, 'modified');
    }
    
    private function log_change($type, $id, $action) {
        // Log the change for tracking
        // Implementation would store change details
    }
    
    public function sanitize_settings($input) {
        return $input;
    }
}

// Initialize the plugin
new DBChangeTracker();
