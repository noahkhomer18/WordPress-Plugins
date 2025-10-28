/* WooCommerce Query Optimizer Admin JavaScript */

jQuery(document).ready(function($) {
    
    // Tab functionality
    $('.wcqo-tab').on('click', function(e) {
        e.preventDefault();
        
        var target = $(this).data('target');
        
        // Remove active class from all tabs and content
        $('.wcqo-tab').removeClass('active');
        $('.wcqo-tab-content').removeClass('active');
        
        // Add active class to clicked tab and corresponding content
        $(this).addClass('active');
        $('#' + target).addClass('active');
    });
    
    // Clear cache functionality
    $('.wcqo-clear-cache').on('click', function(e) {
        e.preventDefault();
        
        var $button = $(this);
        
        $button.prop('disabled', true);
        $button.html('<span class="wcqo-loading"></span>Clearing...');
        
        $.ajax({
            url: wcqo_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'wcqo_clear_cache',
                nonce: wcqo_admin.nonce
            },
            success: function(response) {
                if (response.success) {
                    showMessage(response.data, 'success');
                } else {
                    showMessage(response.data, 'error');
                }
            },
            error: function() {
                showMessage('Request failed', 'error');
            },
            complete: function() {
                $button.prop('disabled', false);
                $button.html('Clear Cache');
            }
        });
    });
    
    // Analyze queries functionality
    $('.wcqo-analyze-queries').on('click', function(e) {
        e.preventDefault();
        
        var $button = $(this);
        
        $button.prop('disabled', true);
        $button.html('<span class="wcqo-loading"></span>' + wcqo_admin.strings.analyzing);
        
        $.ajax({
            url: wcqo_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'wcqo_analyze_queries',
                nonce: wcqo_admin.nonce
            },
            success: function(response) {
                if (response.success) {
                    displayQueryAnalysis(response.data);
                    showMessage('Query analysis completed', 'success');
                } else {
                    showMessage(response.data, 'error');
                }
            },
            error: function() {
                showMessage('Request failed', 'error');
            },
            complete: function() {
                $button.prop('disabled', false);
                $button.html('Analyze Queries');
            }
        });
    });
    
    // Optimize table functionality
    $('.wcqo-optimize-table').on('click', function(e) {
        e.preventDefault();
        
        if (!confirm(wcqo_admin.strings.confirm_optimize)) {
            return;
        }
        
        var $button = $(this);
        var tableName = $button.data('table');
        
        $button.prop('disabled', true);
        $button.html('<span class="wcqo-loading"></span>' + wcqo_admin.strings.optimizing);
        
        $.ajax({
            url: wcqo_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'wcqo_optimize_table',
                table_name: tableName,
                nonce: wcqo_admin.nonce
            },
            success: function(response) {
                if (response.success) {
                    showMessage(response.data.message, 'success');
                    updateTableStats(tableName);
                } else {
                    showMessage(response.data, 'error');
                }
            },
            error: function() {
                showMessage('Request failed', 'error');
            },
            complete: function() {
                $button.prop('disabled', false);
                $button.html('Optimize');
            }
        });
    });
    
    // Refresh stats functionality
    $('.wcqo-refresh-stats').on('click', function(e) {
        e.preventDefault();
        
        var $button = $(this);
        
        $button.prop('disabled', true);
        $button.html('<span class="wcqo-loading"></span>Refreshing...');
        
        $.ajax({
            url: wcqo_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'wcqo_get_stats',
                nonce: wcqo_admin.nonce
            },
            success: function(response) {
                if (response.success) {
                    updateStats(response.data);
                } else {
                    showMessage(response.data, 'error');
                }
            },
            error: function() {
                showMessage('Request failed', 'error');
            },
            complete: function() {
                $button.prop('disabled', false);
                $button.html('Refresh Stats');
            }
        });
    });
    
    // Auto-refresh stats every 30 seconds
    if ($('.wcqo-stats-grid').length) {
        setInterval(function() {
            refreshStats();
        }, 30000);
    }
    
    // Form validation
    $('form[name="wcqo-settings"]').on('submit', function(e) {
        var isValid = true;
        var errors = [];
        
        // Validate numeric inputs
        $('input[type="number"]').each(function() {
            var value = parseInt($(this).val());
            var min = parseInt($(this).attr('min')) || 0;
            var max = parseInt($(this).attr('max')) || 999999;
            
            if (isNaN(value) || value < min || value > max) {
                isValid = false;
                errors.push($(this).attr('name') + ' must be between ' + min + ' and ' + max);
            }
        });
        
        if (!isValid) {
            e.preventDefault();
            showMessage('Please fix the following errors:\n\n' + errors.join('\n'), 'error');
        }
    });
    
    // Optimization toggle effects
    $('.wcqo-toggle input').on('change', function() {
        var $card = $(this).closest('.wcqo-optimization-card');
        var $status = $card.find('.wcqo-status-indicator');
        
        if ($(this).is(':checked')) {
            $status.removeClass('inactive').addClass('active');
        } else {
            $status.removeClass('active').addClass('inactive');
        }
    });
    
    // Initialize status indicators
    $('.wcqo-toggle input').each(function() {
        var $card = $(this).closest('.wcqo-optimization-card');
        var $status = $card.find('.wcqo-status-indicator');
        
        if ($(this).is(':checked')) {
            $status.addClass('active');
        } else {
            $status.addClass('inactive');
        }
    });
    
    // Helper functions
    function showMessage(message, type) {
        var $message = $('<div class="wcqo-' + type + '">' + message + '</div>');
        $('.wcqo-admin-container').prepend($message);
        
        setTimeout(function() {
            $message.fadeOut(function() {
                $message.remove();
            });
        }, 5000);
    }
    
    function updateStats(stats) {
        $('.wcqo-stat-number[data-stat="avg_queries"]').text(stats.avg_queries);
        $('.wcqo-stat-number[data-stat="avg_query_time"]').text(stats.avg_query_time + 's');
        $('.wcqo-stat-number[data-stat="avg_optimized"]').text(stats.avg_optimized);
        $('.wcqo-stat-number[data-stat="total_measurements"]').text(stats.total_measurements);
    }
    
    function updateTableStats(tableName) {
        // Update table stats after optimization
        $('.wcqo-table-row[data-table="' + tableName + '"]').addClass('optimized');
    }
    
    function displayQueryAnalysis(data) {
        var $analysisContainer = $('.wcqo-query-analysis');
        
        if (!$analysisContainer.length) {
            $analysisContainer = $('<div class="wcqo-query-analysis"></div>');
            $('.wcqo-admin-container').append($analysisContainer);
        }
        
        var html = '<h3>Query Analysis Results</h3>';
        html += '<p>Found ' + data.total_slow_queries + ' slow queries in the last hour.</p>';
        
        if (data.slow_queries && data.slow_queries.length > 0) {
            html += '<table class="wcqo-table">';
            html += '<thead><tr><th>Query Time</th><th>Rows Examined</th><th>SQL Text</th></tr></thead>';
            html += '<tbody>';
            
            data.slow_queries.forEach(function(query) {
                html += '<tr>';
                html += '<td>' + query.query_time + 's</td>';
                html += '<td>' + query.rows_examined + '</td>';
                html += '<td><code>' + query.sql_text.substring(0, 100) + '...</code></td>';
                html += '</tr>';
            });
            
            html += '</tbody></table>';
        }
        
        $analysisContainer.html(html);
    }
    
    function refreshStats() {
        $.ajax({
            url: wcqo_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'wcqo_get_stats',
                nonce: wcqo_admin.nonce
            },
            success: function(response) {
                if (response.success) {
                    updateStats(response.data);
                }
            }
        });
    }
    
    // Real-time query monitoring
    function startQueryMonitoring() {
        if (window.performance && window.performance.timing) {
            var timing = window.performance.timing;
            var loadTime = timing.loadEventEnd - timing.navigationStart;
            
            // Update load time display
            $('.wcqo-current-load-time').text((loadTime / 1000).toFixed(2) + 's');
        }
    }
    
    // Start monitoring when page loads
    $(window).on('load', function() {
        startQueryMonitoring();
    });
    
    // Tooltip functionality
    $('[data-tooltip]').hover(
        function() {
            var tooltip = $(this).data('tooltip');
            $(this).append('<div class="wcqo-tooltip">' + tooltip + '</div>');
        },
        function() {
            $(this).find('.wcqo-tooltip').remove();
        }
    );
    
    // Add tooltip styles
    $('<style>')
        .prop('type', 'text/css')
        .html(`
            .wcqo-tooltip {
                position: absolute;
                background: #333;
                color: #fff;
                padding: 5px 10px;
                border-radius: 3px;
                font-size: 12px;
                z-index: 1000;
                white-space: nowrap;
                pointer-events: none;
            }
            
            .wcqo-table-row.optimized {
                background-color: #d4edda;
            }
        `)
        .appendTo('head');
});

