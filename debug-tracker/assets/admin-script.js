/**
 * Debug Tracker Admin JavaScript
 */

jQuery(document).ready(function($) {
    
    let currentPage = 1;
    let isLoading = false;
    
    // Load initial data
    loadTrackingData();
    
    // Refresh data button
    $('#dt-refresh-data').on('click', function(e) {
        e.preventDefault();
        loadTrackingData();
    });
    
    // Clear data button
    $('#dt-clear-data').on('click', function(e) {
        e.preventDefault();
        clearTrackingData();
    });
    
    // Export data button
    $('#dt-export-data').on('click', function(e) {
        e.preventDefault();
        exportTrackingData();
    });
    
    // Settings form change handler
    $('.dt-settings form').on('change', 'input, select', function() {
        updateSettingsPreview();
    });
    
    /**
     * Load tracking data
     */
    function loadTrackingData() {
        if (isLoading) return;
        
        isLoading = true;
        const $button = $('#dt-refresh-data');
        const originalText = $button.text();
        
        $button.prop('disabled', true).text(dt_ajax.strings.loading);
        
        $.ajax({
            url: dt_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'dt_get_tracking_data',
                nonce: dt_ajax.nonce,
                page: currentPage
            },
            success: function(response) {
                if (response.success) {
                    displayTrackingData(response.data);
                } else {
                    showNotice('error', response.data || dt_ajax.strings.error);
                }
            },
            error: function(xhr, status, error) {
                showNotice('error', dt_ajax.strings.error + ': ' + error);
            },
            complete: function() {
                isLoading = false;
                $button.prop('disabled', false).text(originalText);
            }
        });
    }
    
    /**
     * Display tracking data
     */
    function displayTrackingData(data) {
        const $content = $('#dt-data-content');
        
        if (!data.logs || data.logs.length === 0) {
            $content.html(`
                <div class="dt-no-data">
                    <h3>${dt_ajax.strings.no_data}</h3>
                    <p>No tracking data found. Start using the site to see tracked actions.</p>
                </div>
            `);
            return;
        }
        
        let html = '<table class="dt-log-table">';
        html += '<thead><tr>';
        html += '<th>Timestamp</th>';
        html += '<th>User</th>';
        html += '<th>Action</th>';
        html += '<th>Description</th>';
        html += '<th>Data</th>';
        html += '<th>Severity</th>';
        html += '</tr></thead>';
        html += '<tbody>';
        
        data.logs.forEach(log => {
            const userInfo = getUserInfo(log.user_id);
            const severityClass = `dt-severity-${log.severity}`;
            const actionData = log.action_data ? JSON.parse(log.action_data) : {};
            
            html += '<tr>';
            html += `<td class="dt-timestamp">${formatTimestamp(log.timestamp)}</td>`;
            html += `<td class="dt-user-info">${userInfo}</td>`;
            html += `<td class="dt-action-type">${formatActionType(log.action_type)}</td>`;
            html += `<td class="dt-description">${escapeHtml(log.action_description)}</td>`;
            html += `<td class="dt-data-json" title="${escapeHtml(JSON.stringify(actionData, null, 2))}">${formatActionData(actionData)}</td>`;
            html += `<td><span class="dt-severity ${severityClass}">${log.severity}</span></td>`;
            html += '</tr>';
        });
        
        html += '</tbody></table>';
        
        // Add pagination
        if (data.total > data.per_page) {
            html += createPagination(data);
        }
        
        $content.html(html);
    }
    
    /**
     * Get user info
     */
    function getUserInfo(userId) {
        if (!userId || userId === '0') {
            return '<span class="dt-user-avatar">G</span><span class="dt-user-name">Guest</span>';
        }
        
        // This would typically fetch user data via AJAX
        // For now, we'll use a placeholder
        return `<span class="dt-user-avatar">U</span><span class="dt-user-name">User ${userId}</span>`;
    }
    
    /**
     * Format action type
     */
    function formatActionType(actionType) {
        const actionTypes = {
            'user_login': 'Login',
            'user_logout': 'Logout',
            'page_view': 'Page View',
            'post_created': 'Post Created',
            'post_updated': 'Post Updated',
            'post_deleted': 'Post Deleted',
            'comment_created': 'Comment Created',
            'comment_status_change': 'Comment Status',
            'plugin_activated': 'Plugin Activated',
            'plugin_deactivated': 'Plugin Deactivated',
            'theme_changed': 'Theme Changed',
            'frontend_error': 'Frontend Error',
            'performance': 'Performance',
            'click': 'Click',
            'form_submit': 'Form Submit',
            'input_blur': 'Input Blur',
            'page_hidden': 'Page Hidden',
            'page_visible': 'Page Visible',
            'page_unload': 'Page Unload',
            'scroll_depth': 'Scroll Depth',
            'time_on_page': 'Time on Page',
            'window_focus': 'Window Focus',
            'window_blur': 'Window Blur',
            'ajax_request': 'AJAX Request',
            'ajax_error': 'AJAX Error'
        };
        
        return actionTypes[actionType] || actionType;
    }
    
    /**
     * Format action data
     */
    function formatActionData(data) {
        if (!data || Object.keys(data).length === 0) {
            return '-';
        }
        
        const keys = Object.keys(data);
        if (keys.length === 1) {
            return `${keys[0]}: ${data[keys[0]]}`;
        }
        
        return `${keys.length} fields`;
    }
    
    /**
     * Format timestamp
     */
    function formatTimestamp(timestamp) {
        const date = new Date(timestamp);
        return date.toLocaleDateString() + ' ' + date.toLocaleTimeString();
    }
    
    /**
     * Create pagination
     */
    function createPagination(data) {
        const totalPages = Math.ceil(data.total / data.per_page);
        const currentPage = data.page;
        
        let html = '<div class="dt-pagination">';
        
        // Previous button
        if (currentPage > 1) {
            html += `<button onclick="loadPage(${currentPage - 1})">Previous</button>`;
        } else {
            html += '<button disabled>Previous</button>';
        }
        
        // Page info
        html += `<span class="dt-page-info">Page ${currentPage} of ${totalPages}</span>`;
        
        // Next button
        if (currentPage < totalPages) {
            html += `<button onclick="loadPage(${currentPage + 1})">Next</button>`;
        } else {
            html += '<button disabled>Next</button>';
        }
        
        html += '</div>';
        
        return html;
    }
    
    /**
     * Load specific page
     */
    window.loadPage = function(page) {
        currentPage = page;
        loadTrackingData();
    };
    
    /**
     * Clear tracking data
     */
    function clearTrackingData() {
        if (!confirm(dt_ajax.strings.confirm_clear)) {
            return;
        }
        
        const $button = $('#dt-clear-data');
        const originalText = $button.text();
        
        $button.prop('disabled', true).text('Clearing...');
        
        $.ajax({
            url: dt_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'dt_clear_tracking_data',
                nonce: dt_ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    showNotice('success', dt_ajax.strings.data_cleared);
                    loadTrackingData();
                } else {
                    showNotice('error', response.data || dt_ajax.strings.error);
                }
            },
            error: function(xhr, status, error) {
                showNotice('error', dt_ajax.strings.error + ': ' + error);
            },
            complete: function() {
                $button.prop('disabled', false).text(originalText);
            }
        });
    }
    
    /**
     * Export tracking data
     */
    function exportTrackingData() {
        const $button = $('#dt-export-data');
        const originalText = $button.text();
        
        $button.prop('disabled', true).text('Exporting...');
        
        $.ajax({
            url: dt_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'dt_export_tracking_data',
                nonce: dt_ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    showNotice('success', dt_ajax.strings.export_started);
                    
                    // Create download link
                    const downloadLink = document.createElement('a');
                    downloadLink.href = response.data.download_url;
                    downloadLink.download = response.data.filename;
                    downloadLink.click();
                } else {
                    showNotice('error', response.data || dt_ajax.strings.error);
                }
            },
            error: function(xhr, status, error) {
                showNotice('error', dt_ajax.strings.error + ': ' + error);
            },
            complete: function() {
                $button.prop('disabled', false).text(originalText);
            }
        });
    }
    
    /**
     * Update settings preview
     */
    function updateSettingsPreview() {
        const trackingEnabled = $('#tracking_enabled').is(':checked');
        const trackingLevel = $('#tracking_level').val();
        const maxLogEntries = $('#max_log_entries').val();
        const retentionDays = $('#retention_days').val();
        
        // Update preview information
        updatePreviewInfo({
            enabled: trackingEnabled,
            level: trackingLevel,
            maxEntries: maxLogEntries,
            retentionDays: retentionDays
        });
    }
    
    /**
     * Update preview information
     */
    function updatePreviewInfo(settings) {
        // Create or update preview section
        let $preview = $('.dt-settings-preview');
        if ($preview.length === 0) {
            $preview = $('<div class="dt-settings-preview"></div>');
            $('.dt-settings').append($preview);
        }
        
        const previewHtml = `
            <h4>Settings Preview</h4>
            <p><strong>Tracking:</strong> ${settings.enabled ? 'Enabled' : 'Disabled'}</p>
            <p><strong>Level:</strong> ${settings.level}</p>
            <p><strong>Max Entries:</strong> ${settings.maxEntries}</p>
            <p><strong>Retention:</strong> ${settings.retentionDays} days</p>
        `;
        
        $preview.html(previewHtml);
    }
    
    /**
     * Show notice
     */
    function showNotice(type, message) {
        const noticeClass = `dt-notice-${type}`;
        const notice = `<div class="dt-notice ${noticeClass}">${message}</div>`;
        
        // Remove existing notices
        $('.dt-notice').remove();
        
        // Add new notice
        $('.dt-dashboard').prepend(notice);
        
        // Auto-hide after 5 seconds
        setTimeout(() => {
            $('.dt-notice').fadeOut(300, function() {
                $(this).remove();
            });
        }, 5000);
    }
    
    /**
     * Escape HTML
     */
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    // Initialize
    updateSettingsPreview();
});
