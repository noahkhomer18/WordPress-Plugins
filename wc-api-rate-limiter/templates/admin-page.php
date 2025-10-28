<?php
/**
 * Admin page template for WooCommerce API Rate Limiter
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap wcarl-admin-container">
    <h1><?php _e('WooCommerce API Rate Limiter', 'wc-api-rate-limiter'); ?></h1>
    
    <?php if (isset($_GET['settings-updated']) && $_GET['settings-updated']): ?>
        <div class="notice notice-success is-dismissible">
            <p><?php _e('Settings saved successfully!', 'wc-api-rate-limiter'); ?></p>
        </div>
    <?php endif; ?>
    
    <div class="wcarl-stats-grid">
        <div class="wcarl-stat-card">
            <div class="wcarl-stat-number" data-stat-type="total_24h"><?php echo esc_html($api_stats['total_24h']); ?></div>
            <div class="wcarl-stat-label"><?php _e('Total API Calls (24h)', 'wc-api-rate-limiter'); ?></div>
        </div>
        
        <?php foreach ($api_stats['by_type'] as $type): ?>
        <div class="wcarl-stat-card">
            <div class="wcarl-stat-number"><?php echo esc_html($type['count']); ?></div>
            <div class="wcarl-stat-label"><?php echo esc_html(ucfirst(str_replace('_', ' ', $type['api_type']))); ?></div>
        </div>
        <?php endforeach; ?>
    </div>
    
    <form method="post" action="" name="wcarl-settings">
        <?php wp_nonce_field('wcarl_settings', 'wcarl_nonce'); ?>
        
        <!-- General Settings -->
        <div class="wcarl-settings-section">
            <h3><?php _e('General Settings', 'wc-api-rate-limiter'); ?></h3>
            
            <table class="wcarl-form-table">
                <tr>
                    <th scope="row">
                        <label for="enabled"><?php _e('Enable Rate Limiting', 'wc-api-rate-limiter'); ?></label>
                    </th>
                    <td>
                        <label class="wcarl-toggle">
                            <input type="checkbox" name="enabled" id="enabled" value="1" <?php checked($settings['enabled'], true); ?>>
                            <span class="wcarl-slider"></span>
                        </label>
                        <p class="wcarl-help-text"><?php _e('Enable or disable API rate limiting functionality.', 'wc-api-rate-limiter'); ?></p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="log_api_calls"><?php _e('Log API Calls', 'wc-api-rate-limiter'); ?></label>
                    </th>
                    <td>
                        <label class="wcarl-toggle">
                            <input type="checkbox" name="log_api_calls" id="log_api_calls" value="1" <?php checked($settings['log_api_calls'], true); ?>>
                            <span class="wcarl-slider"></span>
                        </label>
                        <p class="wcarl-help-text"><?php _e('Log all API calls for monitoring and analysis.', 'wc-api-rate-limiter'); ?></p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="auto_cleanup_logs"><?php _e('Auto Cleanup Logs', 'wc-api-rate-limiter'); ?></label>
                    </th>
                    <td>
                        <label class="wcarl-toggle">
                            <input type="checkbox" name="auto_cleanup_logs" id="auto_cleanup_logs" value="1" <?php checked($settings['auto_cleanup_logs'], true); ?>>
                            <span class="wcarl-slider"></span>
                        </label>
                        <p class="wcarl-help-text"><?php _e('Automatically clean up old log entries.', 'wc-api-rate-limiter'); ?></p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="cleanup_days"><?php _e('Log Retention (Days)', 'wc-api-rate-limiter'); ?></label>
                    </th>
                    <td>
                        <input type="number" name="cleanup_days" id="cleanup_days" value="<?php echo esc_attr($settings['cleanup_days']); ?>" min="1" max="365">
                        <p class="wcarl-help-text"><?php _e('Number of days to keep log entries before cleanup.', 'wc-api-rate-limiter'); ?></p>
                    </td>
                </tr>
            </table>
        </div>
        
        <!-- Rate Limits -->
        <div class="wcarl-settings-section">
            <h3><?php _e('Rate Limits', 'wc-api-rate-limiter'); ?></h3>
            
            <table class="wcarl-form-table">
                <tr>
                    <th scope="row"><?php _e('WooCommerce API', 'wc-api-rate-limiter'); ?></th>
                    <td>
                        <label><?php _e('Requests per minute:', 'wc-api-rate-limiter'); ?></label>
                        <input type="number" name="wc_api_rpm" value="<?php echo esc_attr($settings['rate_limits']['wc_api']['requests_per_minute']); ?>" min="1" max="1000">
                        
                        <label><?php _e('Requests per hour:', 'wc-api-rate-limiter'); ?></label>
                        <input type="number" name="wc_api_rph" value="<?php echo esc_attr($settings['rate_limits']['wc_api']['requests_per_hour']); ?>" min="1" max="10000">
                        
                        <label><?php _e('Burst limit:', 'wc-api-rate-limiter'); ?></label>
                        <input type="number" name="wc_api_burst" value="<?php echo esc_attr($settings['rate_limits']['wc_api']['burst_limit']); ?>" min="1" max="100">
                    </td>
                </tr>
                
                <tr>
                    <th scope="row"><?php _e('REST API', 'wc-api-rate-limiter'); ?></th>
                    <td>
                        <label><?php _e('Requests per minute:', 'wc-api-rate-limiter'); ?></label>
                        <input type="number" name="rest_api_rpm" value="<?php echo esc_attr($settings['rate_limits']['rest_api']['requests_per_minute']); ?>" min="1" max="1000">
                        
                        <label><?php _e('Requests per hour:', 'wc-api-rate-limiter'); ?></label>
                        <input type="number" name="rest_api_rph" value="<?php echo esc_attr($settings['rate_limits']['rest_api']['requests_per_hour']); ?>" min="1" max="10000">
                        
                        <label><?php _e('Burst limit:', 'wc-api-rate-limiter'); ?></label>
                        <input type="number" name="rest_api_burst" value="<?php echo esc_attr($settings['rate_limits']['rest_api']['burst_limit']); ?>" min="1" max="100">
                    </td>
                </tr>
                
                <tr>
                    <th scope="row"><?php _e('Admin AJAX', 'wc-api-rate-limiter'); ?></th>
                    <td>
                        <label><?php _e('Requests per minute:', 'wc-api-rate-limiter'); ?></label>
                        <input type="number" name="admin_ajax_rpm" value="<?php echo esc_attr($settings['rate_limits']['admin_ajax']['requests_per_minute']); ?>" min="1" max="1000">
                        
                        <label><?php _e('Requests per hour:', 'wc-api-rate-limiter'); ?></label>
                        <input type="number" name="admin_ajax_rph" value="<?php echo esc_attr($settings['rate_limits']['admin_ajax']['requests_per_hour']); ?>" min="1" max="10000">
                        
                        <label><?php _e('Burst limit:', 'wc-api-rate-limiter'); ?></label>
                        <input type="number" name="admin_ajax_burst" value="<?php echo esc_attr($settings['rate_limits']['admin_ajax']['burst_limit']); ?>" min="1" max="100">
                    </td>
                </tr>
            </table>
        </div>
        
        <!-- IP Management -->
        <div class="wcarl-settings-section">
            <h3><?php _e('IP Management', 'wc-api-rate-limiter'); ?></h3>
            
            <table class="wcarl-form-table">
                <tr>
                    <th scope="row">
                        <label for="whitelisted_ips"><?php _e('Whitelisted IPs', 'wc-api-rate-limiter'); ?></label>
                    </th>
                    <td>
                        <textarea name="whitelisted_ips" id="whitelisted_ips" placeholder="192.168.1.1&#10;10.0.0.0/8"><?php echo esc_textarea(implode("\n", $settings['whitelisted_ips'])); ?></textarea>
                        <p class="wcarl-help-text"><?php _e('One IP address or CIDR range per line. These IPs will bypass rate limiting.', 'wc-api-rate-limiter'); ?></p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="blocked_ips"><?php _e('Blocked IPs', 'wc-api-rate-limiter'); ?></label>
                    </th>
                    <td>
                        <textarea name="blocked_ips" id="blocked_ips" placeholder="192.168.1.100&#10;10.0.0.0/8"><?php echo esc_textarea(implode("\n", $settings['blocked_ips'])); ?></textarea>
                        <p class="wcarl-help-text"><?php _e('One IP address or CIDR range per line. These IPs will be completely blocked.', 'wc-api-rate-limiter'); ?></p>
                    </td>
                </tr>
            </table>
        </div>
        
        <!-- Test Section -->
        <div class="wcarl-test-section">
            <h3><?php _e('Test Rate Limiting', 'wc-api-rate-limiter'); ?></h3>
            <p><?php _e('Test the current rate limiting settings for your IP address.', 'wc-api-rate-limiter'); ?></p>
            
            <button type="button" class="wcarl-button wcarl-test-rate-limit" data-api-type="wc_api">
                <?php _e('Test WooCommerce API', 'wc-api-rate-limiter'); ?>
            </button>
            
            <button type="button" class="wcarl-button wcarl-test-rate-limit" data-api-type="rest_api">
                <?php _e('Test REST API', 'wc-api-rate-limiter'); ?>
            </button>
            
            <button type="button" class="wcarl-button wcarl-test-rate-limit" data-api-type="admin_ajax">
                <?php _e('Test Admin AJAX', 'wc-api-rate-limiter'); ?>
            </button>
            
            <div class="wcarl-test-result"></div>
        </div>
        
        <!-- Actions -->
        <div class="wcarl-settings-section">
            <h3><?php _e('Actions', 'wc-api-rate-limiter'); ?></h3>
            
            <button type="submit" name="submit" class="wcarl-button">
                <?php _e('Save Settings', 'wc-api-rate-limiter'); ?>
            </button>
            
            <button type="button" class="wcarl-button wcarl-button-danger wcarl-clear-logs">
                <?php _e('Clear All Logs', 'wc-api-rate-limiter'); ?>
            </button>
        </div>
    </form>
    
    <!-- Statistics Table -->
    <?php if (!empty($api_stats['top_ips'])): ?>
    <div class="wcarl-settings-section">
        <h3><?php _e('Top IP Addresses (24h)', 'wc-api-rate-limiter'); ?></h3>
        
        <table class="wcarl-table">
            <thead>
                <tr>
                    <th><?php _e('IP Address', 'wc-api-rate-limiter'); ?></th>
                    <th><?php _e('API Calls', 'wc-api-rate-limiter'); ?></th>
                    <th><?php _e('Status', 'wc-api-rate-limiter'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($api_stats['top_ips'] as $ip_data): ?>
                <tr>
                    <td><?php echo esc_html($ip_data['client_ip']); ?></td>
                    <td><?php echo esc_html($ip_data['count']); ?></td>
                    <td>
                        <?php if (in_array($ip_data['client_ip'], $settings['whitelisted_ips'])): ?>
                            <span style="color: green;"><?php _e('Whitelisted', 'wc-api-rate-limiter'); ?></span>
                        <?php elseif (in_array($ip_data['client_ip'], $settings['blocked_ips'])): ?>
                            <span style="color: red;"><?php _e('Blocked', 'wc-api-rate-limiter'); ?></span>
                        <?php else: ?>
                            <span style="color: orange;"><?php _e('Limited', 'wc-api-rate-limiter'); ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
    
    <!-- Help Section -->
    <div class="wcarl-settings-section">
        <h3><?php _e('Help & Documentation', 'wc-api-rate-limiter'); ?></h3>
        
        <div class="wcarl-warning">
            <strong><?php _e('Important:', 'wc-api-rate-limiter'); ?></strong>
            <?php _e('Rate limiting can affect legitimate users. Test thoroughly before enabling on production sites.', 'wc-api-rate-limiter'); ?>
        </div>
        
        <h4><?php _e('Rate Limit Types:', 'wc-api-rate-limiter'); ?></h4>
        <ul>
            <li><strong><?php _e('Burst Limit:', 'wc-api-rate-limiter'); ?></strong> <?php _e('Maximum requests in a 10-second window', 'wc-api-rate-limiter'); ?></li>
            <li><strong><?php _e('Per Minute:', 'wc-api-rate-limiter'); ?></strong> <?php _e('Maximum requests in a 60-second window', 'wc-api-rate-limiter'); ?></li>
            <li><strong><?php _e('Per Hour:', 'wc-api-rate-limiter'); ?></strong> <?php _e('Maximum requests in a 3600-second window', 'wc-api-rate-limiter'); ?></li>
        </ul>
        
        <h4><?php _e('Recommended Settings:', 'wc-api-rate-limiter'); ?></h4>
        <ul>
            <li><strong><?php _e('WooCommerce API:', 'wc-api-rate-limiter'); ?></strong> <?php _e('60/min, 1000/hour, 10 burst', 'wc-api-rate-limiter'); ?></li>
            <li><strong><?php _e('REST API:', 'wc-api-rate-limiter'); ?></strong> <?php _e('100/min, 2000/hour, 20 burst', 'wc-api-rate-limiter'); ?></li>
            <li><strong><?php _e('Admin AJAX:', 'wc-api-rate-limiter'); ?></strong> <?php _e('30/min, 500/hour, 5 burst', 'wc-api-rate-limiter'); ?></li>
        </ul>
    </div>
</div>

