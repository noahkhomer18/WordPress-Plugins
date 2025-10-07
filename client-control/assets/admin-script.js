/**
 * Client Control Admin JavaScript
 */

jQuery(document).ready(function($) {
    
    // Initialize admin functionality
    initAdminFeatures();
    
    /**
     * Initialize admin features
     */
    function initAdminFeatures() {
        // Client management
        initClientManagement();
        
        // Settings form
        initSettingsForm();
        
        // Statistics
        initStatistics();
        
        // Modals
        initModals();
        
        // Responsive behavior
        initResponsive();
    }
    
    /**
     * Initialize client management
     */
    function initClientManagement() {
        // Client form submission
        $('#cc-client-form').on('submit', function(e) {
            e.preventDefault();
            addClient();
        });
        
        // Load existing clients
        loadClients();
    }
    
    /**
     * Add new client
     */
    function addClient() {
        const formData = $('#cc-client-form').serialize();
        
        $.ajax({
            url: cc_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'cc_save_client',
                nonce: cc_ajax.nonce,
                ...Object.fromEntries(new URLSearchParams(formData))
            },
            success: function(response) {
                if (response.success) {
                    showAdminNotice('success', response.data);
                    $('#cc-client-form')[0].reset();
                    loadClients();
                } else {
                    showAdminNotice('error', response.data || 'Failed to add client.');
                }
            },
            error: function() {
                showAdminNotice('error', 'Failed to add client.');
            }
        });
    }
    
    /**
     * Load clients
     */
    function loadClients() {
        $.ajax({
            url: cc_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'cc_get_client_data',
                nonce: cc_ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    displayClients(response.data);
                    updateStatistics(response.data);
                }
            },
            error: function() {
                showAdminNotice('error', 'Failed to load clients.');
            }
        });
    }
    
    /**
     * Display clients
     */
    function displayClients(clients) {
        const $container = $('#cc-clients-container');
        $container.empty();
        
        if (!clients || clients.length === 0) {
            $container.html('<p>No clients found. Add your first client above.</p>');
            return;
        }
        
        clients.forEach((client, index) => {
            const $card = createClientCard(client, index);
            $container.append($card);
        });
    }
    
    /**
     * Create client card
     */
    function createClientCard(client, index) {
        const status = getClientStatus(client);
        const statusClass = status.class;
        const statusText = status.text;
        
        const $card = $(`
            <div class="cc-client-card ${statusClass}">
                <div class="cc-client-header">
                    <h4 class="cc-client-name">${client.name}</h4>
                    <span class="cc-client-status ${statusClass}">${statusText}</span>
                </div>
                
                <div class="cc-client-details">
                    <div class="cc-detail-item">
                        <span class="cc-detail-label">Project:</span>
                        <span class="cc-detail-value">${client.project_name}</span>
                    </div>
                    <div class="cc-detail-item">
                        <span class="cc-detail-label">Budget:</span>
                        <span class="cc-detail-value">$${parseFloat(client.budget).toFixed(2)}</span>
                    </div>
                    <div class="cc-detail-item">
                        <span class="cc-detail-label">Deadline:</span>
                        <span class="cc-detail-value">${client.deadline}</span>
                    </div>
                    <div class="cc-detail-item">
                        <span class="cc-detail-label">Payment Terms:</span>
                        <span class="cc-detail-value">${client.payment_terms}</span>
                    </div>
                </div>
                
                <div class="cc-client-actions">
                    <button type="button" class="button button-secondary cc-send-reminder" data-client-id="${index}">
                        Send Reminder
                    </button>
                    <button type="button" class="button button-secondary cc-track-scope" data-client-id="${index}">
                        Track Scope Change
                    </button>
                    <button type="button" class="button button-secondary cc-generate-invoice" data-client-id="${index}">
                        Generate Invoice
                    </button>
                    <button type="button" class="button button-secondary cc-view-details" data-client-id="${index}">
                        View Details
                    </button>
                </div>
            </div>
        `);
        
        return $card;
    }
    
    /**
     * Get client status
     */
    function getClientStatus(client) {
        const today = new Date();
        const deadline = new Date(client.deadline);
        const daysUntilDeadline = Math.ceil((deadline - today) / (1000 * 60 * 60 * 24));
        
        if (daysUntilDeadline < 0) {
            return { class: 'overdue', text: 'Overdue' };
        } else if (daysUntilDeadline <= 7) {
            return { class: 'warning', text: 'Due Soon' };
        } else {
            return { class: 'ontrack', text: 'On Track' };
        }
    }
    
    /**
     * Initialize settings form
     */
    function initSettingsForm() {
        // Handle form submission
        $('#cc-settings-form').on('submit', function(e) {
            e.preventDefault();
            saveSettings();
        });
    }
    
    /**
     * Save settings
     */
    function saveSettings() {
        const formData = $('#cc-settings-form').serialize();
        
        $.ajax({
            url: cc_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'cc_save_settings',
                nonce: cc_ajax.nonce,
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
     * Initialize statistics
     */
    function initStatistics() {
        // Statistics will be updated when clients are loaded
    }
    
    /**
     * Update statistics
     */
    function updateStatistics(clients) {
        const activeProjects = clients.filter(c => c.status === 'active').length;
        const overduePayments = clients.filter(c => {
            const today = new Date();
            const deadline = new Date(c.deadline);
            return deadline < today;
        }).length;
        const scopeChanges = clients.reduce((total, c) => total + (c.scope_changes ? c.scope_changes.length : 0), 0);
        const totalRevenue = clients.reduce((total, c) => total + parseFloat(c.budget || 0), 0);
        
        $('#cc-active-projects').text(activeProjects);
        $('#cc-overdue-payments').text(overduePayments);
        $('#cc-scope-changes').text(scopeChanges);
        $('#cc-total-revenue').text('$' + totalRevenue.toFixed(2));
    }
    
    /**
     * Initialize modals
     */
    function initModals() {
        // Send reminder modal
        $(document).on('click', '.cc-send-reminder', function() {
            const clientId = $(this).data('client-id');
            showSendReminderModal(clientId);
        });
        
        // Track scope change modal
        $(document).on('click', '.cc-track-scope', function() {
            const clientId = $(this).data('client-id');
            showTrackScopeModal(clientId);
        });
        
        // Generate invoice modal
        $(document).on('click', '.cc-generate-invoice', function() {
            const clientId = $(this).data('client-id');
            showGenerateInvoiceModal(clientId);
        });
        
        // View details modal
        $(document).on('click', '.cc-view-details', function() {
            const clientId = $(this).data('client-id');
            showViewDetailsModal(clientId);
        });
        
        // Close modal
        $(document).on('click', '.cc-modal-close', function() {
            $('.cc-modal').hide();
        });
        
        // Close modal on background click
        $(document).on('click', '.cc-modal', function(e) {
            if (e.target === this) {
                $(this).hide();
            }
        });
    }
    
    /**
     * Show send reminder modal
     */
    function showSendReminderModal(clientId) {
        const modal = $(`
            <div class="cc-modal">
                <div class="cc-modal-content">
                    <div class="cc-modal-header">
                        <h3 class="cc-modal-title">Send Reminder</h3>
                        <button class="cc-modal-close">&times;</button>
                    </div>
                    <div class="cc-modal-body">
                        <form id="cc-reminder-form">
                            <input type="hidden" name="client_id" value="${clientId}">
                            <table class="form-table">
                                <tr>
                                    <th scope="row">
                                        <label for="reminder_type">Reminder Type</label>
                                    </th>
                                    <td>
                                        <select id="reminder_type" name="reminder_type">
                                            <option value="payment">Payment Reminder</option>
                                            <option value="scope">Scope Change Warning</option>
                                            <option value="deadline">Deadline Alert</option>
                                        </select>
                                    </td>
                                </tr>
                            </table>
                        </form>
                    </div>
                    <div class="cc-modal-footer">
                        <button type="button" class="button button-secondary cc-modal-close">Cancel</button>
                        <button type="button" class="button button-primary" id="cc-send-reminder-btn">Send Reminder</button>
                    </div>
                </div>
            </div>
        `);
        
        $('body').append(modal);
        modal.show();
        
        $('#cc-send-reminder-btn').on('click', function() {
            sendReminder(clientId);
        });
    }
    
    /**
     * Show track scope modal
     */
    function showTrackScopeModal(clientId) {
        const modal = $(`
            <div class="cc-modal">
                <div class="cc-modal-content">
                    <div class="cc-modal-header">
                        <h3 class="cc-modal-title">Track Scope Change</h3>
                        <button class="cc-modal-close">&times;</button>
                    </div>
                    <div class="cc-modal-body">
                        <form id="cc-scope-form">
                            <input type="hidden" name="client_id" value="${clientId}">
                            <table class="form-table">
                                <tr>
                                    <th scope="row">
                                        <label for="change_description">Change Description</label>
                                    </th>
                                    <td>
                                        <textarea id="change_description" name="change_description" rows="4" required></textarea>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <label for="additional_cost">Additional Cost</label>
                                    </th>
                                    <td>
                                        <input type="number" id="additional_cost" name="additional_cost" step="0.01" min="0" value="0">
                                    </td>
                                </tr>
                            </table>
                        </form>
                    </div>
                    <div class="cc-modal-footer">
                        <button type="button" class="button button-secondary cc-modal-close">Cancel</button>
                        <button type="button" class="button button-primary" id="cc-track-scope-btn">Track Change</button>
                    </div>
                </div>
            </div>
        `);
        
        $('body').append(modal);
        modal.show();
        
        $('#cc-track-scope-btn').on('click', function() {
            trackScopeChange(clientId);
        });
    }
    
    /**
     * Show generate invoice modal
     */
    function showGenerateInvoiceModal(clientId) {
        const modal = $(`
            <div class="cc-modal">
                <div class="cc-modal-content">
                    <div class="cc-modal-header">
                        <h3 class="cc-modal-title">Generate Invoice</h3>
                        <button class="cc-modal-close">&times;</button>
                    </div>
                    <div class="cc-modal-body">
                        <form id="cc-invoice-form">
                            <input type="hidden" name="client_id" value="${clientId}">
                            <table class="form-table">
                                <tr>
                                    <th scope="row">
                                        <label for="invoice_amount">Invoice Amount</label>
                                    </th>
                                    <td>
                                        <input type="number" id="invoice_amount" name="invoice_amount" step="0.01" min="0" required>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <label for="invoice_description">Description</label>
                                    </th>
                                    <td>
                                        <textarea id="invoice_description" name="invoice_description" rows="4" required></textarea>
                                    </td>
                                </tr>
                            </table>
                        </form>
                    </div>
                    <div class="cc-modal-footer">
                        <button type="button" class="button button-secondary cc-modal-close">Cancel</button>
                        <button type="button" class="button button-primary" id="cc-generate-invoice-btn">Generate Invoice</button>
                    </div>
                </div>
            </div>
        `);
        
        $('body').append(modal);
        modal.show();
        
        $('#cc-generate-invoice-btn').on('click', function() {
            generateInvoice(clientId);
        });
    }
    
    /**
     * Show view details modal
     */
    function showViewDetailsModal(clientId) {
        // This would show detailed client information
        showAdminNotice('info', 'View details functionality would be implemented here.');
    }
    
    /**
     * Send reminder
     */
    function sendReminder(clientId) {
        const reminderType = $('#reminder_type').val();
        
        $.ajax({
            url: cc_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'cc_send_reminder',
                nonce: cc_ajax.nonce,
                client_id: clientId,
                reminder_type: reminderType
            },
            success: function(response) {
                if (response.success) {
                    showAdminNotice('success', response.data);
                    $('.cc-modal').hide();
                } else {
                    showAdminNotice('error', response.data || 'Failed to send reminder.');
                }
            },
            error: function() {
                showAdminNotice('error', 'Failed to send reminder.');
            }
        });
    }
    
    /**
     * Track scope change
     */
    function trackScopeChange(clientId) {
        const changeDescription = $('#change_description').val();
        const additionalCost = $('#additional_cost').val();
        
        $.ajax({
            url: cc_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'cc_track_scope_change',
                nonce: cc_ajax.nonce,
                client_id: clientId,
                change_description: changeDescription,
                additional_cost: additionalCost
            },
            success: function(response) {
                if (response.success) {
                    showAdminNotice('success', response.data);
                    $('.cc-modal').hide();
                    loadClients();
                } else {
                    showAdminNotice('error', response.data || 'Failed to track scope change.');
                }
            },
            error: function() {
                showAdminNotice('error', 'Failed to track scope change.');
            }
        });
    }
    
    /**
     * Generate invoice
     */
    function generateInvoice(clientId) {
        const invoiceAmount = $('#invoice_amount').val();
        const invoiceDescription = $('#invoice_description').val();
        
        $.ajax({
            url: cc_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'cc_generate_invoice',
                nonce: cc_ajax.nonce,
                client_id: clientId,
                invoice_amount: invoiceAmount,
                invoice_description: invoiceDescription
            },
            success: function(response) {
                if (response.success) {
                    showAdminNotice('success', response.data);
                    $('.cc-modal').hide();
                } else {
                    showAdminNotice('error', response.data || 'Failed to generate invoice.');
                }
            },
            error: function() {
                showAdminNotice('error', 'Failed to generate invoice.');
            }
        });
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
            $('.cc-admin-container').addClass('cc-mobile-layout');
        } else {
            $('.cc-admin-container').removeClass('cc-mobile-layout');
        }
    }
    
    /**
     * Show admin notice
     */
    function showAdminNotice(type, message) {
        const noticeClass = `cc-admin-notice-${type}`;
        const notice = `<div class="cc-admin-notice ${noticeClass}">${message}</div>`;
        
        // Remove existing notices
        $('.cc-admin-notice').remove();
        
        // Add new notice
        $('.cc-admin-container').prepend(notice);
        
        // Auto-hide after 5 seconds
        setTimeout(() => {
            $('.cc-admin-notice').fadeOut(300, function() {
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
            .cc-mobile-layout .cc-admin-container {
                flex-direction: column;
            }
            
            .cc-mobile-layout .cc-admin-sidebar {
                width: 100%;
            }
            
            .cc-mobile-layout .cc-client-details {
                grid-template-columns: 1fr;
            }
            
            .cc-mobile-layout .cc-client-actions {
                flex-direction: column;
                align-items: stretch;
            }
            
            .cc-mobile-layout .cc-client-actions .button {
                margin: 5px 0;
                width: 100%;
            }
        `)
        .appendTo('head');
});
