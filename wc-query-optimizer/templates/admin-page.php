<?php
/**
 * Admin page template for WooCommerce Query Optimizer
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap wcqo-admin-container">
    <h1><?php _e('WooCommerce Query Optimizer', 'wc-query-optimizer'); ?></h1>
    
    <?php if (isset($_GET['settings-updated']) && $_GET['settings-updated']): ?>
        <div class="notice notice-success is-dismissible">
            <p><?php _e('Settings saved successfully!', 'wc-query-optimizer'); ?></p>
        </div>
    <?php endif; ?>
    
    <!-- Query Statistics -->
    <div class="wcqo-stats-grid">
        <div class="wcqo-stat-card">
            <div class="wcqo-stat-number" data-stat="avg_queries"><?php echo esc_html($query_stats['avg_queries']); ?></div>
            <div class="wcqo-stat-label"><?php _e('Average Queries', 'wc-query-optimizer'); ?></div>
        </div>
        
        <div class="wcqo-stat-card">
            <div class="wcqo-stat-number" data-stat="avg_query_time"><?php echo esc_html($query_stats['avg_query_time']); ?>s</div>
            <div class="wcqo-stat-label"><?php _e('Average Query Time', 'wc-query-optimizer'); ?></div>
        </div>
        
        <div class="wcqo-stat-card">
            <div class="wcqo-stat-number" data-stat="avg_optimized"><?php echo esc_html($query_stats['avg_optimized']); ?></div>
            <div class="wcqo-stat-label"><?php _e('Optimized Queries', 'wc-query-optimizer'); ?></div>
        </div>
        
        <div class="wcqo-stat-card">
            <div class="wcqo-stat-number" data-stat="total_measurements"><?php echo esc_html($query_stats['total_measurements']); ?></div>
            <div class="wcqo-stat-label"><?php _e('Total Measurements', 'wc-query-optimizer'); ?></div>
        </div>
    </div>
    
    <!-- Tabs -->
    <div class="wcqo-tabs">
        <div class="wcqo-tab active" data-target="optimizations"><?php _e('Optimizations', 'wc-query-optimizer'); ?></div>
        <div class="wcqo-tab" data-target="performance"><?php _e('Performance', 'wc-query-optimizer'); ?></div>
        <div class="wcqo-tab" data-target="tables"><?php _e('Database Tables', 'wc-query-optimizer'); ?></div>
        <div class="wcqo-tab" data-target="settings"><?php _e('Settings', 'wc-query-optimizer'); ?></div>
    </div>
    
    <!-- Optimizations Tab -->
    <div id="optimizations" class="wcqo-tab-content active">
        <form method="post" action="" name="wcqo-settings">
            <?php wp_nonce_field('wcqo_settings', 'wcqo_nonce'); ?>
            
            <!-- General Settings -->
            <div class="wcqo-settings-section">
                <h3><?php _e('General Settings', 'wc-query-optimizer'); ?></h3>
                
                <table class="wcqo-form-table">
                    <tr>
                        <th scope="row">
                            <label for="enabled"><?php _e('Enable Query Optimization', 'wc-query-optimizer'); ?></label>
                        </th>
                        <td>
                            <label class="wcqo-toggle">
                                <input type="checkbox" name="enabled" id="enabled" value="1" <?php checked($settings['enabled'], true); ?>>
                                <span class="wcqo-slider"></span>
                            </label>
                            <p class="wcqo-help-text"><?php _e('Enable or disable all query optimizations.', 'wc-query-optimizer'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="performance_monitoring"><?php _e('Performance Monitoring', 'wc-query-optimizer'); ?></label>
                        </th>
                        <td>
                            <label class="wcqo-toggle">
                                <input type="checkbox" name="performance_monitoring" id="performance_monitoring" value="1" <?php checked($settings['performance_monitoring'], true); ?>>
                                <span class="wcqo-slider"></span>
                            </label>
                            <p class="wcqo-help-text"><?php _e('Monitor and track query performance metrics.', 'wc-query-optimizer'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="auto_optimize"><?php _e('Auto Optimization', 'wc-query-optimizer'); ?></label>
                        </th>
                        <td>
                            <label class="wcqo-toggle">
                                <input type="checkbox" name="auto_optimize" id="auto_optimize" value="1" <?php checked($settings['auto_optimize'], true); ?>>
                                <span class="wcqo-slider"></span>
                            </label>
                            <p class="wcqo-help-text"><?php _e('Automatically run query optimizations on a schedule.', 'wc-query-optimizer'); ?></p>
                        </td>
                    </tr>
                </table>
            </div>
            
            <!-- Query Optimizations -->
            <div class="wcqo-optimization-grid">
                <div class="wcqo-optimization-card">
                    <h4>
                        <span class="wcqo-status-indicator"></span>
                        <?php _e('Optimize Product Queries', 'wc-query-optimizer'); ?>
                    </h4>
                    <div class="description"><?php _e('Optimize WooCommerce product-related database queries.', 'wc-query-optimizer'); ?></div>
                    <label class="wcqo-toggle">
                        <input type="checkbox" name="optimize_product_queries" value="1" <?php checked($settings['optimizations']['optimize_product_queries'], true); ?>>
                        <span class="wcqo-slider"></span>
                    </label>
                </div>
                
                <div class="wcqo-optimization-card">
                    <h4>
                        <span class="wcqo-status-indicator"></span>
                        <?php _e('Optimize Order Queries', 'wc-query-optimizer'); ?>
                    </h4>
                    <div class="description"><?php _e('Optimize WooCommerce order-related database queries.', 'wc-query-optimizer'); ?></div>
                    <label class="wcqo-toggle">
                        <input type="checkbox" name="optimize_order_queries" value="1" <?php checked($settings['optimizations']['optimize_order_queries'], true); ?>>
                        <span class="wcqo-slider"></span>
                    </label>
                </div>
                
                <div class="wcqo-optimization-card">
                    <h4>
                        <span class="wcqo-status-indicator"></span>
                        <?php _e('Optimize Customer Queries', 'wc-query-optimizer'); ?>
                    </h4>
                    <div class="description"><?php _e('Optimize WooCommerce customer-related database queries.', 'wc-query-optimizer'); ?></div>
                    <label class="wcqo-toggle">
                        <input type="checkbox" name="optimize_customer_queries" value="1" <?php checked($settings['optimizations']['optimize_customer_queries'], true); ?>>
                        <span class="wcqo-slider"></span>
                    </label>
                </div>
                
                <div class="wcqo-optimization-card">
                    <h4>
                        <span class="wcqo-status-indicator"></span>
                        <?php _e('Optimize Meta Queries', 'wc-query-optimizer'); ?>
                    </h4>
                    <div class="description"><?php _e('Optimize post meta and user meta database queries.', 'wc-query-optimizer'); ?></div>
                    <label class="wcqo-toggle">
                        <input type="checkbox" name="optimize_meta_queries" value="1" <?php checked($settings['optimizations']['optimize_meta_queries'], true); ?>>
                        <span class="wcqo-slider"></span>
                    </label>
                </div>
                
                <div class="wcqo-optimization-card">
                    <h4>
                        <span class="wcqo-status-indicator"></span>
                        <?php _e('Optimize Taxonomy Queries', 'wc-query-optimizer'); ?>
                    </h4>
                    <div class="description"><?php _e('Optimize taxonomy and term-related database queries.', 'wc-query-optimizer'); ?></div>
                    <label class="wcqo-toggle">
                        <input type="checkbox" name="optimize_taxonomy_queries" value="1" <?php checked($settings['optimizations']['optimize_taxonomy_queries'], true); ?>>
                        <span class="wcqo-slider"></span>
                    </label>
                </div>
                
                <div class="wcqo-optimization-card">
                    <h4>
                        <span class="wcqo-status-indicator"></span>
                        <?php _e('Optimize Search Queries', 'wc-query-optimizer'); ?>
                    </h4>
                    <div class="description"><?php _e('Optimize search-related database queries.', 'wc-query-optimizer'); ?></div>
                    <label class="wcqo-toggle">
                        <input type="checkbox" name="optimize_search_queries" value="1" <?php checked($settings['optimizations']['optimize_search_queries'], true); ?>>
                        <span class="wcqo-slider"></span>
                    </label>
                </div>
                
                <div class="wcqo-optimization-card">
                    <h4>
                        <span class="wcqo-status-indicator"></span>
                        <?php _e('Optimize Admin Queries', 'wc-query-optimizer'); ?>
                    </h4>
                    <div class="description"><?php _e('Optimize admin area database queries.', 'wc-query-optimizer'); ?></div>
                    <label class="wcqo-toggle">
                        <input type="checkbox" name="optimize_admin_queries" value="1" <?php checked($settings['optimizations']['optimize_admin_queries'], true); ?>>
                        <span class="wcqo-slider"></span>
                    </label>
                </div>
                
                <div class="wcqo-optimization-card">
                    <h4>
                        <span class="wcqo-status-indicator"></span>
                        <?php _e('Cache Frequent Queries', 'wc-query-optimizer'); ?>
                    </h4>
                    <div class="description"><?php _e('Cache frequently used database queries for better performance.', 'wc-query-optimizer'); ?></div>
                    <label class="wcqo-toggle">
                        <input type="checkbox" name="cache_frequent_queries" value="1" <?php checked($settings['optimizations']['cache_frequent_queries'], true); ?>>
                        <span class="wcqo-slider"></span>
                    </label>
                </div>
                
                <div class="wcqo-optimization-card">
                    <h4>
                        <span class="wcqo-status-indicator"></span>
                        <?php _e('Batch Meta Updates', 'wc-query-optimizer'); ?>
                    </h4>
                    <div class="description"><?php _e('Batch meta data updates to reduce database queries.', 'wc-query-optimizer'); ?></div>
                    <label class="wcqo-toggle">
                        <input type="checkbox" name="batch_meta_updates" value="1" <?php checked($settings['optimizations']['batch_meta_updates'], true); ?>>
                        <span class="wcqo-slider"></span>
                    </label>
                </div>
                
                <div class="wcqo-optimization-card">
                    <h4>
                        <span class="wcqo-status-indicator"></span>
                        <?php _e('Optimize Joins', 'wc-query-optimizer'); ?>
                    </h4>
                    <div class="description"><?php _e('Optimize database JOIN operations for better performance.', 'wc-query-optimizer'); ?></div>
                    <label class="wcqo-toggle">
                        <input type="checkbox" name="optimize_joins" value="1" <?php checked($settings['optimizations']['optimize_joins'], true); ?>>
                        <span class="wcqo-slider"></span>
                    </label>
                </div>
            </div>
            
            <!-- Cache Settings -->
            <div class="wcqo-settings-section">
                <h3><?php _e('Cache Settings', 'wc-query-optimizer'); ?></h3>
                
                <table class="wcqo-form-table">
                    <tr>
                        <th scope="row">
                            <label for="cache_duration"><?php _e('Cache Duration (seconds)', 'wc-query-optimizer'); ?></label>
                        </th>
                        <td>
                            <input type="number" name="cache_duration" id="cache_duration" value="<?php echo esc_attr($settings['cache_settings']['cache_duration']); ?>" min="60" max="3600">
                            <p class="wcqo-help-text"><?php _e('How long to cache query results (60-3600 seconds).', 'wc-query-optimizer'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="max_cache_size"><?php _e('Maximum Cache Size', 'wc-query-optimizer'); ?></label>
                        </th>
                        <td>
                            <input type="number" name="max_cache_size" id="max_cache_size" value="<?php echo esc_attr($settings['cache_settings']['max_cache_size']); ?>" min="100" max="10000">
                            <p class="wcqo-help-text"><?php _e('Maximum number of cached queries (100-10000).', 'wc-query-optimizer'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="cache_admin_queries"><?php _e('Cache Admin Queries', 'wc-query-optimizer'); ?></label>
                        </th>
                        <td>
                            <label class="wcqo-toggle">
                                <input type="checkbox" name="cache_admin_queries" id="cache_admin_queries" value="1" <?php checked($settings['cache_settings']['cache_admin_queries'], true); ?>>
                                <span class="wcqo-slider"></span>
                            </label>
                            <p class="wcqo-help-text"><?php _e('Cache queries in admin area.', 'wc-query-optimizer'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="cache_frontend_queries"><?php _e('Cache Frontend Queries', 'wc-query-optimizer'); ?></label>
                        </th>
                        <td>
                            <label class="wcqo-toggle">
                                <input type="checkbox" name="cache_frontend_queries" id="cache_frontend_queries" value="1" <?php checked($settings['cache_settings']['cache_frontend_queries'], true); ?>>
                                <span class="wcqo-slider"></span>
                            </label>
                            <p class="wcqo-help-text"><?php _e('Cache queries on frontend.', 'wc-query-optimizer'); ?></p>
                        </td>
                    </tr>
                </table>
            </div>
            
            <!-- Query Limits -->
            <div class="wcqo-settings-section">
                <h3><?php _e('Query Limits', 'wc-query-optimizer'); ?></h3>
                
                <table class="wcqo-form-table">
                    <tr>
                        <th scope="row">
                            <label for="max_queries_per_page"><?php _e('Max Queries Per Page', 'wc-query-optimizer'); ?></label>
                        </th>
                        <td>
                            <input type="number" name="max_queries_per_page" id="max_queries_per_page" value="<?php echo esc_attr($settings['query_limits']['max_queries_per_page']); ?>" min="10" max="200">
                            <p class="wcqo-help-text"><?php _e('Maximum queries allowed per page load (10-200).', 'wc-query-optimizer'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="slow_query_threshold"><?php _e('Slow Query Threshold (seconds)', 'wc-query-optimizer'); ?></label>
                        </th>
                        <td>
                            <input type="number" name="slow_query_threshold" id="slow_query_threshold" value="<?php echo esc_attr($settings['query_limits']['slow_query_threshold']); ?>" min="0.01" max="10" step="0.01">
                            <p class="wcqo-help-text"><?php _e('Threshold for considering a query slow (0.01-10 seconds).', 'wc-query-optimizer'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="enable_query_logging"><?php _e('Enable Query Logging', 'wc-query-optimizer'); ?></label>
                        </th>
                        <td>
                            <label class="wcqo-toggle">
                                <input type="checkbox" name="enable_query_logging" id="enable_query_logging" value="1" <?php checked($settings['query_limits']['enable_query_logging'], true); ?>>
                                <span class="wcqo-slider"></span>
                            </label>
                            <p class="wcqo-help-text"><?php _e('Log all database queries for analysis.', 'wc-query-optimizer'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="log_slow_queries"><?php _e('Log Slow Queries', 'wc-query-optimizer'); ?></label>
                        </th>
                        <td>
                            <label class="wcqo-toggle">
                                <input type="checkbox" name="log_slow_queries" id="log_slow_queries" value="1" <?php checked($settings['query_limits']['log_slow_queries'], true); ?>>
                                <span class="wcqo-slider"></span>
                            </label>
                            <p class="wcqo-help-text"><?php _e('Log only slow queries for analysis.', 'wc-query-optimizer'); ?></p>
                        </td>
                    </tr>
                </table>
            </div>
            
            <div class="wcqo-settings-section">
                <button type="submit" name="submit" class="wcqo-button">
                    <?php _e('Save Settings', 'wc-query-optimizer'); ?>
                </button>
            </div>
        </form>
    </div>
    
    <!-- Performance Tab -->
    <div id="performance" class="wcqo-tab-content">
        <div class="wcqo-settings-section">
            <h3><?php _e('Current Performance', 'wc-query-optimizer'); ?></h3>
            <p><?php _e('Current page queries:', 'wc-query-optimizer'); ?> <span class="wcqo-current-queries"><?php echo get_num_queries(); ?></span></p>
            <p><?php _e('Current page load time:', 'wc-query-optimizer'); ?> <span class="wcqo-current-load-time"><?php echo round(microtime(true) - $_SERVER['REQUEST_TIME_FLOAT'], 2); ?>s</span></p>
        </div>
        
        <div class="wcqo-settings-section">
            <h3><?php _e('Query Analysis Tools', 'wc-query-optimizer'); ?></h3>
            
            <button type="button" class="wcqo-button wcqo-analyze-queries">
                <?php _e('Analyze Slow Queries', 'wc-query-optimizer'); ?>
            </button>
            
            <button type="button" class="wcqo-button wcqo-button-secondary wcqo-refresh-stats">
                <?php _e('Refresh Stats', 'wc-query-optimizer'); ?>
            </button>
        </div>
    </div>
    
    <!-- Database Tables Tab -->
    <div id="tables" class="wcqo-tab-content">
        <div class="wcqo-table-stats">
            <h3><?php _e('Database Table Statistics', 'wc-query-optimizer'); ?></h3>
            
            <table class="wcqo-table">
                <thead>
                    <tr>
                        <th><?php _e('Table Name', 'wc-query-optimizer'); ?></th>
                        <th><?php _e('Rows', 'wc-query-optimizer'); ?></th>
                        <th><?php _e('Size (MB)', 'wc-query-optimizer'); ?></th>
                        <th><?php _e('Actions', 'wc-query-optimizer'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($table_stats as $table): ?>
                    <tr class="wcqo-table-row" data-table="<?php echo esc_attr($table['table']); ?>">
                        <td><?php echo esc_html($table['name']); ?></td>
                        <td><?php echo number_format($table['rows']); ?></td>
                        <td><?php echo esc_html($table['size']); ?></td>
                        <td>
                            <button type="button" class="wcqo-button wcqo-button-warning wcqo-optimize-table" data-table="<?php echo esc_attr($table['table']); ?>">
                                <?php _e('Optimize', 'wc-query-optimizer'); ?>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <div class="wcqo-warning">
            <strong><?php _e('Warning:', 'wc-query-optimizer'); ?></strong>
            <?php _e('Table optimization may take several minutes on large tables. Do not interrupt the process.', 'wc-query-optimizer'); ?>
        </div>
    </div>
    
    <!-- Settings Tab -->
    <div id="settings" class="wcqo-tab-content">
        <div class="wcqo-settings-section">
            <h3><?php _e('Optimization Status', 'wc-query-optimizer'); ?></h3>
            
            <ul class="wcqo-feature-list">
                <li>
                    <span class="wcqo-feature-icon dashicons dashicons-yes"></span>
                    <strong><?php _e('Product Query Optimization:', 'wc-query-optimizer'); ?></strong>
                    <?php echo $settings['optimizations']['optimize_product_queries'] ? __('Enabled', 'wc-query-optimizer') : __('Disabled', 'wc-query-optimizer'); ?>
                </li>
                <li>
                    <span class="wcqo-feature-icon dashicons dashicons-yes"></span>
                    <strong><?php _e('Order Query Optimization:', 'wc-query-optimizer'); ?></strong>
                    <?php echo $settings['optimizations']['optimize_order_queries'] ? __('Enabled', 'wc-query-optimizer') : __('Disabled', 'wc-query-optimizer'); ?>
                </li>
                <li>
                    <span class="wcqo-feature-icon dashicons dashicons-yes"></span>
                    <strong><?php _e('Meta Query Optimization:', 'wc-query-optimizer'); ?></strong>
                    <?php echo $settings['optimizations']['optimize_meta_queries'] ? __('Enabled', 'wc-query-optimizer') : __('Disabled', 'wc-query-optimizer'); ?>
                </li>
                <li>
                    <span class="wcqo-feature-icon dashicons dashicons-yes"></span>
                    <strong><?php _e('Query Caching:', 'wc-query-optimizer'); ?></strong>
                    <?php echo $settings['optimizations']['cache_frequent_queries'] ? __('Enabled', 'wc-query-optimizer') : __('Disabled', 'wc-query-optimizer'); ?>
                </li>
            </ul>
        </div>
        
        <div class="wcqo-info">
            <strong><?php _e('Tip:', 'wc-query-optimizer'); ?></strong>
            <?php _e('Enable all optimizations for maximum query performance improvement. Monitor the performance tab to see the impact.', 'wc-query-optimizer'); ?>
        </div>
        
        <div class="wcqo-settings-section">
            <h3><?php _e('Tools', 'wc-query-optimizer'); ?></h3>
            
            <button type="button" class="wcqo-button wcqo-clear-cache">
                <?php _e('Clear Query Cache', 'wc-query-optimizer'); ?>
            </button>
        </div>
    </div>
    
    <!-- Help Section -->
    <div class="wcqo-settings-section">
        <h3><?php _e('Help & Documentation', 'wc-query-optimizer'); ?></h3>
        
        <div class="wcqo-info">
            <strong><?php _e('Getting Started:', 'wc-query-optimizer'); ?></strong>
            <?php _e('Enable query optimizations gradually and monitor performance. Start with product and order query optimization for immediate improvements.', 'wc-query-optimizer'); ?>
        </div>
        
        <h4><?php _e('Query Optimization Features:', 'wc-query-optimizer'); ?></h4>
        <ul>
            <li><strong><?php _e('Product Queries:', 'wc-query-optimizer'); ?></strong> <?php _e('Optimizes WooCommerce product-related queries', 'wc-query-optimizer'); ?></li>
            <li><strong><?php _e('Order Queries:', 'wc-query-optimizer'); ?></strong> <?php _e('Optimizes WooCommerce order-related queries', 'wc-query-optimizer'); ?></li>
            <li><strong><?php _e('Meta Queries:', 'wc-query-optimizer'); ?></strong> <?php _e('Optimizes post meta and user meta queries', 'wc-query-optimizer'); ?></li>
            <li><strong><?php _e('Query Caching:', 'wc-query-optimizer'); ?></strong> <?php _e('Caches frequently used queries', 'wc-query-optimizer'); ?></li>
        </ul>
        
        <h4><?php _e('Recommended Settings:', 'wc-query-optimizer'); ?></h4>
        <ul>
            <li><?php _e('Enable all query optimizations for maximum performance', 'wc-query-optimizer'); ?></li>
            <li><?php _e('Set cache duration to 300 seconds', 'wc-query-optimizer'); ?></li>
            <li><?php _e('Set slow query threshold to 0.1 seconds', 'wc-query-optimizer'); ?></li>
            <li><?php _e('Enable query logging for analysis', 'wc-query-optimizer'); ?></li>
        </ul>
    </div>
</div>

