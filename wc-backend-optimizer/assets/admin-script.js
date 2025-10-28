/* WooCommerce Backend Optimizer Admin JavaScript */

jQuery(document).ready(function($) {
    
    // Tab functionality
    $('.wcbo-tab').on('click', function(e) {
        e.preventDefault();
        
        var target = $(this).data('target');
        
        // Remove active class from all tabs and content
        $('.wcbo-tab').removeClass('active');
        $('.wcbo-tab-content').removeClass('active');
        
        // Add active class to clicked tab and corresponding content
        $(this).addClass('active');
        $('#' + target).addClass('active');
    });
    
    // Clear cache functionality
    $('.wcbo-clear-cache').on('click', function(e) {
        e.preventDefault();
        
        var $button = $(this);
        
        $button.prop('disabled', true);
        $button.html('<span class="wcbo-loading"></span>' + wcbo_admin.strings.optimizing);
        
        $.ajax({
            url: wcbo_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'wcbo_clear_cache',
                nonce: wcbo_admin.nonce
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
    
    // Optimize database functionality
    $('.wcbo-optimize-database').on('click', function(e) {
        e.preventDefault();
        
        if (!confirm(wcbo_admin.strings.confirm_optimize)) {
            return;
        }
        
        var $button = $(this);
        
        $button.prop('disabled', true);
        $button.html('<span class="wcbo-loading"></span>' + wcbo_admin.strings.optimizing);
        
        $.ajax({
            url: wcbo_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'wcbo_optimize_database',
                nonce: wcbo_admin.nonce
            },
            success: function(response) {
                if (response.success) {
                    showMessage(response.data.message, 'success');
                    updateOptimizationStats(response.data);
                } else {
                    showMessage(response.data, 'error');
                }
            },
            error: function() {
                showMessage('Request failed', 'error');
            },
            complete: function() {
                $button.prop('disabled', false);
                $button.html('Optimize Database');
            }
        });
    });
    
    // Refresh performance stats
    $('.wcbo-refresh-stats').on('click', function(e) {
        e.preventDefault();
        
        var $button = $(this);
        
        $button.prop('disabled', true);
        $button.html('<span class="wcbo-loading"></span>Refreshing...');
        
        $.ajax({
            url: wcbo_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'wcbo_get_stats',
                nonce: wcbo_admin.nonce
            },
            success: function(response) {
                if (response.success) {
                    updatePerformanceStats(response.data);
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
    if ($('.wcbo-stats-grid').length) {
        setInterval(function() {
            refreshStats();
        }, 30000);
    }
    
    // Form validation
    $('form[name="wcbo-settings"]').on('submit', function(e) {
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
    $('.wcbo-toggle input').on('change', function() {
        var $card = $(this).closest('.wcbo-optimization-card');
        var $status = $card.find('.wcbo-status-indicator');
        
        if ($(this).is(':checked')) {
            $status.removeClass('inactive').addClass('active');
        } else {
            $status.removeClass('active').addClass('inactive');
        }
    });
    
    // Initialize status indicators
    $('.wcbo-toggle input').each(function() {
        var $card = $(this).closest('.wcbo-optimization-card');
        var $status = $card.find('.wcbo-status-indicator');
        
        if ($(this).is(':checked')) {
            $status.addClass('active');
        } else {
            $status.addClass('inactive');
        }
    });
    
    // Performance chart (if Chart.js is available)
    if (typeof Chart !== 'undefined' && $('.wcbo-chart-container').length) {
        initPerformanceChart();
    }
    
    // Helper functions
    function showMessage(message, type) {
        var $message = $('<div class="wcbo-' + type + '">' + message + '</div>');
        $('.wcbo-admin-container').prepend($message);
        
        setTimeout(function() {
            $message.fadeOut(function() {
                $message.remove();
            });
        }, 5000);
    }
    
    function updatePerformanceStats(stats) {
        $('.wcbo-stat-number[data-stat="avg_load_time"]').text(stats.avg_load_time + 's');
        $('.wcbo-stat-number[data-stat="avg_memory_usage"]').text(stats.avg_memory_usage + ' MB');
        $('.wcbo-stat-number[data-stat="avg_queries"]').text(stats.avg_queries);
        $('.wcbo-stat-number[data-stat="total_measurements"]').text(stats.total_measurements);
    }
    
    function updateOptimizationStats(data) {
        if (data.tables_optimized) {
            $('.wcbo-optimization-stats').html(
                '<strong>Last Optimization:</strong> ' + data.tables_optimized + ' tables optimized'
            );
        }
    }
    
    function refreshStats() {
        $.ajax({
            url: wcbo_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'wcbo_get_stats',
                nonce: wcbo_admin.nonce
            },
            success: function(response) {
                if (response.success) {
                    updatePerformanceStats(response.data);
                }
            }
        });
    }
    
    function initPerformanceChart() {
        var ctx = $('.wcbo-chart-container')[0].getContext('2d');
        
        // This would be populated with actual performance data
        var chartData = {
            labels: ['Load Time', 'Memory Usage', 'Database Queries'],
            datasets: [{
                label: 'Performance Metrics',
                data: [0.5, 25, 15], // Example data
                backgroundColor: [
                    'rgba(54, 162, 235, 0.2)',
                    'rgba(255, 99, 132, 0.2)',
                    'rgba(255, 205, 86, 0.2)'
                ],
                borderColor: [
                    'rgba(54, 162, 235, 1)',
                    'rgba(255, 99, 132, 1)',
                    'rgba(255, 205, 86, 1)'
                ],
                borderWidth: 1
            }]
        };
        
        new Chart(ctx, {
            type: 'bar',
            data: chartData,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    }
    
    // Real-time performance monitoring
    function startPerformanceMonitoring() {
        if (window.performance && window.performance.timing) {
            var timing = window.performance.timing;
            var loadTime = timing.loadEventEnd - timing.navigationStart;
            
            // Update load time display
            $('.wcbo-current-load-time').text((loadTime / 1000).toFixed(2) + 's');
        }
    }
    
    // Start monitoring when page loads
    $(window).on('load', function() {
        startPerformanceMonitoring();
    });
    
    // Tooltip functionality
    $('[data-tooltip]').hover(
        function() {
            var tooltip = $(this).data('tooltip');
            $(this).append('<div class="wcbo-tooltip">' + tooltip + '</div>');
        },
        function() {
            $(this).find('.wcbo-tooltip').remove();
        }
    );
    
    // Add tooltip styles
    $('<style>')
        .prop('type', 'text/css')
        .html(`
            .wcbo-tooltip {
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
        `)
        .appendTo('head');
});

