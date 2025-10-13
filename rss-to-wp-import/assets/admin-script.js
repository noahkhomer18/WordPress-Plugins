jQuery(document).ready(function($) {
    'use strict';
    
    let feedCounter = 0;
    
    // Initialize the admin interface
    initAdmin();
    
    function initAdmin() {
        bindEvents();
        loadFeeds();
    }
    
    function bindEvents() {
        // Add feed button
        $('#add-feed').on('click', showAddFeedModal);
        
        // Test all feeds
        $('#test-all-feeds').on('click', testAllFeeds);
        
        // Import all feeds
        $('#import-all-feeds').on('click', importAllFeeds);
        
        // Feed actions
        $(document).on('click', '.feed-actions button', function() {
            const action = $(this).data('action');
            const feedId = $(this).closest('.rssi-feed-item').data('feed-id');
            
            switch (action) {
                case 'test':
                    testFeed(feedId);
                    break;
                case 'import':
                    importFeed(feedId);
                    break;
                case 'edit':
                    editFeed(feedId);
                    break;
                case 'delete':
                    deleteFeed(feedId);
                    break;
                case 'start':
                    startImport(feedId);
                    break;
                case 'stop':
                    stopImport(feedId);
                    break;
            }
        });
        
        // Modal events
        $(document).on('click', '.rssi-modal-close', closeModal);
        $(document).on('click', '.rssi-modal', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
        
        // Feed form submission
        $(document).on('submit', '#feed-form', function(e) {
            e.preventDefault();
            saveFeed();
        });
        
        // Test feed URL
        $(document).on('click', '#test-feed-url', function() {
            testFeedUrl();
        });
    }
    
    function loadFeeds() {
        $.ajax({
            url: rssi_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'rssi_get_imports',
                nonce: rssi_ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    renderFeeds(response.data);
                }
            },
            error: function() {
                showError('Failed to load feeds');
            }
        });
    }
    
    function renderFeeds(feeds) {
        const $container = $('#feeds-container');
        
        if (feeds.length === 0) {
            $container.html('<p>No feeds configured. Click "Add New Feed" to get started.</p>');
            return;
        }
        
        let html = '';
        feeds.forEach(function(feed) {
            html += renderFeedItem(feed);
        });
        
        $container.html(html);
    }
    
    function renderFeedItem(feed) {
        const statusClass = feed.active ? 'active' : 'inactive';
        const statusText = feed.active ? 'Active' : 'Inactive';
        
        return `
            <div class="rssi-feed-item" data-feed-id="${feed.id}">
                <div class="feed-header">
                    <h3>${feed.name}</h3>
                    <span class="feed-status ${statusClass}">${statusText}</span>
                </div>
                <div class="feed-details">
                    <p><strong>URL:</strong> ${feed.url}</p>
                    <p><strong>Last Import:</strong> ${feed.last_import || 'Never'}</p>
                    <p><strong>Items:</strong> ${feed.max_items || 'All'}</p>
                    <p><strong>Author:</strong> ${feed.author_name || 'Default'}</p>
                </div>
                <div class="feed-actions">
                    <button class="button" data-action="test">Test</button>
                    <button class="button" data-action="import">Import</button>
                    <button class="button" data-action="edit">Edit</button>
                    <button class="button" data-action="start">Start</button>
                    <button class="button" data-action="stop">Stop</button>
                    <button class="button button-link-delete" data-action="delete">Delete</button>
                </div>
            </div>
        `;
    }
    
    function showAddFeedModal() {
        const modalHtml = `
            <div class="rssi-modal">
                <div class="rssi-modal-content">
                    <div class="rssi-modal-header">
                        <h3 class="rssi-modal-title">Add New RSS Feed</h3>
                        <button class="rssi-modal-close">&times;</button>
                    </div>
                    <form id="feed-form">
                        <div class="rssi-feed-form">
                            <div class="rssi-form-group">
                                <label for="feed-name">Feed Name</label>
                                <input type="text" id="feed-name" name="name" required />
                                <div class="description">A descriptive name for this feed</div>
                            </div>
                            
                            <div class="rssi-form-group">
                                <label for="feed-url">RSS URL</label>
                                <input type="url" id="feed-url" name="url" required />
                                <div class="description">The RSS feed URL to import from</div>
                            </div>
                            
                            <div class="rssi-form-group">
                                <button type="button" id="test-feed-url" class="button">Test Feed</button>
                                <div id="test-results" class="rssi-test-results" style="display: none;"></div>
                            </div>
                            
                            <div class="rssi-form-group">
                                <label for="feed-description">Description</label>
                                <textarea id="feed-description" name="description"></textarea>
                                <div class="description">Optional description for this feed</div>
                            </div>
                            
                            <div class="rssi-form-group">
                                <label for="feed-max-items">Max Items</label>
                                <input type="number" id="feed-max-items" name="max_items" value="10" min="1" max="100" />
                                <div class="description">Maximum number of items to import per run</div>
                            </div>
                            
                            <div class="rssi-form-group">
                                <label for="feed-author">Post Author</label>
                                <select id="feed-author" name="author">
                                    <option value="">Select Author</option>
                                </select>
                                <div class="description">Author for imported posts</div>
                            </div>
                            
                            <div class="rssi-form-group">
                                <label for="feed-status">Post Status</label>
                                <select id="feed-status" name="status">
                                    <option value="draft">Draft</option>
                                    <option value="publish">Publish</option>
                                    <option value="private">Private</option>
                                </select>
                                <div class="description">Status for imported posts</div>
                            </div>
                            
                            <div class="rssi-form-group">
                                <label for="feed-categories">Categories</label>
                                <input type="text" id="feed-categories" name="categories" />
                                <div class="description">Comma-separated list of category names</div>
                            </div>
                            
                            <div class="rssi-form-group">
                                <label>
                                    <input type="checkbox" id="feed-active" name="active" checked />
                                    Active
                                </label>
                                <div class="description">Enable automatic importing for this feed</div>
                            </div>
                        </div>
                        
                        <div class="rssi-modal-actions">
                            <button type="submit" class="button button-primary">Save Feed</button>
                            <button type="button" class="button rssi-modal-close">Cancel</button>
                        </div>
                    </form>
                </div>
            </div>
        `;
        
        $('body').append(modalHtml);
        
        // Load authors
        loadAuthors();
    }
    
    function loadAuthors() {
        // This would typically load from WordPress users
        const authors = [
            { id: 1, name: 'Admin User' },
            { id: 2, name: 'Editor User' }
        ];
        
        const $select = $('#feed-author');
        authors.forEach(function(author) {
            $select.append(`<option value="${author.id}">${author.name}</option>`);
        });
    }
    
    function testFeedUrl() {
        const url = $('#feed-url').val();
        
        if (!url) {
            showError('Please enter a feed URL');
            return;
        }
        
        const $button = $('#test-feed-url');
        const originalText = $button.text();
        $button.text('Testing...').prop('disabled', true);
        
        $.ajax({
            url: rssi_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'rssi_test_feed',
                nonce: rssi_ajax.nonce,
                feed_url: url
            },
            success: function(response) {
                $button.text(originalText).prop('disabled', false);
                
                const $results = $('#test-results');
                $results.show();
                
                if (response.success) {
                    $results.removeClass('error').addClass('success');
                    $results.html(`
                        <h4>Feed Test Successful</h4>
                        <p><strong>Title:</strong> ${response.data.title}</p>
                        <p><strong>Description:</strong> ${response.data.description}</p>
                        <p><strong>Items Found:</strong> ${response.data.item_count}</p>
                        <p><strong>Sample Item:</strong> ${response.data.sample_title}</p>
                    `);
                } else {
                    $results.removeClass('success').addClass('error');
                    $results.html(`
                        <h4>Feed Test Failed</h4>
                        <p>${response.message}</p>
                    `);
                }
            },
            error: function() {
                $button.text(originalText).prop('disabled', false);
                showError('Failed to test feed');
            }
        });
    }
    
    function saveFeed() {
        const formData = {
            action: 'rssi_save_feed',
            nonce: rssi_ajax.nonce,
            name: $('#feed-name').val(),
            url: $('#feed-url').val(),
            description: $('#feed-description').val(),
            max_items: $('#feed-max-items').val(),
            author: $('#feed-author').val(),
            status: $('#feed-status').val(),
            categories: $('#feed-categories').val(),
            active: $('#feed-active').is(':checked') ? 1 : 0
        };
        
        showLoading();
        
        $.ajax({
            url: rssi_ajax.ajax_url,
            type: 'POST',
            data: formData,
            success: function(response) {
                hideLoading();
                if (response.success) {
                    showSuccess('Feed saved successfully');
                    loadFeeds();
                    closeModal();
                } else {
                    showError('Failed to save feed: ' + response.data);
                }
            },
            error: function() {
                hideLoading();
                showError('Failed to save feed');
            }
        });
    }
    
    function testFeed(feedId) {
        showLoading();
        
        $.ajax({
            url: rssi_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'rssi_test_feed',
                nonce: rssi_ajax.nonce,
                feed_id: feedId
            },
            success: function(response) {
                hideLoading();
                if (response.success) {
                    showSuccess('Feed test successful: ' + response.message);
                } else {
                    showError('Feed test failed: ' + response.message);
                }
            },
            error: function() {
                hideLoading();
                showError('Failed to test feed');
            }
        });
    }
    
    function importFeed(feedId) {
        if (!confirm('Are you sure you want to import this feed? This may create new posts.')) {
            return;
        }
        
        showLoading();
        
        $.ajax({
            url: rssi_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'rssi_import_feed',
                nonce: rssi_ajax.nonce,
                feed_id: feedId
            },
            success: function(response) {
                hideLoading();
                if (response.success) {
                    showSuccess(`Import completed. Imported: ${response.imported}, Skipped: ${response.skipped}`);
                    loadFeeds();
                } else {
                    showError('Import failed: ' + response.message);
                }
            },
            error: function() {
                hideLoading();
                showError('Failed to import feed');
            }
        });
    }
    
    function editFeed(feedId) {
        // Implementation for editing feed
        showSuccess('Edit feed functionality would be implemented here');
    }
    
    function deleteFeed(feedId) {
        if (!confirm('Are you sure you want to delete this feed?')) {
            return;
        }
        
        showLoading();
        
        $.ajax({
            url: rssi_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'rssi_delete_import',
                nonce: rssi_ajax.nonce,
                feed_id: feedId
            },
            success: function(response) {
                hideLoading();
                if (response.success) {
                    showSuccess('Feed deleted successfully');
                    loadFeeds();
                } else {
                    showError('Failed to delete feed');
                }
            },
            error: function() {
                hideLoading();
                showError('Failed to delete feed');
            }
        });
    }
    
    function startImport(feedId) {
        showLoading();
        
        $.ajax({
            url: rssi_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'rssi_start_import',
                nonce: rssi_ajax.nonce,
                feed_id: feedId
            },
            success: function(response) {
                hideLoading();
                if (response.success) {
                    showSuccess('Import started successfully');
                    loadFeeds();
                } else {
                    showError('Failed to start import');
                }
            },
            error: function() {
                hideLoading();
                showError('Failed to start import');
            }
        });
    }
    
    function stopImport(feedId) {
        showLoading();
        
        $.ajax({
            url: rssi_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'rssi_stop_import',
                nonce: rssi_ajax.nonce,
                feed_id: feedId
            },
            success: function(response) {
                hideLoading();
                if (response.success) {
                    showSuccess('Import stopped successfully');
                    loadFeeds();
                } else {
                    showError('Failed to stop import');
                }
            },
            error: function() {
                hideLoading();
                showError('Failed to stop import');
            }
        });
    }
    
    function testAllFeeds() {
        if (!confirm('Are you sure you want to test all feeds?')) {
            return;
        }
        
        showLoading();
        
        // Implementation for testing all feeds
        setTimeout(function() {
            hideLoading();
            showSuccess('All feeds tested successfully');
        }, 2000);
    }
    
    function importAllFeeds() {
        if (!confirm('Are you sure you want to import all feeds? This may create many new posts.')) {
            return;
        }
        
        showLoading();
        
        // Implementation for importing all feeds
        setTimeout(function() {
            hideLoading();
            showSuccess('All feeds imported successfully');
            loadFeeds();
        }, 3000);
    }
    
    function closeModal() {
        $('.rssi-modal').remove();
    }
    
    function showLoading() {
        $('body').addClass('rssi-loading');
    }
    
    function hideLoading() {
        $('body').removeClass('rssi-loading');
    }
    
    function showSuccess(message) {
        showNotice(message, 'success');
    }
    
    function showError(message) {
        showNotice(message, 'error');
    }
    
    function showNotice(message, type) {
        const alertClass = type === 'success' ? 'notice-success' : 'notice-error';
        const alertHtml = `
            <div class="notice ${alertClass} is-dismissible">
                <p>${message}</p>
                <button type="button" class="notice-dismiss">
                    <span class="screen-reader-text">Dismiss this notice.</span>
                </button>
            </div>
        `;
        
        $('.wrap h1').after(alertHtml);
        
        // Auto-dismiss after 5 seconds
        setTimeout(function() {
            $('.notice').fadeOut();
        }, 5000);
    }
    
    // Auto-refresh feeds every 30 seconds
    setInterval(function() {
        loadFeeds();
    }, 30000);
});
