/**
 * Media Cleanup Admin JavaScript
 */

jQuery(document).ready(function($) {
    
    let scanInProgress = false;
    let currentResults = [];
    
    // Start scan button
    $('#mc-start-scan').on('click', function(e) {
        e.preventDefault();
        
        if (scanInProgress) {
            return;
        }
        
        startScan();
    });
    
    // Select all button
    $('#mc-select-all').on('click', function() {
        $('.mc-media-checkbox').prop('checked', true);
        $('.mc-media-item').addClass('selected');
        updateDeleteButton();
    });
    
    // Deselect all button
    $('#mc-deselect-all').on('click', function() {
        $('.mc-media-checkbox').prop('checked', false);
        $('.mc-media-item').removeClass('selected');
        updateDeleteButton();
    });
    
    // Delete selected button
    $('#mc-delete-selected').on('click', function() {
        if (!confirm(mc_ajax.strings.confirm_delete)) {
            return;
        }
        
        deleteSelectedMedia();
    });
    
    // Individual checkbox change
    $(document).on('change', '.mc-media-checkbox', function() {
        const $item = $(this).closest('.mc-media-item');
        if ($(this).is(':checked')) {
            $item.addClass('selected');
        } else {
            $item.removeClass('selected');
        }
        updateDeleteButton();
    });
    
    // View media button
    $(document).on('click', '.mc-view-button', function(e) {
        e.preventDefault();
        const mediaId = $(this).data('media-id');
        viewMediaDetails(mediaId);
    });
    
    /**
     * Start the media scan
     */
    function startScan() {
        scanInProgress = true;
        
        // Update UI
        $('#mc-start-scan').prop('disabled', true).text(mc_ajax.strings.scanning);
        $('#mc-scan-progress').show();
        $('#mc-results').hide();
        
        // Get scan options
        const scanOptions = {
            scan_posts: $('#mc-scan-posts').is(':checked'),
            scan_custom_fields: $('#mc-scan-custom-fields').is(':checked'),
            scan_elementor: $('#mc-scan-elementor').is(':checked'),
            scan_theme_files: $('#mc-scan-theme-files').is(':checked')
        };
        
        // Simulate progress
        let progress = 0;
        const progressInterval = setInterval(() => {
            progress += Math.random() * 10;
            if (progress > 90) progress = 90;
            updateProgress(progress);
        }, 200);
        
        // Make AJAX request
        $.ajax({
            url: mc_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'mc_scan_media',
                nonce: mc_ajax.nonce,
                ...scanOptions
            },
            success: function(response) {
                clearInterval(progressInterval);
                updateProgress(100);
                
                setTimeout(() => {
                    handleScanResults(response.data);
                }, 500);
            },
            error: function(xhr, status, error) {
                clearInterval(progressInterval);
                showNotice('error', mc_ajax.strings.error + ': ' + error);
                resetScanUI();
            }
        });
    }
    
    /**
     * Handle scan results
     */
    function handleScanResults(data) {
        currentResults = data.unused_media || [];
        
        // Update statistics
        $('#mc-unused-count').text(data.total_found || 0);
        $('#mc-potential-savings').text(formatFileSize(data.total_size || 0));
        
        // Show results
        displayResults(currentResults);
        $('#mc-results').show();
        
        // Reset scan UI
        resetScanUI();
        
        // Show success message
        if (data.total_found === 0) {
            showNotice('success', mc_ajax.strings.no_unused_media);
        } else {
            showNotice('success', mc_ajax.strings.scan_complete);
        }
    }
    
    /**
     * Display scan results
     */
    function displayResults(mediaIds) {
        const $resultsList = $('#mc-results-list');
        $resultsList.empty();
        
        if (mediaIds.length === 0) {
            $resultsList.html(`
                <div class="mc-no-results">
                    <h3>${mc_ajax.strings.no_unused_media}</h3>
                    <p>Your media library is clean!</p>
                </div>
            `);
            return;
        }
        
        // Load media details for each ID
        mediaIds.forEach((mediaId, index) => {
            loadMediaDetails(mediaId, index);
        });
    }
    
    /**
     * Load media details
     */
    function loadMediaDetails(mediaId, index) {
        $.ajax({
            url: mc_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'mc_get_media_details',
                nonce: mc_ajax.nonce,
                media_id: mediaId
            },
            success: function(response) {
                if (response.success) {
                    displayMediaItem(response.data, index);
                }
            },
            error: function() {
                // Show placeholder for failed loads
                displayMediaItem({
                    id: mediaId,
                    title: 'Unknown Media',
                    filename: 'unknown',
                    file_size: 0,
                    thumbnail: '<div class="mc-media-thumbnail" style="background: #f0f0f1; display: flex; align-items: center; justify-content: center; color: #666;">?</div>'
                }, index);
            }
        });
    }
    
    /**
     * Display individual media item
     */
    function displayMediaItem(media, index) {
        const $resultsList = $('#mc-results-list');
        
        const mediaItem = `
            <div class="mc-media-item" data-media-id="${media.id}">
                <input type="checkbox" class="mc-media-checkbox" value="${media.id}">
                <div class="mc-media-thumbnail">
                    ${media.thumbnail || '<div style="background: #f0f0f1; display: flex; align-items: center; justify-content: center; color: #666;">?</div>'}
                </div>
                <div class="mc-media-info">
                    <h4 class="mc-media-title">${escapeHtml(media.title || 'Untitled')}</h4>
                    <div class="mc-media-details">
                        <div class="mc-media-detail">
                            <strong>File:</strong> ${escapeHtml(media.filename || 'unknown')}
                        </div>
                        <div class="mc-media-detail">
                            <strong>Size:</strong> <span class="mc-file-size">${formatFileSize(media.file_size || 0)}</span>
                        </div>
                        <div class="mc-media-detail">
                            <strong>Date:</strong> ${formatDate(media.date)}
                        </div>
                        <div class="mc-media-detail">
                            <strong>Author:</strong> ${escapeHtml(media.author || 'Unknown')}
                        </div>
                    </div>
                </div>
                <div class="mc-media-actions">
                    <a href="#" class="mc-view-button" data-media-id="${media.id}">View</a>
                </div>
            </div>
        `;
        
        $resultsList.append(mediaItem);
    }
    
    /**
     * View media details
     */
    function viewMediaDetails(mediaId) {
        // Open media in new tab
        const mediaUrl = wp.media.model.Attachment.get(mediaId).get('url');
        if (mediaUrl) {
            window.open(mediaUrl, '_blank');
        } else {
            // Fallback to media library
            window.open(`/wp-admin/upload.php?item=${mediaId}`, '_blank');
        }
    }
    
    /**
     * Delete selected media
     */
    function deleteSelectedMedia() {
        const selectedIds = $('.mc-media-checkbox:checked').map(function() {
            return parseInt($(this).val());
        }).get();
        
        if (selectedIds.length === 0) {
            showNotice('warning', 'Please select media files to delete.');
            return;
        }
        
        // Show loading state
        $('#mc-delete-selected').prop('disabled', true).html(`<span class="mc-loading"></span> ${mc_ajax.strings.deleting}`);
        
        $.ajax({
            url: mc_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'mc_delete_media',
                nonce: mc_ajax.nonce,
                media_ids: selectedIds
            },
            success: function(response) {
                if (response.success) {
                    // Remove deleted items from display
                    selectedIds.forEach(id => {
                        $(`.mc-media-item[data-media-id="${id}"]`).fadeOut(300, function() {
                            $(this).remove();
                        });
                    });
                    
                    // Update statistics
                    const remainingCount = $('.mc-media-item').length;
                    $('#mc-unused-count').text(remainingCount);
                    
                    // Show success message
                    showNotice('success', `Successfully deleted ${response.data.deleted_count} files (${formatFileSize(response.data.deleted_size)} freed)`);
                    
                    // Reset delete button
                    updateDeleteButton();
                } else {
                    showNotice('error', 'Failed to delete some files.');
                }
            },
            error: function() {
                showNotice('error', mc_ajax.strings.error);
            },
            complete: function() {
                $('#mc-delete-selected').prop('disabled', false).text('Delete Selected');
            }
        });
    }
    
    /**
     * Update delete button state
     */
    function updateDeleteButton() {
        const selectedCount = $('.mc-media-checkbox:checked').length;
        const $deleteButton = $('#mc-delete-selected');
        
        if (selectedCount > 0) {
            $deleteButton.prop('disabled', false).text(`Delete Selected (${selectedCount})`);
        } else {
            $deleteButton.prop('disabled', true).text('Delete Selected');
        }
    }
    
    /**
     * Update progress bar
     */
    function updateProgress(percentage) {
        $('.mc-progress-fill').css('width', percentage + '%');
        $('.mc-progress-text').text(`${Math.round(percentage)}% - ${mc_ajax.strings.scanning}`);
    }
    
    /**
     * Reset scan UI
     */
    function resetScanUI() {
        scanInProgress = false;
        $('#mc-start-scan').prop('disabled', false).text('Start Scan');
        $('#mc-scan-progress').hide();
    }
    
    /**
     * Show notice
     */
    function showNotice(type, message) {
        const noticeClass = `mc-notice-${type}`;
        const notice = `<div class="mc-notice ${noticeClass}">${message}</div>`;
        
        // Remove existing notices
        $('.mc-notice').remove();
        
        // Add new notice
        $('.mc-dashboard').prepend(notice);
        
        // Auto-hide after 5 seconds
        setTimeout(() => {
            $('.mc-notice').fadeOut(300, function() {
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
        const sizes = ['B', 'KB', 'MB', 'GB', 'TB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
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
    
    // Initialize
    updateDeleteButton();
});
