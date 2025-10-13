jQuery(document).ready(function($) {
    'use strict';
    
    // Initialize the admin interface
    initAdmin();
    
    function initAdmin() {
        bindEvents();
        loadSnapshots();
    }
    
    function bindEvents() {
        // Create snapshot
        $('#create-snapshot').on('click', showCreateSnapshotModal);
        
        // Compare snapshots
        $('#compare-snapshots').on('click', showCompareModal);
        
        // Export snapshot
        $('#export-snapshot').on('click', showExportModal);
        
        // Start comparison
        $('#start-compare').on('click', startComparison);
        
        // Modal events
        $(document).on('click', '.dct-modal-close', closeModal);
        $(document).on('click', '.dct-modal', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
        
        // Snapshot actions
        $(document).on('click', '.snapshot-actions button', function() {
            const action = $(this).text().toLowerCase();
            const snapshotId = $(this).closest('.dct-snapshot-item').data('snapshot-id');
            
            switch (action) {
                case 'view':
                    viewSnapshot(snapshotId);
                    break;
                case 'compare':
                    compareSnapshot(snapshotId);
                    break;
                case 'export':
                    exportSnapshot(snapshotId);
                    break;
                case 'delete':
                    deleteSnapshot(snapshotId);
                    break;
            }
        });
    }
    
    function loadSnapshots() {
        $.ajax({
            url: dct_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'dct_get_snapshots',
                nonce: dct_ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    renderSnapshots(response.data);
                    populateSnapshotSelects(response.data);
                }
            },
            error: function() {
                showError('Failed to load snapshots');
            }
        });
    }
    
    function renderSnapshots(snapshots) {
        const $container = $('.dct-snapshots-list');
        if ($container.length === 0) return;
        
        let html = '';
        snapshots.forEach(function(snapshot) {
            html += `
                <div class="dct-snapshot-item" data-snapshot-id="${snapshot.id}">
                    <div class="snapshot-header">
                        <h3>${snapshot.name}</h3>
                        <span class="snapshot-date">${formatDate(snapshot.created_at)}</span>
                    </div>
                    <div class="snapshot-details">
                        <p><strong>Size:</strong> ${formatBytes(snapshot.size)}</p>
                        <p><strong>Tables:</strong> ${snapshot.table_count}</p>
                        <p><strong>Records:</strong> ${snapshot.record_count}</p>
                    </div>
                    <div class="snapshot-actions">
                        <button class="button">View</button>
                        <button class="button">Compare</button>
                        <button class="button">Export</button>
                        <button class="button button-link-delete">Delete</button>
                    </div>
                </div>
            `;
        });
        
        $container.html(html);
    }
    
    function populateSnapshotSelects(snapshots) {
        const $baseSelect = $('#base-snapshot');
        const $compareSelect = $('#compare-snapshot');
        
        let options = '<option value="">Select snapshot...</option>';
        snapshots.forEach(function(snapshot) {
            options += `<option value="${snapshot.id}">${snapshot.name} (${formatDate(snapshot.created_at)})</option>`;
        });
        
        $baseSelect.html(options);
        $compareSelect.html(options);
    }
    
    function showCreateSnapshotModal() {
        const modalHtml = `
            <div class="dct-modal">
                <div class="dct-modal-content">
                    <div class="dct-modal-header">
                        <h3 class="dct-modal-title">Create New Snapshot</h3>
                        <button class="dct-modal-close">&times;</button>
                    </div>
                    <form id="create-snapshot-form">
                        <table class="form-table">
                            <tr>
                                <th scope="row">Name</th>
                                <td><input type="text" name="name" class="regular-text" required /></td>
                            </tr>
                            <tr>
                                <th scope="row">Description</th>
                                <td><textarea name="description" rows="3" cols="50"></textarea></td>
                            </tr>
                        </table>
                        <div class="dct-modal-actions">
                            <button type="submit" class="button button-primary">Create Snapshot</button>
                            <button type="button" class="button dct-modal-close">Cancel</button>
                        </div>
                    </form>
                </div>
            </div>
        `;
        
        $('body').append(modalHtml);
        
        $('#create-snapshot-form').on('submit', function(e) {
            e.preventDefault();
            createSnapshot();
        });
    }
    
    function showCompareModal() {
        const modalHtml = `
            <div class="dct-modal">
                <div class="dct-modal-content">
                    <div class="dct-modal-header">
                        <h3 class="dct-modal-title">Compare Snapshots</h3>
                        <button class="dct-modal-close">&times;</button>
                    </div>
                    <div class="compare-selectors">
                        <div class="compare-selector">
                            <label>Base Snapshot</label>
                            <select id="modal-base-snapshot">
                                <option value="">Select base snapshot...</option>
                            </select>
                        </div>
                        <div class="compare-selector">
                            <label>Compare With</label>
                            <select id="modal-compare-snapshot">
                                <option value="">Select snapshot to compare...</option>
                            </select>
                        </div>
                    </div>
                    <div class="dct-modal-actions">
                        <button id="modal-start-compare" class="button button-primary">Compare</button>
                        <button type="button" class="button dct-modal-close">Cancel</button>
                    </div>
                </div>
            </div>
        `;
        
        $('body').append(modalHtml);
        
        // Populate selects
        $.ajax({
            url: dct_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'dct_get_snapshots',
                nonce: dct_ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    populateSnapshotSelects(response.data);
                }
            }
        });
        
        $('#modal-start-compare').on('click', function() {
            const baseId = $('#modal-base-snapshot').val();
            const compareId = $('#modal-compare-snapshot').val();
            
            if (!baseId || !compareId) {
                showError('Please select both snapshots to compare');
                return;
            }
            
            if (baseId === compareId) {
                showError('Please select different snapshots to compare');
                return;
            }
            
            compareSnapshots(baseId, compareId);
            closeModal();
        });
    }
    
    function showExportModal() {
        const modalHtml = `
            <div class="dct-modal">
                <div class="dct-modal-content">
                    <div class="dct-modal-header">
                        <h3 class="dct-modal-title">Export Snapshot</h3>
                        <button class="dct-modal-close">&times;</button>
                    </div>
                    <div class="dct-export-import">
                        <h3>Select Snapshot to Export</h3>
                        <select id="export-snapshot-select">
                            <option value="">Select snapshot...</option>
                        </select>
                        <div class="dct-modal-actions">
                            <button id="export-selected" class="button button-primary">Export</button>
                            <button type="button" class="button dct-modal-close">Cancel</button>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        $('body').append(modalHtml);
        
        // Populate select
        $.ajax({
            url: dct_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'dct_get_snapshots',
                nonce: dct_ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    populateSnapshotSelects(response.data);
                }
            }
        });
        
        $('#export-selected').on('click', function() {
            const snapshotId = $('#export-snapshot-select').val();
            if (snapshotId) {
                exportSnapshot(snapshotId);
                closeModal();
            }
        });
    }
    
    function createSnapshot() {
        const formData = {
            action: 'dct_create_snapshot',
            nonce: dct_ajax.nonce,
            name: $('input[name="name"]').val(),
            description: $('textarea[name="description"]').val()
        };
        
        showLoading();
        
        $.ajax({
            url: dct_ajax.ajax_url,
            type: 'POST',
            data: formData,
            success: function(response) {
                hideLoading();
                if (response.success) {
                    showSuccess('Snapshot created successfully');
                    loadSnapshots();
                    closeModal();
                } else {
                    showError('Failed to create snapshot: ' + response.data);
                }
            },
            error: function() {
                hideLoading();
                showError('Failed to create snapshot');
            }
        });
    }
    
    function compareSnapshots(baseId, compareId) {
        showLoading();
        
        $.ajax({
            url: dct_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'dct_compare_snapshots',
                nonce: dct_ajax.nonce,
                base_id: baseId,
                compare_id: compareId
            },
            success: function(response) {
                hideLoading();
                if (response.success) {
                    displayComparisonResults(response.data);
                } else {
                    showError('Failed to compare snapshots');
                }
            },
            error: function() {
                hideLoading();
                showError('Failed to compare snapshots');
            }
        });
    }
    
    function displayComparisonResults(comparison) {
        const $results = $('#compare-results');
        $results.show();
        
        let html = `
            <div class="compare-summary">
                <h3>Comparison Summary</h3>
                <div class="compare-stats">
                    <div class="compare-stat added">
                        <span class="compare-stat-number">${comparison.added ? Object.keys(comparison.added).length : 0}</span>
                        <span class="compare-stat-label">Added</span>
                    </div>
                    <div class="compare-stat modified">
                        <span class="compare-stat-number">${comparison.modified ? Object.keys(comparison.modified).length : 0}</span>
                        <span class="compare-stat-label">Modified</span>
                    </div>
                    <div class="compare-stat deleted">
                        <span class="compare-stat-number">${comparison.deleted ? Object.keys(comparison.deleted).length : 0}</span>
                        <span class="compare-stat-label">Deleted</span>
                    </div>
                </div>
            </div>
            <div class="changes-list">
        `;
        
        // Add changes sections
        if (comparison.added && Object.keys(comparison.added).length > 0) {
            html += renderChangesSection('added', 'Added Tables', comparison.added);
        }
        
        if (comparison.modified && Object.keys(comparison.modified).length > 0) {
            html += renderChangesSection('modified', 'Modified Tables', comparison.modified);
        }
        
        if (comparison.deleted && Object.keys(comparison.deleted).length > 0) {
            html += renderChangesSection('deleted', 'Deleted Tables', comparison.deleted);
        }
        
        html += '</div>';
        $results.html(html);
    }
    
    function renderChangesSection(type, title, changes) {
        let html = `
            <div class="changes-section ${type}">
                <h4>${title}</h4>
        `;
        
        Object.keys(changes).forEach(function(table) {
            html += `
                <div class="change-item">
                    <div class="change-item-header">
                        <span class="change-item-title">${table}</span>
                        <div class="change-item-actions">
                            <button class="button">View Details</button>
                            <button class="button">Merge</button>
                        </div>
                    </div>
                    <div class="change-details">${JSON.stringify(changes[table], null, 2)}</div>
                </div>
            `;
        });
        
        html += '</div>';
        return html;
    }
    
    function exportSnapshot(snapshotId) {
        showLoading();
        
        $.ajax({
            url: dct_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'dct_export_snapshot',
                nonce: dct_ajax.nonce,
                snapshot_id: snapshotId
            },
            success: function(response) {
                hideLoading();
                if (response.success) {
                    downloadSnapshot(response.data);
                } else {
                    showError('Failed to export snapshot');
                }
            },
            error: function() {
                hideLoading();
                showError('Failed to export snapshot');
            }
        });
    }
    
    function downloadSnapshot(data) {
        const blob = new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `snapshot-${data.name.replace(/\s+/g, '-').toLowerCase()}.json`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
    }
    
    function deleteSnapshot(snapshotId) {
        if (!confirm('Are you sure you want to delete this snapshot?')) {
            return;
        }
        
        showLoading();
        
        $.ajax({
            url: dct_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'dct_delete_snapshot',
                nonce: dct_ajax.nonce,
                snapshot_id: snapshotId
            },
            success: function(response) {
                hideLoading();
                if (response.success) {
                    showSuccess('Snapshot deleted successfully');
                    loadSnapshots();
                } else {
                    showError('Failed to delete snapshot');
                }
            },
            error: function() {
                hideLoading();
                showError('Failed to delete snapshot');
            }
        });
    }
    
    function viewSnapshot(snapshotId) {
        // Implementation for viewing snapshot details
        showSuccess('View snapshot functionality would be implemented here');
    }
    
    function compareSnapshot(snapshotId) {
        // Implementation for comparing with specific snapshot
        showSuccess('Compare snapshot functionality would be implemented here');
    }
    
    function exportSnapshot(snapshotId) {
        // Implementation for exporting specific snapshot
        showSuccess('Export snapshot functionality would be implemented here');
    }
    
    function closeModal() {
        $('.dct-modal').remove();
    }
    
    function showLoading() {
        $('body').addClass('dct-loading');
    }
    
    function hideLoading() {
        $('body').removeClass('dct-loading');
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
    
    function formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString() + ' ' + date.toLocaleTimeString();
    }
    
    function formatBytes(bytes) {
        const units = ['B', 'KB', 'MB', 'GB'];
        let size = bytes;
        let unitIndex = 0;
        
        while (size >= 1024 && unitIndex < units.length - 1) {
            size /= 1024;
            unitIndex++;
        }
        
        return Math.round(size * 100) / 100 + ' ' + units[unitIndex];
    }
    
    // Global functions for external access
    window.dctViewSnapshot = viewSnapshot;
    window.dctCompareSnapshot = compareSnapshot;
    window.dctExportSnapshot = exportSnapshot;
    window.dctDeleteSnapshot = deleteSnapshot;
});
