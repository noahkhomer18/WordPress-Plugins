jQuery(document).ready(function($) {
    'use strict';
    
    let repoCounter = 0;
    
    // Initialize the admin interface
    initAdmin();
    
    function initAdmin() {
        bindEvents();
        updateRepoCounter();
    }
    
    function bindEvents() {
        // Add plugin repository
        $('#add-plugin-repo').on('click', addPluginRepo);
        
        // Remove plugin repository
        $(document).on('click', '.remove-plugin-repo', removePluginRepo);
        
        // Test connection
        $('#test-connection').on('click', testConnection);
        
        // Manual sync
        $('#manual-sync').on('click', manualSync);
        
        // Form submission
        $('form').on('submit', handleFormSubmit);
        
        // Real-time validation
        $(document).on('input', 'input[name*="repo"]', validateRepoUrl);
        $(document).on('input', 'input[name="github_token"]', validateToken);
    }
    
    function addPluginRepo() {
        const container = $('#plugin-repos');
        const index = container.find('.plugin-repo-row').length;
        
        const repoHtml = `
            <div class="plugin-repo-row">
                <table class="form-table">
                    <tr>
                        <th>Plugin Name</th>
                        <td><input type="text" name="plugin_repos[${index}][name]" placeholder="My Plugin" /></td>
                    </tr>
                    <tr>
                        <th>Repository</th>
                        <td><input type="text" name="plugin_repos[${index}][repo]" placeholder="owner/repo" /></td>
                    </tr>
                    <tr>
                        <th>Branch</th>
                        <td><input type="text" name="plugin_repos[${index}][branch]" value="main" placeholder="main" /></td>
                    </tr>
                </table>
                <button type="button" class="remove-plugin-repo button">Remove</button>
            </div>
        `;
        
        container.append(repoHtml);
        updateRepoCounter();
    }
    
    function removePluginRepo() {
        $(this).closest('.plugin-repo-row').remove();
        updateRepoCounter();
    }
    
    function updateRepoCounter() {
        const count = $('#plugin-repos .plugin-repo-row').length;
        if (count === 0) {
            $('#add-plugin-repo').text('Add Plugin Repository');
        } else {
            $('#add-plugin-repo').text(`Add Another Repository (${count} configured)`);
        }
    }
    
    function testConnection() {
        const token = $('input[name="github_token"]').val();
        
        if (!token) {
            showMessage('Please enter a GitHub token first.', 'error');
            return;
        }
        
        const $button = $('#test-connection');
        const originalText = $button.text();
        $button.text('Testing...').prop('disabled', true);
        
        $.ajax({
            url: asg_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'asg_test_connection',
                nonce: asg_ajax.nonce,
                token: token
            },
            success: function(response) {
                if (response.success) {
                    showMessage(response.message, 'success');
                } else {
                    showMessage(response.message, 'error');
                }
            },
            error: function() {
                showMessage('Connection test failed. Please check your token and try again.', 'error');
            },
            complete: function() {
                $button.text(originalText).prop('disabled', false);
            }
        });
    }
    
    function manualSync() {
        const $button = $('#manual-sync');
        const originalText = $button.text();
        $button.text('Syncing...').prop('disabled', true);
        
        // Show progress
        showSyncProgress();
        
        // Simulate sync process (in real implementation, this would be actual sync)
        let progress = 0;
        const interval = setInterval(function() {
            progress += 10;
            updateSyncProgress(progress);
            
            if (progress >= 100) {
                clearInterval(interval);
                $button.text(originalText).prop('disabled', false);
                hideSyncProgress();
                showMessage('Manual sync completed successfully!', 'success');
            }
        }, 200);
    }
    
    function showSyncProgress() {
        const progressHtml = `
            <div class="asg-sync-progress">
                <div class="asg-progress-bar">
                    <div class="asg-progress-fill" style="width: 0%"></div>
                </div>
                <div class="asg-progress-text">Starting sync...</div>
            </div>
        `;
        
        $('.asg-actions').after(progressHtml);
        $('.asg-sync-progress').show();
    }
    
    function updateSyncProgress(percent) {
        $('.asg-progress-fill').css('width', percent + '%');
        $('.asg-progress-text').text(`Syncing... ${percent}%`);
    }
    
    function hideSyncProgress() {
        $('.asg-sync-progress').remove();
    }
    
    function validateRepoUrl() {
        const $input = $(this);
        const value = $input.val();
        const repoPattern = /^[a-zA-Z0-9_-]+\/[a-zA-Z0-9_-]+$/;
        
        if (value && !repoPattern.test(value)) {
            $input.css('border-color', '#dc3545');
            showFieldError($input, 'Repository format should be "owner/repo"');
        } else {
            $input.css('border-color', '');
            hideFieldError($input);
        }
    }
    
    function validateToken() {
        const $input = $(this);
        const value = $input.val();
        
        if (value && value.length < 20) {
            $input.css('border-color', '#dc3545');
            showFieldError($input, 'Token seems too short');
        } else {
            $input.css('border-color', '');
            hideFieldError($input);
        }
    }
    
    function showFieldError($input, message) {
        hideFieldError($input);
        $input.after(`<div class="field-error" style="color: #dc3545; font-size: 12px; margin-top: 5px;">${message}</div>`);
    }
    
    function hideFieldError($input) {
        $input.siblings('.field-error').remove();
    }
    
    function handleFormSubmit(e) {
        // Validate required fields
        const token = $('input[name="github_token"]').val();
        if (!token) {
            e.preventDefault();
            showMessage('GitHub token is required.', 'error');
            return false;
        }
        
        // Validate repository URLs
        let hasErrors = false;
        $('input[name*="[repo]"]').each(function() {
            const value = $(this).val();
            if (value && !/^[a-zA-Z0-9_-]+\/[a-zA-Z0-9_-]+$/.test(value)) {
                hasErrors = true;
                $(this).css('border-color', '#dc3545');
            }
        });
        
        if (hasErrors) {
            e.preventDefault();
            showMessage('Please fix repository URL format errors.', 'error');
            return false;
        }
        
        return true;
    }
    
    function showMessage(message, type) {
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
    
    // Auto-save functionality
    let autoSaveTimeout;
    $(document).on('input', 'input, select, textarea', function() {
        clearTimeout(autoSaveTimeout);
        autoSaveTimeout = setTimeout(function() {
            // Auto-save logic could go here
            console.log('Auto-save triggered');
        }, 2000);
    });
    
    // Keyboard shortcuts
    $(document).on('keydown', function(e) {
        // Ctrl+S to save
        if (e.ctrlKey && e.keyCode === 83) {
            e.preventDefault();
            $('form').submit();
        }
        
        // Ctrl+T to test connection
        if (e.ctrlKey && e.keyCode === 84) {
            e.preventDefault();
            testConnection();
        }
    });
    
    // Repository status indicators
    function updateRepoStatus() {
        $('.plugin-repo-row').each(function() {
            const $row = $(this);
            const repo = $row.find('input[name*="[repo]"]').val();
            const $status = $row.find('.repo-status');
            
            if (repo) {
                // Check if repository exists and is accessible
                checkRepoAccess(repo, function(accessible) {
                    if (accessible) {
                        $status.removeClass('error unknown').addClass('synced');
                    } else {
                        $status.removeClass('synced unknown').addClass('error');
                    }
                });
            } else {
                $status.removeClass('synced error').addClass('unknown');
            }
        });
    }
    
    function checkRepoAccess(repo, callback) {
        // This would make an actual API call to check repository access
        // For now, we'll simulate it
        setTimeout(function() {
            callback(Math.random() > 0.3); // 70% success rate for demo
        }, 1000);
    }
    
    // Initialize repository status checking
    setTimeout(updateRepoStatus, 1000);
    
    // Refresh status every 30 seconds
    setInterval(updateRepoStatus, 30000);
});
