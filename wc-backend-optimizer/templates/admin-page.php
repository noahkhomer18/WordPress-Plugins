<?php
/**
 * Admin page template for WooCommerce Backend Optimizer
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap wcbo-admin-container">
    <h1><?php _e('WooCommerce Backend Optimizer', 'wc-backend-optimizer'); ?></h1>
    
    <?php if (isset($_GET['settings-updated']) && $_GET['settings-updated']): ?>
        <div class="notice notice-success is-dismissible">
            <p><?php _e('Settings saved successfully!', 'wc-backend-optimizer'); ?></p>
        </div>
    <?php endif; ?>
    
    <!-- Performance Statistics -->
    <div class="wcbo-stats-grid">
        <div class="wcbo-stat-card">
            <div class="wcbo-stat-number" data-stat="avg_load_time"><?php echo esc_html($performance_stats['avg_load_time']); ?>s</div>
            <div class="wcbo-stat-label"><?php _e('Average Load Time', 'wc-backend-optimizer'); ?></div>
        </div>
        
        <div class="wcbo-stat-card">
            <div class="wcbo-stat-number" data-stat="avg_memory_usage"><?php echo esc_html($performance_stats['avg_memory_usage']); ?> MB</div>
            <div class="wcbo-stat-label"><?php _e('Average Memory Usage', 'wc-backend-optimizer'); ?></div>
        </div>
        
        <div class="wcbo-stat-card">
            <div class="wcbo-stat-number" data-stat="avg_queries"><?php echo esc_html($performance_stats['avg_queries']); ?></div>
            <div class="wcbo-stat-label"><?php _e('Average Database Queries', 'wc-backend-optimizer'); ?></div>
        </div>
        
        <div class="wcbo-stat-card">
            <div class="wcbo-stat-number" data-stat="total_measurements"><?php echo esc_html($performance_stats['total_measurements']); ?></div>
            <div class="wcbo-stat-label"><?php _e('Total Measurements', 'wc-backend-optimizer'); ?></div>
        </div>
    </div>
    
    <!-- Tabs -->
    <div class="wcbo-tabs">
        <div class="wcbo-tab active" data-target="optimizations"><?php _e('Optimizations', 'wc-backend-optimizer'); ?></div>
        <div class="wcbo-tab" data-target="performance"><?php _e('Performance', 'wc-backend-optimizer'); ?></div>
        <div class="wcbo-tab" data-target="settings"><?php _e('Settings', 'wc-backend-optimizer'); ?></div>
        <div class="wcbo-tab" data-target="tools"><?php _e('Tools', 'wc-backend-optimizer'); ?></div>
    </div>
    
    <!-- Optimizations Tab -->
    <div id="optimizations" class="wcbo-tab-content active">
        <form method="post" action="" name="wcbo-settings">
            <?php wp_nonce_field('wcbo_settings', 'wcbo_nonce'); ?>
            
            <!-- General Settings -->
            <div class="wcbo-settings-section">
                <h3><?php _e('General Settings', 'wc-backend-optimizer'); ?></h3>
                
                <table class="wcbo-form-table">
                    <tr>
                        <th scope="row">
                            <label for="enabled"><?php _e('Enable Optimizations', 'wc-backend-optimizer'); ?></label>
                        </th>
                        <td>
                            <label class="wcbo-toggle">
                                <input type="checkbox" name="enabled" id="enabled" value="1" <?php checked($settings['enabled'], true); ?>>
                                <span class="wcbo-slider"></span>
                            </label>
                            <p class="wcbo-help-text"><?php _e('Enable or disable all backend optimizations.', 'wc-backend-optimizer'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="performance_monitoring"><?php _e('Performance Monitoring', 'wc-backend-optimizer'); ?></label>
                        </th>
                        <td>
                            <label class="wcbo-toggle">
                                <input type="checkbox" name="performance_monitoring" id="performance_monitoring" value="1" <?php checked($settings['performance_monitoring'], true); ?>>
                                <span class="wcbo-slider"></span>
                            </label>
                            <p class="wcbo-help-text"><?php _e('Monitor and track backend performance metrics.', 'wc-backend-optimizer'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="auto_optimize"><?php _e('Auto Optimization', 'wc-backend-optimizer'); ?></label>
                        </th>
                        <td>
                            <label class="wcbo-toggle">
                                <input type="checkbox" name="auto_optimize" id="auto_optimize" value="1" <?php checked($settings['auto_optimize'], true); ?>>
                                <span class="wcbo-slider"></span>
                            </label>
                            <p class="wcbo-help-text"><?php _e('Automatically run optimizations on a schedule.', 'wc-backend-optimizer'); ?></p>
                        </td>
                    </tr>
                </table>
            </div>
            
            <!-- Optimization Features -->
            <div class="wcbo-optimization-grid">
                <div class="wcbo-optimization-card">
                    <h4>
                        <span class="wcbo-status-indicator"></span>
                        <?php _e('Disable Heartbeat', 'wc-backend-optimizer'); ?>
                    </h4>
                    <div class="description"><?php _e('Disable WordPress heartbeat to reduce AJAX requests and improve performance.', 'wc-backend-optimizer'); ?></div>
                    <label class="wcbo-toggle">
                        <input type="checkbox" name="disable_heartbeat" value="1" <?php checked($settings['optimizations']['disable_heartbeat'], true); ?>>
                        <span class="wcbo-slider"></span>
                    </label>
                </div>
                
                <div class="wcbo-optimization-card">
                    <h4>
                        <span class="wcbo-status-indicator"></span>
                        <?php _e('Limit Post Revisions', 'wc-backend-optimizer'); ?>
                    </h4>
                    <div class="description"><?php _e('Limit the number of post revisions to reduce database size.', 'wc-backend-optimizer'); ?></div>
                    <label class="wcbo-toggle">
                        <input type="checkbox" name="limit_post_revisions" value="1" <?php checked($settings['optimizations']['limit_post_revisions'], true); ?>>
                        <span class="wcbo-slider"></span>
                    </label>
                </div>
                
                <div class="wcbo-optimization-card">
                    <h4>
                        <span class="wcbo-status-indicator"></span>
                        <?php _e('Optimize Queries', 'wc-backend-optimizer'); ?>
                    </h4>
                    <div class="description"><?php _e('Optimize database queries for better performance.', 'wc-backend-optimizer'); ?></div>
                    <label class="wcbo-toggle">
                        <input type="checkbox" name="optimize_queries" value="1" <?php checked($settings['optimizations']['optimize_queries'], true); ?>>
                        <span class="wcbo-slider"></span>
                    </label>
                </div>
                
                <div class="wcbo-optimization-card">
                    <h4>
                        <span class="wcbo-status-indicator"></span>
                        <?php _e('Cache Queries', 'wc-backend-optimizer'); ?>
                    </h4>
                    <div class="description"><?php _e('Cache frequently used database queries.', 'wc-backend-optimizer'); ?></div>
                    <label class="wcbo-toggle">
                        <input type="checkbox" name="cache_queries" value="1" <?php checked($settings['optimizations']['cache_queries'], true); ?>>
                        <span class="wcbo-slider"></span>
                    </label>
                </div>
                
                <div class="wcbo-optimization-card">
                    <h4>
                        <span class="wcbo-status-indicator"></span>
                        <?php _e('Lazy Load Meta', 'wc-backend-optimizer'); ?>
                    </h4>
                    <div class="description"><?php _e('Load meta data only when needed to reduce initial page load time.', 'wc-backend-optimizer'); ?></div>
                    <label class="wcbo-toggle">
                        <input type="checkbox" name="lazy_load_meta" value="1" <?php checked($settings['optimizations']['lazy_load_meta'], true); ?>>
                        <span class="wcbo-slider"></span>
                    </label>
                </div>
                
                <div class="wcbo-optimization-card">
                    <h4>
                        <span class="wcbo-status-indicator"></span>
                        <?php _e('Disable Unused Features', 'wc-backend-optimizer'); ?>
                    </h4>
                    <div class="description"><?php _e('Disable unnecessary WordPress features to improve performance.', 'wc-backend-optimizer'); ?></div>
                    <label class="wcbo-toggle">
                        <input type="checkbox" name="disable_unused_features" value="1" <?php checked($settings['optimizations']['disable_unused_features'], true); ?>>
                        <span class="wcbo-slider"></span>
                    </label>
                </div>
                
                <div class="wcbo-optimization-card">
                    <h4>
                        <span class="wcbo-status-indicator"></span>
                        <?php _e('Optimize Admin Menus', 'wc-backend-optimizer'); ?>
                    </h4>
                    <div class="description"><?php _e('Remove unnecessary admin menu items to reduce clutter.', 'wc-backend-optimizer'); ?></div>
                    <label class="wcbo-toggle">
                        <input type="checkbox" name="optimize_admin_menus" value="1" <?php checked($settings['optimizations']['optimize_admin_menus'], true); ?>>
                        <span class="wcbo-slider"></span>
                    </label>
                </div>
                
                <div class="wcbo-optimization-card">
                    <h4>
                        <span class="wcbo-status-indicator"></span>
                        <?php _e('Compress Responses', 'wc-backend-optimizer'); ?>
                    </h4>
                    <div class="description"><?php _e('Compress admin page responses to reduce bandwidth usage.', 'wc-backend-optimizer'); ?></div>
                    <label class="wcbo-toggle">
                        <input type="checkbox" name="compress_responses" value="1" <?php checked($settings['optimizations']['compress_responses'], true); ?>>
                        <span class="wcbo-slider"></span>
                    </label>
                </div>
                
                <div class="wcbo-optimization-card">
                    <h4>
                        <span class="wcbo-status-indicator"></span>
                        <?php _e('Minify Admin CSS', 'wc-backend-optimizer'); ?>
                    </h4>
                    <div class="description"><?php _e('Minify admin CSS files to reduce file size.', 'wc-backend-optimizer'); ?></div>
                    <label class="wcbo-toggle">
                        <input type="checkbox" name="minify_admin_css" value="1" <?php checked($settings['optimizations']['minify_admin_css'], true); ?>>
                        <span class="wcbo-slider"></span>
                    </label>
                </div>
                
                <div class="wcbo-optimization-card">
                    <h4>
                        <span class="wcbo-status-indicator"></span>
                        <?php _e('Minify Admin JS', 'wc-backend-optimizer'); ?>
                    </h4>
                    <div class="description"><?php _e('Minify admin JavaScript files to reduce file size.', 'wc-backend-optimizer'); ?></div>
                    <label class="wcbo-toggle">
                        <input type="checkbox" name="minify_admin_js" value="1" <?php checked($settings['optimizations']['minify_admin_js'], true); ?>>
                        <span class="wcbo-slider"></span>
                    </label>
                </div>
            </div>
            
            <!-- Advanced Settings -->
            <div class="wcbo-settings-section">
                <h3><?php _e('Advanced Settings', 'wc-backend-optimizer'); ?></h3>
                
                <table class="wcbo-form-table">
                    <tr>
                        <th scope="row">
                            <label for="query_cache_duration"><?php _e('Query Cache Duration (seconds)', 'wc-backend-optimizer'); ?></label>
                        </th>
                        <td>
                            <input type="number" name="query_cache_duration" id="query_cache_duration" value="<?php echo esc_attr($settings['query_cache_duration']); ?>" min="60" max="3600">
                            <p class="wcbo-help-text"><?php _e('How long to cache database queries (60-3600 seconds).', 'wc-backend-optimizer'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="max_revisions"><?php _e('Maximum Post Revisions', 'wc-backend-optimizer'); ?></label>
                        </th>
                        <td>
                            <input type="number" name="max_revisions" id="max_revisions" value="<?php echo esc_attr($settings['max_revisions']); ?>" min="1" max="10">
                            <p class="wcbo-help-text"><?php _e('Maximum number of post revisions to keep (1-10).', 'wc-backend-optimizer'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="heartbeat_frequency"><?php _e('Heartbeat Frequency (seconds)', 'wc-backend-optimizer'); ?></label>
                        </th>
                        <td>
                            <input type="number" name="heartbeat_frequency" id="heartbeat_frequency" value="<?php echo esc_attr($settings['heartbeat_frequency']); ?>" min="15" max="300">
                            <p class="wcbo-help-text"><?php _e('WordPress heartbeat frequency (15-300 seconds).', 'wc-backend-optimizer'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="lazy_load_threshold"><?php _e('Lazy Load Threshold', 'wc-backend-optimizer'); ?></label>
                        </th>
                        <td>
                            <input type="number" name="lazy_load_threshold" id="lazy_load_threshold" value="<?php echo esc_attr($settings['lazy_load_threshold']); ?>" min="10" max="1000">
                            <p class="wcbo-help-text"><?php _e('Minimum number of items before lazy loading is enabled.', 'wc-backend-optimizer'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="optimization_schedule"><?php _e('Optimization Schedule', 'wc-backend-optimizer'); ?></label>
                        </th>
                        <td>
                            <select name="optimization_schedule" id="optimization_schedule">
                                <option value="hourly" <?php selected($settings['optimization_schedule'], 'hourly'); ?>><?php _e('Hourly', 'wc-backend-optimizer'); ?></option>
                                <option value="daily" <?php selected($settings['optimization_schedule'], 'daily'); ?>><?php _e('Daily', 'wc-backend-optimizer'); ?></option>
                                <option value="weekly" <?php selected($settings['optimization_schedule'], 'weekly'); ?>><?php _e('Weekly', 'wc-backend-optimizer'); ?></option>
                            </select>
                            <p class="wcbo-help-text"><?php _e('How often to run automatic optimizations.', 'wc-backend-optimizer'); ?></p>
                        </td>
                    </tr>
                </table>
            </div>
            
            <div class="wcbo-settings-section">
                <button type="submit" name="submit" class="wcbo-button">
                    <?php _e('Save Settings', 'wc-backend-optimizer'); ?>
                </button>
            </div>
        </form>
    </div>
    
    <!-- Performance Tab -->
    <div id="performance" class="wcbo-tab-content">
        <div class="wcbo-performance-chart">
            <h3><?php _e('Performance Trends', 'wc-backend-optimizer'); ?></h3>
            <div class="wcbo-chart-container">
                <canvas id="performanceChart"></canvas>
            </div>
        </div>
        
        <div class="wcbo-settings-section">
            <h3><?php _e('Current Performance', 'wc-backend-optimizer'); ?></h3>
            <p><?php _e('Current page load time:', 'wc-backend-optimizer'); ?> <span class="wcbo-current-load-time"><?php echo round(microtime(true) - $_SERVER['REQUEST_TIME_FLOAT'], 2); ?>s</span></p>
            <p><?php _e('Current memory usage:', 'wc-backend-optimizer'); ?> <span class="wcbo-current-memory"><?php echo round(memory_get_usage(true) / 1024 / 1024, 2); ?> MB</span></p>
            <p><?php _e('Current database queries:', 'wc-backend-optimizer'); ?> <span class="wcbo-current-queries"><?php echo get_num_queries(); ?></span></p>
        </div>
    </div>
    
    <!-- Settings Tab -->
    <div id="settings" class="wcbo-tab-content">
        <div class="wcbo-settings-section">
            <h3><?php _e('Optimization Status', 'wc-backend-optimizer'); ?></h3>
            
            <ul class="wcbo-feature-list">
                <li>
                    <span class="wcbo-feature-icon dashicons dashicons-yes"></span>
                    <strong><?php _e('Query Optimization:', 'wc-backend-optimizer'); ?></strong>
                    <?php echo $settings['optimizations']['optimize_queries'] ? __('Enabled', 'wc-backend-optimizer') : __('Disabled', 'wc-backend-optimizer'); ?>
                </li>
                <li>
                    <span class="wcbo-feature-icon dashicons dashicons-yes"></span>
                    <strong><?php _e('Query Caching:', 'wc-backend-optimizer'); ?></strong>
                    <?php echo $settings['optimizations']['cache_queries'] ? __('Enabled', 'wc-backend-optimizer') : __('Disabled', 'wc-backend-optimizer'); ?>
                </li>
                <li>
                    <span class="wcbo-feature-icon dashicons dashicons-yes"></span>
                    <strong><?php _e('Lazy Loading:', 'wc-backend-optimizer'); ?></strong>
                    <?php echo $settings['optimizations']['lazy_load_meta'] ? __('Enabled', 'wc-backend-optimizer') : __('Disabled', 'wc-backend-optimizer'); ?>
                </li>
                <li>
                    <span class="wcbo-feature-icon dashicons dashicons-yes"></span>
                    <strong><?php _e('Response Compression:', 'wc-backend-optimizer'); ?></strong>
                    <?php echo $settings['optimizations']['compress_responses'] ? __('Enabled', 'wc-backend-optimizer') : __('Disabled', 'wc-backend-optimizer'); ?>
                </li>
            </ul>
        </div>
        
        <div class="wcbo-info">
            <strong><?php _e('Tip:', 'wc-backend-optimizer'); ?></strong>
            <?php _e('Enable all optimizations for maximum performance improvement. Monitor the performance tab to see the impact.', 'wc-backend-optimizer'); ?>
        </div>
    </div>
    
    <!-- Tools Tab -->
    <div id="tools" class="wcbo-tab-content">
        <div class="wcbo-settings-section">
            <h3><?php _e('Optimization Tools', 'wc-backend-optimizer'); ?></h3>
            
            <button type="button" class="wcbo-button wcbo-clear-cache">
                <?php _e('Clear Cache', 'wc-backend-optimizer'); ?>
            </button>
            
            <button type="button" class="wcbo-button wcbo-button-warning wcbo-optimize-database">
                <?php _e('Optimize Database', 'wc-backend-optimizer'); ?>
            </button>
            
            <button type="button" class="wcbo-button wcbo-button-secondary wcbo-refresh-stats">
                <?php _e('Refresh Stats', 'wc-backend-optimizer'); ?>
            </button>
            
            <div class="wcbo-optimization-stats">
                <strong><?php _e('Last Optimization:', 'wc-backend-optimizer'); ?></strong>
                <?php _e('Not yet optimized', 'wc-backend-optimizer'); ?>
            </div>
        </div>
        
        <div class="wcbo-warning">
            <strong><?php _e('Warning:', 'wc-backend-optimizer'); ?></strong>
            <?php _e('Database optimization may take several minutes on large sites. Do not interrupt the process.', 'wc-backend-optimizer'); ?>
        </div>
        
        <div class="wcbo-settings-section">
            <h3><?php _e('System Information', 'wc-backend-optimizer'); ?></h3>
            
            <table class="wcbo-form-table">
                <tr>
                    <th scope="row"><?php _e('WordPress Version', 'wc-backend-optimizer'); ?></th>
                    <td><?php echo get_bloginfo('version'); ?></td>
                </tr>
                <tr>
                    <th scope="row"><?php _e('WooCommerce Version', 'wc-backend-optimizer'); ?></th>
                    <td><?php echo defined('WC_VERSION') ? WC_VERSION : __('Not installed', 'wc-backend-optimizer'); ?></td>
                </tr>
                <tr>
                    <th scope="row"><?php _e('PHP Version', 'wc-backend-optimizer'); ?></th>
                    <td><?php echo PHP_VERSION; ?></td>
                </tr>
                <tr>
                    <th scope="row"><?php _e('Memory Limit', 'wc-backend-optimizer'); ?></th>
                    <td><?php echo ini_get('memory_limit'); ?></td>
                </tr>
                <tr>
                    <th scope="row"><?php _e('Max Execution Time', 'wc-backend-optimizer'); ?></th>
                    <td><?php echo ini_get('max_execution_time'); ?>s</td>
                </tr>
            </table>
        </div>
    </div>
    
    <!-- Help Section -->
    <div class="wcbo-settings-section">
        <h3><?php _e('Help & Documentation', 'wc-backend-optimizer'); ?></h3>
        
        <div class="wcbo-info">
            <strong><?php _e('Getting Started:', 'wc-backend-optimizer'); ?></strong>
            <?php _e('Enable optimizations gradually and monitor performance. Start with query optimization and caching for immediate improvements.', 'wc-backend-optimizer'); ?>
        </div>
        
        <h4><?php _e('Optimization Features:', 'wc-backend-optimizer'); ?></h4>
        <ul>
            <li><strong><?php _e('Query Optimization:', 'wc-backend-optimizer'); ?></strong> <?php _e('Improves database query performance', 'wc-backend-optimizer'); ?></li>
            <li><strong><?php _e('Query Caching:', 'wc-backend-optimizer'); ?></strong> <?php _e('Caches frequently used queries', 'wc-backend-optimizer'); ?></li>
            <li><strong><?php _e('Lazy Loading:', 'wc-backend-optimizer'); ?></strong> <?php _e('Loads data only when needed', 'wc-backend-optimizer'); ?></li>
            <li><strong><?php _e('Response Compression:', 'wc-backend-optimizer'); ?></strong> <?php _e('Reduces bandwidth usage', 'wc-backend-optimizer'); ?></li>
        </ul>
        
        <h4><?php _e('Recommended Settings:', 'wc-backend-optimizer'); ?></h4>
        <ul>
            <li><?php _e('Enable all optimizations for maximum performance', 'wc-backend-optimizer'); ?></li>
            <li><?php _e('Set query cache duration to 300 seconds', 'wc-backend-optimizer'); ?></li>
            <li><?php _e('Limit post revisions to 3', 'wc-backend-optimizer'); ?></li>
            <li><?php _e('Set heartbeat frequency to 60 seconds', 'wc-backend-optimizer'); ?></li>
        </ul>
    </div>
</div>

