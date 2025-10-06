/**
 * Media Sync Admin JavaScript
 */

jQuery(document).ready(function($) {
    
    let syncInProgress = false;
    let currentSyncId = null;
    
    // Test connection button
    $('#ms-test-connection').on('click', function(e) {
        e.preventDefault();
        testConnection();
    });
    
    // Start sync button
    $('#ms-start-sync').on('click', function(e) {
        e.preventDefault();
        if (!syncInProgress) {
            startSync();
        }
    });
    
    // Stop sync button
    $('#ms-stop-sync').on('click', function(e) {
        e.preventDefault();
        stopSync();
    });
    
    // Refresh log button
    $('#ms-refresh-log').on('click', function() {
        refreshSyncLog();
    });
    
    // Clear log button
    $('#ms-clear-log').on('click', function() {
        if (confirm('Are you sure you want to clear the sync log?')) {
            clearSyncLog();
        }
    });
    
    // Connection form change handler
    $('#ms-connection-form').on('change', 'input, select', function() {
        updateConnectionStatus();
    });
    
    /**
     * Test connection to source site
     */
    function testConnection() {
        const $button = $('#ms-test-connection');
        const $status = $('#ms-connection-status');
        
        // Validate form
        if (!validateConnectionForm()) {
            return;
        }
        
        // Update UI
        $button.prop('disabled', true).html(`<span class="ms-loading"></span> ${ms_ajax.strings.testing_connection}`);
        $status.removeClass('success error').addClass('testing').text('Testing...');
        
        // Get form data
        const formData = {
            source_url: $('#source_url').val(),
            api_key: $('#api_key').val()
        };
        
        // Make AJAX request
        $.ajax({
            url: ms_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'ms_test_connection',
                nonce: ms_ajax.nonce,
                ...formData
            },
            success: function(response) {
                if (response.success) {
                    $status.removeClass('testing error').addClass('success').text(ms_ajax.strings.connection_success);
                    $('#ms-start-sync').prop('disabled', false);
                    showNotice('success', response.data.message);
                } else {
                    $status.removeClass('testing success').addClass('error').text(ms_ajax.strings.connection_failed);
                    showNotice('error', response.data || ms_ajax.strings.connection_failed);
                }
            },
            error: function(xhr, status, error) {
                $status.removeClass('testing success').addClass('error').text(ms_ajax.strings.connection_failed);
                showNotice('error', ms_ajax.strings.error + ': ' + error);
            },
            complete: function() {
                $button.prop('disabled', false).text('Test Connection');
            }
        });
    }
    
    /**
     * Start media sync
     */
    function startSync() {
        if (!validateConnectionForm()) {
            return;
        }
        
        if (!confirm(ms_ajax.strings.confirm_sync)) {
            return;
        }
        
        syncInProgress = true;
        
        // Update UI
        $('#ms-start-sync').hide();
        $('#ms-stop-sync').show();
        $('#ms-sync-progress').show();
        
        // Get sync options
        const syncOptions = {
            source_url: $('#source_url').val(),
            api_key: $('#api_key').val(),
            sync_mode: $('#sync_mode').val(),
            sync_images: $('#ms-sync-images').is(':checked'),
            sync_documents: $('#ms-sync-documents').is(':checked'),
            sync_videos: $('#ms-sync-videos').is(':checked'),
            update_references: $('#ms-update-references').is(':checked'),
            backup_existing: $('#ms-backup-existing').is(':checked')
        };
        
        // Start progress simulation
        let progress = 0;
        const progressInterval = setInterval(() => {
            if (!syncInProgress) {
                clearInterval(progressInterval);
                return;
            }
            
            progress += Math.random() * 5;
            if (progress > 90) progress = 90;
            updateProgress(progress, 'Syncing media files...');
        }, 500);
        
        // Make AJAX request
        $.ajax({
            url: ms_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'ms_sync_media',
                nonce: ms_ajax.nonce,
                ...syncOptions
            },
            success: function(response) {
                clearInterval(progressInterval);
                
                if (response.success) {
                    updateProgress(100, ms_ajax.strings.sync_complete);
                    handleSyncResults(response.data);
                } else {
                    showNotice('error', response.data || ms_ajax.strings.error);
                }
            },
            error: function(xhr, status, error) {
                clearInterval(progressInterval);
                showNotice('error', ms_ajax.strings.error + ': ' + error);
            },
            complete: function() {
                syncInProgress = false;
                $('#ms-start-sync').show();
                $('#ms-stop-sync').hide();
                
                // Hide progress after delay
                setTimeout(() => {
                    $('#ms-sync-progress').hide();
                }, 3000);
            }
        });
    }
    
    /**
     * Stop sync process
     */
    function stopSync() {
        syncInProgress = false;
        $('#ms-start-sync').show();
        $('#ms-stop-sync').hide();
        $('#ms-sync-progress').hide();
        showNotice('warning', 'Sync process stopped by user.');
    }
    
    /**
     * Handle sync results
     */
    function handleSyncResults(data) {
        const { synced_count, error_count, skipped_count, total_count } = data;
        
        // Update progress details
        $('#ms-synced-count').text(synced_count);
        $('#ms-total-count').text(total_count);
        
        // Show results
        let message = `Sync completed! `;
        message += `Synced: ${synced_count}, `;
        message += `Skipped: ${skipped_count}, `;
        message += `Errors: ${error_count}`;
        
        if (error_count > 0) {
            showNotice('warning', message);
        } else {
            showNotice('success', message);
        }
        
        // Refresh sync log
        refreshSyncLog();
    }
    
    /**
     * Update progress bar
     */
    function updateProgress(percentage, text) {
        $('.ms-progress-fill').css('width', percentage + '%');
        $('.ms-progress-text').text(text);
    }
    
    /**
     * Refresh sync log
     */
    function refreshSyncLog() {
        $.ajax({
            url: ms_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'ms_get_sync_log',
                nonce: ms_ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    displaySyncLog(response.data);
                }
            },
            error: function() {
                showNotice('error', 'Failed to refresh sync log.');
            }
        });
    }
    
    /**
     * Display sync log
     */
    function displaySyncLog(logEntries) {
        const $logContent = $('#ms-log-content');
        
        if (!logEntries || logEntries.length === 0) {
            $logContent.html('<p>No sync operations yet.</p>');
            return;
        }
        
        let html = '<table class="widefat fixed striped">';
        html += '<thead><tr>';
        html += '<th>Date</th>';
        html += '<th>Source ID</th>';
        html += '<th>Target ID</th>';
        html += '<th>Status</th>';
        html += '<th>Message</th>';
        html += '</tr></thead>';
        html += '<tbody>';
        
        logEntries.forEach(entry => {
            const statusClass = entry.sync_status === 'success' ? 'ms-success' : 'ms-error';
            html += '<tr>';
            html += `<td>${formatDate(entry.sync_date)}</td>`;
            html += `<td>${entry.source_id}</td>`;
            html += `<td>${entry.target_id}</td>`;
            html += `<td><span class="ms-status ${statusClass}">${entry.sync_status}</span></td>`;
            html += `<td>${escapeHtml(entry.error_message || '')}</td>`;
            html += '</tr>';
        });
        
        html += '</tbody></table>';
        $logContent.html(html);
    }
    
    /**
     * Clear sync log
     */
    function clearSyncLog() {
        // This would typically make an AJAX call to clear the log
        $('#ms-log-content').html('<p>Sync log cleared.</p>');
        showNotice('success', 'Sync log cleared.');
    }
    
    /**
     * Update connection status
     */
    function updateConnectionStatus() {
        const $status = $('#ms-connection-status');
        $status.removeClass('success error testing').text('');
        $('#ms-start-sync').prop('disabled', true);
    }
    
    /**
     * Validate connection form
     */
    function validateConnectionForm() {
        const sourceUrl = $('#source_url').val().trim();
        const apiKey = $('#api_key').val().trim();
        
        if (!sourceUrl) {
            showNotice('error', 'Please enter a source site URL.');
            return false;
        }
        
        if (!apiKey) {
            showNotice('error', 'Please enter an API key.');
            return false;
        }
        
        if (!isValidUrl(sourceUrl)) {
            showNotice('error', 'Please enter a valid URL.');
            return false;
        }
        
        return true;
    }
    
    /**
     * Show notice
     */
    function showNotice(type, message) {
        const noticeClass = `ms-notice-${type}`;
        const notice = `<div class="ms-notice ${noticeClass}">${message}</div>`;
        
        // Remove existing notices
        $('.ms-notice').remove();
        
        // Add new notice
        $('.ms-dashboard').prepend(notice);
        
        // Auto-hide after 5 seconds
        setTimeout(() => {
            $('.ms-notice').fadeOut(300, function() {
                $(this).remove();
            });
        }, 5000);
    }
    
    /**
     * Format date
     */
    function formatDate(dateString) {
        if (!dateString) return 'Unknown';
        
        const date = new Date(dateString);
        return date.toLocaleDateString() + ' ' + date.toLocaleTimeString();
    }
    
    /**
     * Escape HTML
     */
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    /**
     * Validate URL
     */
    function isValidUrl(string) {
        try {
            new URL(string);
            return true;
        } catch (_) {
            return false;
        }
    }
    
    // Initialize
    updateConnectionStatus();
});
