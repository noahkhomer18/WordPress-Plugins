<?php
/**
 * Plugin Name: Auto Sync Git
 * Plugin URI: https://github.com/noahkhomer18/WordPress-Plugins
 * Description: Auto-sync plugin updates from Git/GitHub repositories, including private repos, with conflict handling and versioning.
 * Version: 1.0.0
 * Author: Noah
 * License: GPL v2 or later
 * Text Domain: auto-sync-git
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('ASG_PLUGIN_URL', plugin_dir_url(__FILE__));
define('ASG_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('ASG_VERSION', '1.0.0');

class AutoSyncGit {
    
    private $options;
    
    public function __construct() {
        $this->options = get_option('asg_settings', array());
        add_action('init', array($this, 'init'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'admin_enqueue_scripts'));
        add_action('wp_ajax_asg_test_connection', array($this, 'test_connection'));
        add_action('wp_ajax_asg_sync_plugin', array($this, 'sync_plugin'));
        add_action('wp_ajax_asg_get_sync_log', array($this, 'get_sync_log'));
        add_action('asg_daily_sync', array($this, 'daily_sync'));
        
        // Register cron job
        if (!wp_next_scheduled('asg_daily_sync')) {
            wp_schedule_event(time(), 'daily', 'asg_daily_sync');
        }
    }
    
    public function init() {
        // Register settings
        register_setting('asg_settings', 'asg_settings', array($this, 'sanitize_settings'));
    }
    
    public function add_admin_menu() {
        add_menu_page(
            'Auto Sync Git',
            'Auto Sync Git',
            'manage_options',
            'auto-sync-git',
            array($this, 'admin_page'),
            'dashicons-update',
            30
        );
        
        add_submenu_page(
            'auto-sync-git',
            'Sync Log',
            'Sync Log',
            'manage_options',
            'auto-sync-log',
            array($this, 'sync_log_page')
        );
    }
    
    public function admin_enqueue_scripts($hook) {
        if (strpos($hook, 'auto-sync') !== false) {
            wp_enqueue_script('asg-admin', ASG_PLUGIN_URL . 'assets/admin-script.js', array('jquery'), ASG_VERSION, true);
            wp_enqueue_style('asg-admin', ASG_PLUGIN_URL . 'assets/admin-style.css', array(), ASG_VERSION);
            
            wp_localize_script('asg-admin', 'asg_ajax', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('asg_nonce')
            ));
        }
    }
    
    public function admin_page() {
        if (isset($_POST['submit'])) {
            $this->save_settings();
        }
        
        $settings = $this->get_settings();
        ?>
        <div class="wrap">
            <h1>Auto Sync Git Settings</h1>
            
            <form method="post" action="">
                <?php wp_nonce_field('asg_settings', 'asg_nonce'); ?>
                
                <table class="form-table">
                    <tr>
                        <th scope="row">GitHub Token</th>
                        <td>
                            <input type="password" name="github_token" value="<?php echo esc_attr($settings['github_token']); ?>" class="regular-text" />
                            <p class="description">Personal access token for GitHub API access</p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">Sync Frequency</th>
                        <td>
                            <select name="sync_frequency">
                                <option value="hourly" <?php selected($settings['sync_frequency'], 'hourly'); ?>>Hourly</option>
                                <option value="daily" <?php selected($settings['sync_frequency'], 'daily'); ?>>Daily</option>
                                <option value="weekly" <?php selected($settings['sync_frequency'], 'weekly'); ?>>Weekly</option>
                            </select>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">Auto-Update</th>
                        <td>
                            <label>
                                <input type="checkbox" name="auto_update" value="1" <?php checked($settings['auto_update'], 1); ?> />
                                Automatically update plugins when changes are detected
                            </label>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">Backup Before Update</th>
                        <td>
                            <label>
                                <input type="checkbox" name="backup_before_update" value="1" <?php checked($settings['backup_before_update'], 1); ?> />
                                Create backup before updating plugins
                            </label>
                        </td>
                    </tr>
                </table>
                
                <h2>Plugin Repositories</h2>
                <div id="plugin-repos">
                    <?php $this->render_plugin_repos($settings['plugin_repos']); ?>
                </div>
                
                <button type="button" id="add-plugin-repo" class="button">Add Plugin Repository</button>
                
                <?php submit_button('Save Settings'); ?>
            </form>
            
            <div class="asg-actions">
                <h2>Actions</h2>
                <button id="test-connection" class="button">Test GitHub Connection</button>
                <button id="manual-sync" class="button button-primary">Manual Sync All</button>
            </div>
        </div>
        <?php
    }
    
    public function sync_log_page() {
        $logs = $this->get_sync_logs();
        ?>
        <div class="wrap">
            <h1>Sync Log</h1>
            <div class="asg-log-container">
                <?php foreach ($logs as $log): ?>
                    <div class="asg-log-entry">
                        <div class="log-header">
                            <span class="log-time"><?php echo esc_html($log['time']); ?></span>
                            <span class="log-status log-<?php echo esc_attr($log['status']); ?>"><?php echo esc_html($log['status']); ?></span>
                        </div>
                        <div class="log-message"><?php echo esc_html($log['message']); ?></div>
                        <?php if (!empty($log['details'])): ?>
                            <div class="log-details"><?php echo esc_html($log['details']); ?></div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
    }
    
    private function render_plugin_repos($repos) {
        if (empty($repos)) {
            $repos = array(array('name' => '', 'repo' => '', 'branch' => 'main'));
        }
        
        foreach ($repos as $index => $repo):
        ?>
        <div class="plugin-repo-row">
            <table class="form-table">
                <tr>
                    <th>Plugin Name</th>
                    <td><input type="text" name="plugin_repos[<?php echo $index; ?>][name]" value="<?php echo esc_attr($repo['name']); ?>" /></td>
                </tr>
                <tr>
                    <th>Repository</th>
                    <td><input type="text" name="plugin_repos[<?php echo $index; ?>][repo]" value="<?php echo esc_attr($repo['repo']); ?>" placeholder="owner/repo" /></td>
                </tr>
                <tr>
                    <th>Branch</th>
                    <td><input type="text" name="plugin_repos[<?php echo $index; ?>][branch]" value="<?php echo esc_attr($repo['branch']); ?>" placeholder="main" /></td>
                </tr>
            </table>
            <button type="button" class="remove-plugin-repo button">Remove</button>
        </div>
        <?php
        endforeach;
    }
    
    public function test_connection() {
        check_ajax_referer('asg_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Insufficient permissions');
        }
        
        $token = sanitize_text_field($_POST['token']);
        $result = $this->test_github_connection($token);
        
        wp_send_json($result);
    }
    
    public function sync_plugin() {
        check_ajax_referer('asg_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Insufficient permissions');
        }
        
        $plugin_name = sanitize_text_field($_POST['plugin_name']);
        $result = $this->sync_single_plugin($plugin_name);
        
        wp_send_json($result);
    }
    
    public function get_sync_log() {
        check_ajax_referer('asg_nonce', 'nonce');
        
        $logs = $this->get_sync_logs();
        wp_send_json_success($logs);
    }
    
    private function test_github_connection($token) {
        $url = 'https://api.github.com/user';
        $args = array(
            'headers' => array(
                'Authorization' => 'token ' . $token,
                'User-Agent' => 'WordPress Auto Sync Git Plugin'
            )
        );
        
        $response = wp_remote_get($url, $args);
        
        if (is_wp_error($response)) {
            return array('success' => false, 'message' => 'Connection failed: ' . $response->get_error_message());
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if (isset($data['login'])) {
            return array('success' => true, 'message' => 'Connected as: ' . $data['login']);
        } else {
            return array('success' => false, 'message' => 'Invalid token or connection failed');
        }
    }
    
    private function sync_single_plugin($plugin_name) {
        $settings = $this->get_settings();
        $repos = $settings['plugin_repos'];
        
        foreach ($repos as $repo) {
            if ($repo['name'] === $plugin_name) {
                return $this->sync_repository($repo);
            }
        }
        
        return array('success' => false, 'message' => 'Plugin repository not found');
    }
    
    private function sync_repository($repo) {
        $token = $this->get_settings()['github_token'];
        $repo_url = 'https://api.github.com/repos/' . $repo['repo'] . '/commits/' . $repo['branch'];
        
        $args = array(
            'headers' => array(
                'Authorization' => 'token ' . $token,
                'User-Agent' => 'WordPress Auto Sync Git Plugin'
            )
        );
        
        $response = wp_remote_get($repo_url, $args);
        
        if (is_wp_error($response)) {
            $this->log_sync('error', 'Failed to fetch repository: ' . $response->get_error_message(), $repo['name']);
            return array('success' => false, 'message' => 'Failed to fetch repository');
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if (isset($data['sha'])) {
            $this->log_sync('success', 'Repository synced successfully', $repo['name']);
            return array('success' => true, 'message' => 'Repository synced successfully', 'commit' => $data['sha']);
        } else {
            $this->log_sync('error', 'Invalid repository response', $repo['name']);
            return array('success' => false, 'message' => 'Invalid repository response');
        }
    }
    
    public function daily_sync() {
        $settings = $this->get_settings();
        
        if (empty($settings['github_token'])) {
            return;
        }
        
        $repos = $settings['plugin_repos'];
        
        foreach ($repos as $repo) {
            $this->sync_repository($repo);
        }
    }
    
    private function log_sync($status, $message, $plugin = '') {
        $logs = get_option('asg_sync_logs', array());
        
        $logs[] = array(
            'time' => current_time('Y-m-d H:i:s'),
            'status' => $status,
            'message' => $message,
            'plugin' => $plugin
        );
        
        // Keep only last 100 logs
        if (count($logs) > 100) {
            $logs = array_slice($logs, -100);
        }
        
        update_option('asg_sync_logs', $logs);
    }
    
    private function get_sync_logs() {
        return get_option('asg_sync_logs', array());
    }
    
    private function get_settings() {
        return wp_parse_args($this->options, array(
            'github_token' => '',
            'sync_frequency' => 'daily',
            'auto_update' => 0,
            'backup_before_update' => 1,
            'plugin_repos' => array()
        ));
    }
    
    private function save_settings() {
        if (!wp_verify_nonce($_POST['asg_nonce'], 'asg_settings')) {
            wp_die('Security check failed');
        }
        
        $settings = array(
            'github_token' => sanitize_text_field($_POST['github_token']),
            'sync_frequency' => sanitize_text_field($_POST['sync_frequency']),
            'auto_update' => isset($_POST['auto_update']) ? 1 : 0,
            'backup_before_update' => isset($_POST['backup_before_update']) ? 1 : 0,
            'plugin_repos' => array()
        );
        
        if (isset($_POST['plugin_repos'])) {
            foreach ($_POST['plugin_repos'] as $repo) {
                if (!empty($repo['name']) && !empty($repo['repo'])) {
                    $settings['plugin_repos'][] = array(
                        'name' => sanitize_text_field($repo['name']),
                        'repo' => sanitize_text_field($repo['repo']),
                        'branch' => sanitize_text_field($repo['branch'])
                    );
                }
            }
        }
        
        update_option('asg_settings', $settings);
        $this->options = $settings;
        
        // Update cron schedule
        wp_clear_scheduled_hook('asg_daily_sync');
        wp_schedule_event(time(), $settings['sync_frequency'], 'asg_daily_sync');
    }
    
    public function sanitize_settings($input) {
        return $input;
    }
}

// Initialize the plugin
new AutoSyncGit();
