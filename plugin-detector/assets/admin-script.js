/**
 * Plugin Detector Admin JavaScript
 */

jQuery(document).ready(function($) {
    
    // Initialize admin functionality
    initAdminFeatures();
    
    /**
     * Initialize admin features
     */
    function initAdminFeatures() {
        // Scan functionality
        initScanFunctionality();
        
        // Settings form
        initSettingsForm();
        
        // Results display
        initResultsDisplay();
        
        // Export functionality
        initExportFunctionality();
        
        // Responsive behavior
        initResponsive();
    }
    
    /**
     * Initialize scan functionality
     */
    function initScanFunctionality() {
        // Start scan button
        $('#pd-start-scan').on('click', function() {
            startScan();
        });
        
        // Stop scan button
        $('#pd-stop-scan').on('click', function() {
            stopScan();
        });
    }
    
    /**
     * Start plugin scan
     */
    function startScan() {
        const $startBtn = $('#pd-start-scan');
        const $stopBtn = $('#pd-stop-scan');
        const $progress = $('.pd-scan-progress');
        const $results = $('#pd-scan-results');
        
        // Update UI
        $startBtn.prop('disabled', true).text('Starting...');
        $stopBtn.show();
        $progress.show();
        $results.empty();
        
        // Start scan
        $.ajax({
            url: pd_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'pd_scan_plugins',
                nonce: pd_ajax.nonce
            },
            timeout: 300000, // 5 minutes
            success: function(response) {
                if (response.success) {
                    if (response.data.scanning) {
                        updateScanProgress(response.data);
                    } else {
                        completeScan(response.data);
                    }
                } else {
                    showAdminNotice('error', response.data || pd_ajax.strings.error);
                    resetScanUI();
                }
            },
            error: function(xhr, status, error) {
                if (status === 'timeout') {
                    showAdminNotice('warning', 'Scan timed out. Please try again with a shorter timeout.');
                } else {
                    showAdminNotice('error', pd_ajax.strings.error);
                }
                resetScanUI();
            }
        });
    }
    
    /**
     * Update scan progress
     */
    function updateScanProgress(data) {
        const $progressFill = $('.pd-progress-fill');
        const $progressText = $('.pd-progress-text');
        
        $progressFill.css('width', data.progress + '%');
        $progressText.text(pd_ajax.strings.scanning_plugin + data.current_plugin + ' (' + data.current_number + '/' + data.total_plugins + ')');
        
        // Continue scanning
        setTimeout(() => {
            startScan();
        }, 1000);
    }
    
    /**
     * Complete scan
     */
    function completeScan(data) {
        const $progressFill = $('.pd-progress-fill');
        const $progressText = $('.pd-progress-text');
        
        $progressFill.css('width', '100%');
        $progressText.text(pd_ajax.strings.scan_complete);
        
        // Display results
        displayScanResults(data.results);
        
        // Reset UI
        setTimeout(() => {
            resetScanUI();
        }, 2000);
    }
    
    /**
     * Stop scan
     */
    function stopScan() {
        // This would require server-side implementation to stop the scan
        showAdminNotice('info', 'Scan stopped by user.');
        resetScanUI();
    }
    
    /**
     * Reset scan UI
     */
    function resetScanUI() {
        const $startBtn = $('#pd-start-scan');
        const $stopBtn = $('#pd-stop-scan');
        const $progress = $('.pd-scan-progress');
        
        $startBtn.prop('disabled', false).text('Start Scan');
        $stopBtn.hide();
        $progress.hide();
    }
    
    /**
     * Display scan results
     */
    function displayScanResults(results) {
        const $results = $('#pd-scan-results');
        $results.empty();
        
        if (!results || Object.keys(results).length === 0) {
            $results.html('<p>' + pd_ajax.strings.no_plugins + '</p>');
            return;
        }
        
        // Sort results by usage status
        const sortedResults = Object.entries(results).sort((a, b) => {
            const aUsed = a[1].usage_found;
            const bUsed = b[1].usage_found;
            if (aUsed === bUsed) return 0;
            return aUsed ? 1 : -1;
        });
        
        sortedResults.forEach(([plugin, data]) => {
            const $card = createPluginCard(plugin, data);
            $results.append($card);
        });
        
        // Add summary
        const summary = createSummary(results);
        $results.prepend(summary);
    }
    
    /**
     * Create plugin card
     */
    function createPluginCard(plugin, data) {
        const statusClass = data.usage_found ? 'used' : 'unused';
        const statusText = data.usage_found ? 'Used' : 'Unused';
        const riskLevel = data.usage_found ? 'high' : 'low';
        
        const $card = $(`
            <div class="pd-plugin-card ${statusClass}">
                <div class="pd-plugin-header">
                    <h3 class="pd-plugin-name">${data.name}</h3>
                    <span class="pd-plugin-status ${statusClass}">${statusText}</span>
                </div>
                
                <div class="pd-plugin-details">
                    <div class="pd-detail-item">
                        <span class="pd-detail-label">Version:</span>
                        <span class="pd-detail-value">${data.version}</span>
                    </div>
                    <div class="pd-detail-item">
                        <span class="pd-detail-label">Status:</span>
                        <span class="pd-detail-value">${data.active ? 'Active' : 'Inactive'}</span>
                    </div>
                    <div class="pd-detail-item">
                        <span class="pd-detail-label">Risk Level:</span>
                        <span class="pd-detail-value pd-risk-${riskLevel}">${riskLevel.toUpperCase()}</span>
                    </div>
                </div>
                
                <div class="pd-usage-locations">
                    <h4>Usage Locations:</h4>
                    <ul class="pd-usage-list">
                        ${createUsageList(data)}
                    </ul>
                </div>
                
                <div class="pd-recommendations">
                    <h4>Recommendations:</h4>
                    <ul>
                        ${data.recommendations.map(rec => `<li>${rec}</li>`).join('')}
                    </ul>
                </div>
            </div>
        `);
        
        return $card;
    }
    
    /**
     * Create usage list
     */
    function createUsageList(data) {
        const usageItems = [];
        
        if (data.database_tables.length > 0) {
            usageItems.push(`Database tables: ${data.database_tables.length}`);
        }
        
        if (data.files.length > 0) {
            usageItems.push(`Files: ${data.files.length}`);
        }
        
        if (data.shortcodes.length > 0) {
            usageItems.push(`Shortcodes: ${data.shortcodes.length}`);
        }
        
        if (data.widgets.length > 0) {
            usageItems.push(`Widgets: ${data.widgets.length}`);
        }
        
        if (data.menus.length > 0) {
            usageItems.push(`Menus: ${data.menus.length}`);
        }
        
        if (data.custom_fields.length > 0) {
            usageItems.push(`Custom fields: ${data.custom_fields.length}`);
        }
        
        if (data.theme_files.length > 0) {
            usageItems.push(`Theme files: ${data.theme_files.length}`);
        }
        
        if (data.uploads.length > 0) {
            usageItems.push(`Uploads: ${data.uploads.length}`);
        }
        
        if (data.comments.length > 0) {
            usageItems.push(`Comments: ${data.comments.length}`);
        }
        
        if (data.users.length > 0) {
            usageItems.push(`Users: ${data.users.length}`);
        }
        
        if (data.options.length > 0) {
            usageItems.push(`Options: ${data.options.length}`);
        }
        
        if (data.transients.length > 0) {
            usageItems.push(`Transients: ${data.transients.length}`);
        }
        
        if (data.cron_jobs.length > 0) {
            usageItems.push(`Cron jobs: ${data.cron_jobs.length}`);
        }
        
        if (data.htaccess.length > 0) {
            usageItems.push(`.htaccess: ${data.htaccess.length}`);
        }
        
        if (data.wp_config.length > 0) {
            usageItems.push(`wp-config.php: ${data.wp_config.length}`);
        }
        
        if (usageItems.length === 0) {
            usageItems.push('No usage found');
        }
        
        return usageItems.map(item => `<li>${item}</li>`).join('');
    }
    
    /**
     * Create summary
     */
    function createSummary(results) {
        const total = Object.keys(results).length;
        const used = Object.values(results).filter(r => r.usage_found).length;
        const unused = total - used;
        
        return $(`
            <div class="pd-summary-card">
                <h3>Scan Summary</h3>
                <div class="pd-summary-stats">
                    <div class="pd-summary-stat">
                        <span class="pd-summary-label">Total Plugins:</span>
                        <span class="pd-summary-value">${total}</span>
                    </div>
                    <div class="pd-summary-stat">
                        <span class="pd-summary-label">Used:</span>
                        <span class="pd-summary-value pd-risk-high">${used}</span>
                    </div>
                    <div class="pd-summary-stat">
                        <span class="pd-summary-label">Unused:</span>
                        <span class="pd-summary-value pd-risk-low">${unused}</span>
                    </div>
                </div>
            </div>
        `);
    }
    
    /**
     * Initialize settings form
     */
    function initSettingsForm() {
        // Handle form submission
        $('#pd-settings-form').on('submit', function(e) {
            e.preventDefault();
            saveSettings();
        });
        
        // Handle reset button
        $('#pd-reset-settings').on('click', function() {
            resetSettings();
        });
    }
    
    /**
     * Save settings
     */
    function saveSettings() {
        const formData = $('#pd-settings-form').serialize();
        
        $.ajax({
            url: pd_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'pd_save_settings',
                nonce: pd_ajax.nonce,
                ...Object.fromEntries(new URLSearchParams(formData))
            },
            success: function(response) {
                if (response.success) {
                    showAdminNotice('success', 'Settings saved successfully!');
                } else {
                    showAdminNotice('error', response.data || 'Failed to save settings.');
                }
            },
            error: function() {
                showAdminNotice('error', 'Failed to save settings.');
            }
        });
    }
    
    /**
     * Reset settings
     */
    function resetSettings() {
        if (confirm('Are you sure you want to reset all settings to defaults?')) {
            // Reset form to defaults
            $('#pd-settings-form')[0].reset();
            showAdminNotice('info', 'Settings reset to defaults.');
        }
    }
    
    /**
     * Initialize results display
     */
    function initResultsDisplay() {
        // Load existing results if available
        loadExistingResults();
    }
    
    /**
     * Load existing results
     */
    function loadExistingResults() {
        $.ajax({
            url: pd_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'pd_get_scan_results',
                nonce: pd_ajax.nonce
            },
            success: function(response) {
                if (response.success && response.data) {
                    displayScanResults(response.data);
                }
            }
        });
    }
    
    /**
     * Initialize export functionality
     */
    function initExportFunctionality() {
        // Export results button
        $('#pd-export-results').on('click', function() {
            exportResults();
        });
    }
    
    /**
     * Export results
     */
    function exportResults() {
        window.location.href = pd_ajax.ajax_url + '?action=pd_export_results&nonce=' + pd_ajax.nonce;
    }
    
    /**
     * Initialize responsive behavior
     */
    function initResponsive() {
        // Handle window resize
        $(window).on('resize', debounce(function() {
            adjustLayoutForScreenSize();
        }, 250));
        
        // Initial responsive setup
        adjustLayoutForScreenSize();
    }
    
    /**
     * Adjust layout for screen size
     */
    function adjustLayoutForScreenSize() {
        const isMobile = $(window).width() < 768;
        
        if (isMobile) {
            $('.pd-admin-container').addClass('pd-mobile-layout');
        } else {
            $('.pd-admin-container').removeClass('pd-mobile-layout');
        }
    }
    
    /**
     * Show admin notice
     */
    function showAdminNotice(type, message) {
        const noticeClass = `pd-admin-notice-${type}`;
        const notice = `<div class="pd-admin-notice ${noticeClass}">${message}</div>`;
        
        // Remove existing notices
        $('.pd-admin-notice').remove();
        
        // Add new notice
        $('.pd-admin-container').prepend(notice);
        
        // Auto-hide after 5 seconds
        setTimeout(() => {
            $('.pd-admin-notice').fadeOut(300, function() {
                $(this).remove();
            });
        }, 5000);
    }
    
    /**
     * Debounce function
     */
    function debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }
    
    // Add CSS for additional styles
    $('<style>')
        .prop('type', 'text/css')
        .html(`
            .pd-summary-card {
                background: #f8f9fa;
                border: 1px solid #dee2e6;
                border-radius: 8px;
                padding: 20px;
                margin-bottom: 20px;
            }
            
            .pd-summary-card h3 {
                margin: 0 0 15px 0;
                color: #23282d;
                font-size: 18px;
            }
            
            .pd-summary-stats {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
                gap: 15px;
            }
            
            .pd-summary-stat {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 10px;
                background: #fff;
                border: 1px solid #dee2e6;
                border-radius: 4px;
            }
            
            .pd-summary-label {
                color: #666;
                font-size: 14px;
            }
            
            .pd-summary-value {
                color: #23282d;
                font-weight: 600;
                font-size: 16px;
            }
            
            .pd-mobile-layout .pd-admin-container {
                flex-direction: column;
            }
            
            .pd-mobile-layout .pd-admin-sidebar {
                width: 100%;
            }
            
            .pd-mobile-layout .pd-scan-controls {
                flex-direction: column;
                align-items: stretch;
            }
            
            .pd-mobile-layout .pd-scan-controls .button {
                margin: 5px 0;
                width: 100%;
            }
            
            .pd-mobile-layout .pd-plugin-details {
                grid-template-columns: 1fr;
            }
            
            .pd-mobile-layout .pd-settings-actions {
                flex-direction: column;
                align-items: stretch;
            }
            
            .pd-mobile-layout .pd-settings-actions .button {
                margin: 5px 0;
                width: 100%;
            }
        `)
        .appendTo('head');
});
