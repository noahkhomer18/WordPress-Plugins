/**
 * Client Control Frontend JavaScript
 */

jQuery(document).ready(function($) {
    
    // Initialize frontend functionality
    initFrontendFeatures();
    
    /**
     * Initialize frontend features
     */
    function initFrontendFeatures() {
        // Check if client control is enabled
        if (typeof cc_settings === 'undefined' || !cc_settings.enabled) {
            return;
        }
        
        // Initialize client reminders
        initClientReminders();
        
        // Initialize scope change tracking
        initScopeChangeTracking();
        
        // Initialize payment reminders
        initPaymentReminders();
        
        // Initialize deadline alerts
        initDeadlineAlerts();
        
        // Initialize client portal
        initClientPortal();
    }
    
    /**
     * Initialize client reminders
     */
    function initClientReminders() {
        // Check for overdue payments
        checkOverduePayments();
        
        // Check for scope changes
        checkScopeChanges();
        
        // Check for approaching deadlines
        checkApproachingDeadlines();
    }
    
    /**
     * Check for overdue payments
     */
    function checkOverduePayments() {
        // This would check for overdue payments
        // For demo purposes, we'll show a sample reminder
        if (Math.random() > 0.7) { // 30% chance of showing reminder
            showPaymentReminder();
        }
    }
    
    /**
     * Show payment reminder
     */
    function showPaymentReminder() {
        const reminder = $(`
            <div class="cc-payment-reminder">
                <h4>Payment Reminder</h4>
                <p>Your payment of $1,500.00 is overdue. Please process payment to avoid any delays in your project.</p>
                <button type="button" class="cc-reminder-close">&times;</button>
            </div>
        `);
        
        $('body').append(reminder);
        
        // Auto-hide after 10 seconds
        setTimeout(() => {
            reminder.fadeOut(300, function() {
                $(this).remove();
            });
        }, 10000);
        
        // Close button
        reminder.find('.cc-reminder-close').on('click', function() {
            reminder.fadeOut(300, function() {
                $(this).remove();
            });
        });
    }
    
    /**
     * Check for scope changes
     */
    function checkScopeChanges() {
        // This would check for scope changes
        // For demo purposes, we'll show a sample warning
        if (Math.random() > 0.8) { // 20% chance of showing warning
            showScopeWarning();
        }
    }
    
    /**
     * Show scope warning
     */
    function showScopeWarning() {
        const warning = $(`
            <div class="cc-scope-warning">
                <h4>Scope Change Detected</h4>
                <p>We noticed you requested changes to the project scope. Please review the updated timeline and budget.</p>
                <button type="button" class="cc-warning-close">&times;</button>
            </div>
        `);
        
        $('body').append(warning);
        
        // Auto-hide after 15 seconds
        setTimeout(() => {
            warning.fadeOut(300, function() {
                $(this).remove();
            });
        }, 15000);
        
        // Close button
        warning.find('.cc-warning-close').on('click', function() {
            warning.fadeOut(300, function() {
                $(this).remove();
            });
        });
    }
    
    /**
     * Check for approaching deadlines
     */
    function checkApproachingDeadlines() {
        // This would check for approaching deadlines
        // For demo purposes, we'll show a sample alert
        if (Math.random() > 0.9) { // 10% chance of showing alert
            showDeadlineAlert();
        }
    }
    
    /**
     * Show deadline alert
     */
    function showDeadlineAlert() {
        const alert = $(`
            <div class="cc-deadline-alert">
                <h4>Deadline Approaching</h4>
                <p>Your project deadline is approaching. Please provide any feedback or approvals needed to keep the project on track.</p>
                <button type="button" class="cc-alert-close">&times;</button>
            </div>
        `);
        
        $('body').append(alert);
        
        // Auto-hide after 20 seconds
        setTimeout(() => {
            alert.fadeOut(300, function() {
                $(this).remove();
            });
        }, 20000);
        
        // Close button
        alert.find('.cc-alert-close').on('click', function() {
            alert.fadeOut(300, function() {
                $(this).remove();
            });
        });
    }
    
    /**
     * Initialize scope change tracking
     */
    function initScopeChangeTracking() {
        if (!cc_settings.scope_tracking) {
            return;
        }
        
        // Track form submissions that might indicate scope changes
        $('form').on('submit', function() {
            trackPotentialScopeChange($(this));
        });
        
        // Track content changes
        $('textarea, input[type="text"]').on('blur', function() {
            trackContentChange($(this));
        });
    }
    
    /**
     * Track potential scope change
     */
    function trackPotentialScopeChange($form) {
        const formData = $form.serialize();
        
        // Check if this looks like a scope change
        if (formData.includes('change') || formData.includes('update') || formData.includes('modify')) {
            showScopeChangeNotification();
        }
    }
    
    /**
     * Track content change
     */
    function trackContentChange($element) {
        const content = $element.val();
        
        // Check if content suggests scope change
        if (content.includes('new feature') || content.includes('additional') || content.includes('extra')) {
            showScopeChangeNotification();
        }
    }
    
    /**
     * Show scope change notification
     */
    function showScopeChangeNotification() {
        const notification = $(`
            <div class="cc-scope-notification">
                <p>Scope change detected. Please contact your project manager to discuss any additional costs.</p>
            </div>
        `);
        
        $('body').append(notification);
        
        setTimeout(() => {
            notification.fadeOut(300, function() {
                $(this).remove();
            });
        }, 5000);
    }
    
    /**
     * Initialize payment reminders
     */
    function initPaymentReminders() {
        if (!cc_settings.payment_tracking) {
            return;
        }
        
        // Check for payment-related actions
        $('a[href*="payment"], a[href*="invoice"], a[href*="billing"]').on('click', function() {
            trackPaymentAction($(this));
        });
    }
    
    /**
     * Track payment action
     */
    function trackPaymentAction($link) {
        // Log payment-related actions
        console.log('Payment action tracked:', $link.attr('href'));
    }
    
    /**
     * Initialize deadline alerts
     */
    function initDeadlineAlerts() {
        if (!cc_settings.deadline_tracking) {
            return;
        }
        
        // Check for deadline-related content
        $('*').filter(function() {
            return $(this).text().toLowerCase().includes('deadline') || 
                   $(this).text().toLowerCase().includes('due date');
        }).addClass('cc-deadline-content');
    }
    
    /**
     * Initialize client portal
     */
    function initClientPortal() {
        if (!cc_settings.client_portal) {
            return;
        }
        
        // Add client portal to pages
        addClientPortal();
    }
    
    /**
     * Add client portal
     */
    function addClientPortal() {
        const portal = $(`
            <div class="cc-client-portal">
                <h3>Project Status</h3>
                <div class="cc-project-status">
                    <div class="cc-status-card">
                        <h4>Project Progress</h4>
                        <div class="cc-status-value">75%</div>
                    </div>
                    <div class="cc-status-card">
                        <h4>Days Remaining</h4>
                        <div class="cc-status-value">15</div>
                    </div>
                    <div class="cc-status-card">
                        <h4>Budget Used</h4>
                        <div class="cc-status-value">$3,750</div>
                    </div>
                </div>
                
                <div class="cc-payment-tracker">
                    <h4>Payment Status</h4>
                    <ul class="cc-payment-list">
                        <li>
                            <span>Initial Payment</span>
                            <span class="cc-payment-amount">$1,500</span>
                            <span class="cc-payment-status paid">Paid</span>
                        </li>
                        <li>
                            <span>Milestone 1</span>
                            <span class="cc-payment-amount">$1,250</span>
                            <span class="cc-payment-status pending">Pending</span>
                        </li>
                        <li>
                            <span>Final Payment</span>
                            <span class="cc-payment-amount">$1,000</span>
                            <span class="cc-payment-status pending">Pending</span>
                        </li>
                    </ul>
                </div>
                
                <div class="cc-scope-tracker">
                    <h4>Recent Changes</h4>
                    <ul class="cc-scope-list">
                        <li>
                            <div class="cc-scope-date">2024-01-15</div>
                            <div class="cc-scope-description">Added new feature request</div>
                            <div class="cc-scope-cost">+$200</div>
                        </li>
                        <li>
                            <div class="cc-scope-date">2024-01-10</div>
                            <div class="cc-scope-description">Updated design requirements</div>
                            <div class="cc-scope-cost">+$150</div>
                        </li>
                    </ul>
                </div>
                
                <div class="cc-communication-log">
                    <h4>Recent Communications</h4>
                    <ul class="cc-communication-list">
                        <li>
                            <div class="cc-communication-date">2024-01-20</div>
                            <div class="cc-communication-type">Email</div>
                            <div class="cc-communication-message">Project update sent</div>
                        </li>
                        <li>
                            <div class="cc-communication-date">2024-01-18</div>
                            <div class="cc-communication-type">Phone Call</div>
                            <div class="cc-communication-message">Discussion about new features</div>
                        </li>
                    </ul>
                </div>
            </div>
        `);
        
        // Add portal to specific pages or posts
        if ($('body').hasClass('page') || $('body').hasClass('post')) {
            $('.entry-content').append(portal);
        }
    }
    
    /**
     * Initialize communication log
     */
    function initCommunicationLog() {
        if (!cc_settings.communication_log) {
            return;
        }
        
        // Track communication events
        $('a[href^="mailto:"]').on('click', function() {
            trackCommunication('email', $(this).attr('href'));
        });
        
        $('a[href^="tel:"]').on('click', function() {
            trackCommunication('phone', $(this).attr('href'));
        });
    }
    
    /**
     * Track communication
     */
    function trackCommunication(type, contact) {
        console.log('Communication tracked:', type, contact);
    }
    
    /**
     * Initialize budget tracking
     */
    function initBudgetTracking() {
        if (!cc_settings.budget_tracking) {
            return;
        }
        
        // Track budget-related actions
        $('*').filter(function() {
            return $(this).text().toLowerCase().includes('budget') || 
                   $(this).text().toLowerCase().includes('cost') ||
                   $(this).text().toLowerCase().includes('price');
        }).addClass('cc-budget-content');
    }
    
    // Initialize additional features
    initCommunicationLog();
    initBudgetTracking();
    
    // Add CSS for additional styles
    $('<style>')
        .prop('type', 'text/css')
        .html(`
            .cc-scope-notification {
                position: fixed;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
                background: #fff3cd;
                color: #856404;
                padding: 15px;
                border-radius: 8px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                z-index: 9999;
                max-width: 400px;
                text-align: center;
            }
            
            .cc-deadline-content {
                background: #fff3cd;
                padding: 2px 4px;
                border-radius: 3px;
            }
            
            .cc-budget-content {
                background: #d1ecf1;
                padding: 2px 4px;
                border-radius: 3px;
            }
            
            .cc-reminder-close,
            .cc-warning-close,
            .cc-alert-close {
                position: absolute;
                top: 5px;
                right: 10px;
                background: none;
                border: none;
                font-size: 18px;
                cursor: pointer;
                color: inherit;
            }
            
            .cc-reminder-close:hover,
            .cc-warning-close:hover,
            .cc-alert-close:hover {
                opacity: 0.7;
            }
        `)
        .appendTo('head');
});
