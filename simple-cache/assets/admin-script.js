/**
 * Simple Cache Admin JavaScript
 */

jQuery(document).ready(function($) {
    
    // Clear cache button
    $('#sc-clear-cache').on('click', function(e) {
        e.preventDefault();
        clearCache();
    });
    
    // Test cache button
    $('#sc-test-cache').on('click', function(e) {
        e.preventDefault();
        testCache();
    });
    
    // Refresh stats button
    $('#sc-refresh-stats').on('click', function(e) {
        e.preventDefault();
        refreshStats();
    });
    
    // Settings form change handler
    $('#sc-settings-form').on('change', 'input, select, textarea', function() {
        updateSettingsPreview();
    });
    
    /**
     * Clear all cache
     */
    function clearCache() {
        const $button = $('#sc-clear-cache');
        const originalText = $button.text();
        
        // Update button state
        $button.prop('disabled', true)
               .addClass('sc-button-loading')
               .text(sc_ajax.strings.clearing_cache);
        
        // Make AJAX request
        $.ajax({
            url: sc_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'sc_clear_cache',
                nonce: sc_ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    showNotice('success', sc_ajax.strings.cache_cleared);
                    refreshStats();
                } else {
                    showNotice('error', response.data || sc_ajax.strings.error);
                }
            },
            error: function(xhr, status, error) {
                showNotice('error', sc_ajax.strings.error + ': ' + error);
            },
            complete: function() {
                $button.prop('disabled', false)
                       .removeClass('sc-button-loading')
                       .text(originalText);
            }
        });
    }
    
    /**
     * Test cache functionality
     */
    function testCache() {
        const $button = $('#sc-test-cache');
        const originalText = $button.text();
        
        // Update button state
        $button.prop('disabled', true)
               .addClass('sc-button-loading')
               .text('Testing...');
        
        // Make AJAX request
        $.ajax({
            url: sc_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'sc_test_cache',
                nonce: sc_ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    showNotice('success', sc_ajax.strings.cache_test_passed);
                    if (response.data.cache_header) {
                        showNotice('info', 'Cache header: ' + response.data.cache_header);
                    }
                } else {
                    showNotice('error', sc_ajax.strings.cache_test_failed);
                }
            },
            error: function(xhr, status, error) {
                showNotice('error', sc_ajax.strings.error + ': ' + error);
            },
            complete: function() {
                $button.prop('disabled', false)
                       .removeClass('sc-button-loading')
                       .text(originalText);
            }
        });
    }
    
    /**
     * Refresh cache statistics
     */
    function refreshStats() {
        const $button = $('#sc-refresh-stats');
        const originalText = $button.text();
        
        // Update button state
        $button.prop('disabled', true)
               .addClass('sc-button-loading')
               .text('Refreshing...');
        
        // Make AJAX request
        $.ajax({
            url: sc_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'sc_get_cache_stats',
                nonce: sc_ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    updateStatsDisplay(response.data);
                    showNotice('success', 'Stats refreshed successfully!');
                } else {
                    showNotice('error', 'Failed to refresh stats.');
                }
            },
            error: function(xhr, status, error) {
                showNotice('error', sc_ajax.strings.error + ': ' + error);
            },
            complete: function() {
                $button.prop('disabled', false)
                       .removeClass('sc-button-loading')
                       .text(originalText);
            }
        });
    }
    
    /**
     * Update stats display
     */
    function updateStatsDisplay(stats) {
        // Update status cards
        $('.sc-status-card').each(function() {
            const $card = $(this);
            const $h3 = $card.find('h3');
            const $p = $card.find('p');
            
            if ($p.text().includes('Cache Status')) {
                $h3.text(stats.enabled ? 'Enabled' : 'Disabled');
                $card.removeClass('enabled disabled').addClass(stats.enabled ? 'enabled' : 'disabled');
            } else if ($p.text().includes('Cached Files')) {
                $h3.text(stats.file_count);
            } else if ($p.text().includes('Cache Size')) {
                $h3.text(formatFileSize(stats.total_size));
            } else if ($p.text().includes('Hit Rate')) {
                $h3.text(stats.hit_rate + '%');
            }
        });
    }
    
    /**
     * Update settings preview
     */
    function updateSettingsPreview() {
        const cacheEnabled = $('#cache_enabled').is(':checked');
        const cacheTime = $('#cache_time').val();
        const excludedPages = $('#excluded_pages').val();
        const excludedUserAgents = $('#excluded_user_agents').val();
        
        // Update preview information
        updatePreviewInfo({
            enabled: cacheEnabled,
            time: cacheTime,
            excludedPages: excludedPages,
            excludedUserAgents: excludedUserAgents
        });
    }
    
    /**
     * Update preview information
     */
    function updatePreviewInfo(settings) {
        // This would update any preview information on the page
        // For now, we'll just log the settings
        console.log('Settings updated:', settings);
    }
    
    /**
     * Show notice
     */
    function showNotice(type, message) {
        const noticeClass = `sc-notice-${type}`;
        const notice = `<div class="sc-notice ${noticeClass}">${message}</div>`;
        
        // Remove existing notices
        $('.sc-notice').remove();
        
        // Add new notice
        $('.sc-dashboard').prepend(notice);
        
        // Auto-hide after 5 seconds
        setTimeout(() => {
            $('.sc-notice').fadeOut(300, function() {
                $(this).remove();
            });
        }, 5000);
    }
    
    /**
     * Format file size
     */
    function formatFileSize(bytes) {
        if (bytes === 0) return '0 B';
        
        const k = 1024;
        const sizes = ['B', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }
    
    /**
     * Initialize settings preview
     */
    function initializeSettingsPreview() {
        updateSettingsPreview();
    }
    
    /**
     * Add cache directory info
     */
    function addCacheDirectoryInfo() {
        const cacheDir = '<?php echo SC_CACHE_DIR; ?>';
        const cacheInfo = `
            <div class="sc-cache-directory">
                <h3>Cache Directory Information</h3>
                <p><strong>Directory:</strong> ${cacheDir}</p>
                <p><strong>Permissions:</strong> 755 (recommended)</p>
                <p><strong>Owner:</strong> Web server user</p>
                <p><strong>Size:</strong> <span id="cache-dir-size">Calculating...</span></p>
            </div>
        `;
        
        $('.sc-info').append(cacheInfo);
        
        // Calculate directory size
        calculateDirectorySize();
    }
    
    /**
     * Calculate directory size
     */
    function calculateDirectorySize() {
        // This would typically make an AJAX call to calculate directory size
        // For now, we'll just show a placeholder
        $('#cache-dir-size').text('N/A');
    }
    
    /**
     * Add cache performance tips
     */
    function addPerformanceTips() {
        const tips = `
            <div class="sc-performance-tips">
                <h3>Performance Tips</h3>
                <ul>
                    <li>Enable cache for better performance</li>
                    <li>Set appropriate cache duration (1-4 hours recommended)</li>
                    <li>Exclude pages that change frequently</li>
                    <li>Monitor cache hit rate for optimization</li>
                    <li>Clear cache after major site changes</li>
                </ul>
            </div>
        `;
        
        $('.sc-info').append(tips);
    }
    
    /**
     * Add cache troubleshooting
     */
    function addTroubleshooting() {
        const troubleshooting = `
            <div class="sc-troubleshooting">
                <h3>Troubleshooting</h3>
                <div class="sc-troubleshooting-item">
                    <h4>Cache not working?</h4>
                    <ul>
                        <li>Check if cache is enabled</li>
                        <li>Verify cache directory permissions</li>
                        <li>Test cache functionality</li>
                        <li>Check for plugin conflicts</li>
                    </ul>
                </div>
                <div class="sc-troubleshooting-item">
                    <h4>Low hit rate?</h4>
                    <ul>
                        <li>Increase cache duration</li>
                        <li>Reduce excluded pages</li>
                        <li>Check for dynamic content</li>
                        <li>Monitor user behavior</li>
                    </ul>
                </div>
            </div>
        `;
        
        $('.sc-info').append(troubleshooting);
    }
    
    // Initialize on page load
    initializeSettingsPreview();
    addCacheDirectoryInfo();
    addPerformanceTips();
    addTroubleshooting();
    
    // Auto-refresh stats every 30 seconds
    setInterval(refreshStats, 30000);
});
