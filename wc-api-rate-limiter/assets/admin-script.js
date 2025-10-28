/* WooCommerce API Rate Limiter Admin JavaScript */

jQuery(document).ready(function($) {
    
    // Test Rate Limit functionality
    $('.wcarl-test-rate-limit').on('click', function(e) {
        e.preventDefault();
        
        var $button = $(this);
        var $result = $('.wcarl-test-result');
        var apiType = $button.data('api-type');
        
        $button.prop('disabled', true);
        $button.html('<span class="wcarl-loading"></span>' + wcarl_admin.strings.testing);
        
        $.ajax({
            url: wcarl_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'wcarl_test_rate_limit',
                api_type: apiType,
                nonce: wcarl_admin.nonce
            },
            success: function(response) {
                if (response.success) {
                    $result.removeClass('error').addClass('success');
                    $result.html(
                        '<strong>' + wcarl_admin.strings.success + '</strong><br>' +
                        'Client IP: ' + response.data.client_ip + '<br>' +
                        'API Type: ' + response.data.api_type + '<br>' +
                        'Within Limit: ' + (response.data.within_limit ? 'Yes' : 'No')
                    ).show();
                } else {
                    $result.removeClass('success').addClass('error');
                    $result.html('<strong>' + wcarl_admin.strings.error + '</strong><br>' + response.data).show();
                }
            },
            error: function() {
                $result.removeClass('success').addClass('error');
                $result.html('<strong>' + wcarl_admin.strings.error + '</strong><br>Request failed').show();
            },
            complete: function() {
                $button.prop('disabled', false);
                $button.html('Test Rate Limit');
            }
        });
    });
    
    // Clear logs functionality
    $('.wcarl-clear-logs').on('click', function(e) {
        e.preventDefault();
        
        if (!confirm('Are you sure you want to clear all API logs? This action cannot be undone.')) {
            return;
        }
        
        var $button = $(this);
        
        $button.prop('disabled', true);
        $button.html('<span class="wcarl-loading"></span>Clearing...');
        
        $.ajax({
            url: wcarl_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'wcarl_clear_logs',
                nonce: wcarl_admin.nonce
            },
            success: function(response) {
                if (response.success) {
                    location.reload();
                } else {
                    alert('Error: ' + response.data);
                }
            },
            error: function() {
                alert('Request failed');
            },
            complete: function() {
                $button.prop('disabled', false);
                $button.html('Clear Logs');
            }
        });
    });
    
    // Auto-refresh stats every 30 seconds
    if ($('.wcarl-stats-grid').length) {
        setInterval(function() {
            location.reload();
        }, 30000);
    }
    
    // Form validation
    $('form[name="wcarl-settings"]').on('submit', function(e) {
        var isValid = true;
        var errors = [];
        
        // Validate rate limit values
        $('input[type="number"]').each(function() {
            var value = parseInt($(this).val());
            var min = parseInt($(this).attr('min')) || 0;
            var max = parseInt($(this).attr('max')) || 999999;
            
            if (isNaN(value) || value < min || value > max) {
                isValid = false;
                errors.push($(this).attr('name') + ' must be between ' + min + ' and ' + max);
            }
        });
        
        // Validate IP addresses
        $('textarea[name="blocked_ips"], textarea[name="whitelisted_ips"]').each(function() {
            var ips = $(this).val().split('\n');
            for (var i = 0; i < ips.length; i++) {
                var ip = ips[i].trim();
                if (ip && !isValidIP(ip)) {
                    isValid = false;
                    errors.push('Invalid IP address: ' + ip);
                }
            }
        });
        
        if (!isValid) {
            e.preventDefault();
            alert('Please fix the following errors:\n\n' + errors.join('\n'));
        }
    });
    
    // IP validation helper
    function isValidIP(ip) {
        var ipRegex = /^(?:(?:25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?)\.){3}(?:25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?)$/;
        var cidrRegex = /^(?:(?:25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?)\.){3}(?:25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?)\/(?:[0-9]|[1-2][0-9]|3[0-2])$/;
        
        return ipRegex.test(ip) || cidrRegex.test(ip);
    }
    
    // Toggle sections
    $('.wcarl-toggle-section').on('click', function(e) {
        e.preventDefault();
        var $target = $($(this).data('target'));
        var $icon = $(this).find('.dashicons');
        
        if ($target.is(':visible')) {
            $target.slideUp();
            $icon.removeClass('dashicons-arrow-up').addClass('dashicons-arrow-down');
        } else {
            $target.slideDown();
            $icon.removeClass('dashicons-arrow-down').addClass('dashicons-arrow-up');
        }
    });
    
    // Real-time stats updates
    function updateStats() {
        $.ajax({
            url: wcarl_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'wcarl_get_stats',
                nonce: wcarl_admin.nonce
            },
            success: function(response) {
                if (response.success) {
                    // Update stat numbers
                    $('.wcarl-stat-number').each(function() {
                        var $this = $(this);
                        var statType = $this.data('stat-type');
                        if (response.data[statType] !== undefined) {
                            $this.text(response.data[statType]);
                        }
                    });
                }
            }
        });
    }
    
    // Update stats every 10 seconds if on stats page
    if ($('.wcarl-stats-grid').length) {
        setInterval(updateStats, 10000);
    }
    
    // Tooltip functionality
    $('[data-tooltip]').hover(
        function() {
            var tooltip = $(this).data('tooltip');
            $(this).append('<div class="wcarl-tooltip">' + tooltip + '</div>');
        },
        function() {
            $(this).find('.wcarl-tooltip').remove();
        }
    );
    
    // Add tooltip styles
    $('<style>')
        .prop('type', 'text/css')
        .html(`
            .wcarl-tooltip {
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

