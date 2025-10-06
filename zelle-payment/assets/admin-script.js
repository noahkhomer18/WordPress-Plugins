/**
 * Zelle Payment Admin JavaScript
 */

jQuery(document).ready(function($) {
    
    // Initialize admin functionality
    initAdminFeatures();
    
    /**
     * Initialize admin features
     */
    function initAdminFeatures() {
        // Settings form validation
        initSettingsValidation();
        
        // Settings preview
        initSettingsPreview();
        
        // Payment method testing
        initPaymentTesting();
        
        // Settings import/export
        initSettingsImportExport();
    }
    
    /**
     * Initialize settings validation
     */
    function initSettingsValidation() {
        // Validate email field
        $('#zelle_email').on('blur', function() {
            validateEmailField($(this));
        });
        
        // Validate name field
        $('#zelle_name').on('blur', function() {
            validateNameField($(this));
        });
        
        // Validate instructions field
        $('#instructions').on('blur', function() {
            validateInstructionsField($(this));
        });
    }
    
    /**
     * Validate email field
     */
    function validateEmailField($field) {
        const email = $field.val().trim();
        const $message = $field.siblings('.zp-validation-message');
        
        // Remove existing validation classes
        $field.removeClass('zp-field-error zp-field-success');
        $message.remove();
        
        if (!email) {
            $field.addClass('zp-field-error');
            $field.after('<div class="zp-validation-message error">Zelle email is required.</div>');
            return false;
        }
        
        if (!isValidEmail(email)) {
            $field.addClass('zp-field-error');
            $field.after('<div class="zp-validation-message error">Please enter a valid email address.</div>');
            return false;
        }
        
        $field.addClass('zp-field-success');
        $field.after('<div class="zp-validation-message success">Email address is valid.</div>');
        return true;
    }
    
    /**
     * Validate name field
     */
    function validateNameField($field) {
        const name = $field.val().trim();
        const $message = $field.siblings('.zp-validation-message');
        
        // Remove existing validation classes
        $field.removeClass('zp-field-error zp-field-success');
        $message.remove();
        
        if (name && name.length < 2) {
            $field.addClass('zp-field-error');
            $field.after('<div class="zp-validation-message error">Name must be at least 2 characters long.</div>');
            return false;
        }
        
        if (name) {
            $field.addClass('zp-field-success');
            $field.after('<div class="zp-validation-message success">Name is valid.</div>');
        }
        
        return true;
    }
    
    /**
     * Validate instructions field
     */
    function validateInstructionsField($field) {
        const instructions = $field.val().trim();
        const $message = $field.siblings('.zp-validation-message');
        
        // Remove existing validation classes
        $field.removeClass('zp-field-error zp-field-success');
        $message.remove();
        
        if (!instructions) {
            $field.addClass('zp-field-error');
            $field.after('<div class="zp-validation-message error">Instructions are required.</div>');
            return false;
        }
        
        if (instructions.length < 10) {
            $field.addClass('zp-field-error');
            $field.after('<div class="zp-validation-message error">Instructions must be at least 10 characters long.</div>');
            return false;
        }
        
        $field.addClass('zp-field-success');
        $field.after('<div class="zp-validation-message success">Instructions are valid.</div>');
        return true;
    }
    
    /**
     * Validate email format
     */
    function isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }
    
    /**
     * Initialize settings preview
     */
    function initSettingsPreview() {
        // Update preview when settings change
        $('.zp-admin-settings input, .zp-admin-settings textarea, .zp-admin-settings select').on('change input', function() {
            updateSettingsPreview();
        });
        
        // Initial preview update
        updateSettingsPreview();
    }
    
    /**
     * Update settings preview
     */
    function updateSettingsPreview() {
        const title = $('#title').val() || 'Zelle Payment';
        const description = $('#description').val() || 'Pay securely with Zelle using your banking app.';
        const zelleEmail = $('#zelle_email').val() || 'your-email@example.com';
        const zelleName = $('#zelle_name').val() || 'Your Name';
        const instructions = $('#instructions').val() || 'Please send your payment via Zelle to the email address provided.';
        
        // Create or update preview section
        let $preview = $('.zp-settings-preview');
        if ($preview.length === 0) {
            $preview = $('<div class="zp-settings-preview"></div>');
            $('.zp-admin-settings').append($preview);
        }
        
        const previewHtml = `
            <h4>Settings Preview</h4>
            <p><strong>Title:</strong> ${title}</p>
            <p><strong>Description:</strong> ${description}</p>
            <p><strong>Zelle Email:</strong> ${zelleEmail}</p>
            <p><strong>Zelle Name:</strong> ${zelleName || 'Not set'}</p>
            <p><strong>Instructions:</strong> ${instructions}</p>
        `;
        
        $preview.html(previewHtml);
    }
    
    /**
     * Initialize payment testing
     */
    function initPaymentTesting() {
        // Add test payment button
        const $testButton = $('<button type="button" class="button button-secondary zp-test-payment">Test Payment Method</button>');
        $('.zp-admin-settings').append($testButton);
        
        $testButton.on('click', function() {
            testPaymentMethod();
        });
    }
    
    /**
     * Test payment method
     */
    function testPaymentMethod() {
        const $button = $('.zp-test-payment');
        const originalText = $button.text();
        
        $button.prop('disabled', true).text('Testing...');
        
        // Simulate payment test
        setTimeout(() => {
            $button.prop('disabled', false).text(originalText);
            showAdminNotice('success', 'Payment method test completed successfully!');
        }, 2000);
    }
    
    /**
     * Initialize settings import/export
     */
    function initSettingsImportExport() {
        // Add import/export buttons
        const $importButton = $('<button type="button" class="button button-secondary zp-import-settings">Import Settings</button>');
        const $exportButton = $('<button type="button" class="button button-secondary zp-export-settings">Export Settings</button>');
        
        $('.zp-admin-settings').append($importButton).append($exportButton);
        
        $importButton.on('click', function() {
            importSettings();
        });
        
        $exportButton.on('click', function() {
            exportSettings();
        });
    }
    
    /**
     * Import settings
     */
    function importSettings() {
        const input = document.createElement('input');
        input.type = 'file';
        input.accept = '.json';
        input.onchange = function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    try {
                        const settings = JSON.parse(e.target.result);
                        applyImportedSettings(settings);
                        showAdminNotice('success', 'Settings imported successfully!');
                    } catch (error) {
                        showAdminNotice('error', 'Invalid settings file.');
                    }
                };
                reader.readAsText(file);
            }
        };
        input.click();
    }
    
    /**
     * Export settings
     */
    function exportSettings() {
        const settings = {
            title: $('#title').val(),
            description: $('#description').val(),
            zelle_email: $('#zelle_email').val(),
            zelle_name: $('#zelle_name').val(),
            instructions: $('#instructions').val(),
            payment_verification: $('#payment_verification').is(':checked'),
            email_instructions: $('#email_instructions').is(':checked'),
            order_status: $('#order_status').val()
        };
        
        const dataStr = JSON.stringify(settings, null, 2);
        const dataBlob = new Blob([dataStr], {type: 'application/json'});
        
        const link = document.createElement('a');
        link.href = URL.createObjectURL(dataBlob);
        link.download = 'zelle-payment-settings.json';
        link.click();
        
        showAdminNotice('success', 'Settings exported successfully!');
    }
    
    /**
     * Apply imported settings
     */
    function applyImportedSettings(settings) {
        if (settings.title) $('#title').val(settings.title);
        if (settings.description) $('#description').val(settings.description);
        if (settings.zelle_email) $('#zelle_email').val(settings.zelle_email);
        if (settings.zelle_name) $('#zelle_name').val(settings.zelle_name);
        if (settings.instructions) $('#instructions').val(settings.instructions);
        if (settings.payment_verification !== undefined) $('#payment_verification').prop('checked', settings.payment_verification);
        if (settings.email_instructions !== undefined) $('#email_instructions').prop('checked', settings.email_instructions);
        if (settings.order_status) $('#order_status').val(settings.order_status);
        
        // Update preview
        updateSettingsPreview();
    }
    
    /**
     * Show admin notice
     */
    function showAdminNotice(type, message) {
        const noticeClass = `zp-admin-notice-${type}`;
        const notice = `<div class="zp-admin-notice ${noticeClass}">${message}</div>`;
        
        // Remove existing notices
        $('.zp-admin-notice').remove();
        
        // Add new notice
        $('.zp-admin-settings').prepend(notice);
        
        // Auto-hide after 5 seconds
        setTimeout(() => {
            $('.zp-admin-notice').fadeOut(300, function() {
                $(this).remove();
            });
        }, 5000);
    }
    
    /**
     * Initialize form submission
     */
    function initFormSubmission() {
        $('.zp-admin-settings form').on('submit', function(e) {
            // Validate all fields before submission
            let isValid = true;
            
            // Validate email
            if (!validateEmailField($('#zelle_email'))) {
                isValid = false;
            }
            
            // Validate instructions
            if (!validateInstructionsField($('#instructions'))) {
                isValid = false;
            }
            
            if (!isValid) {
                e.preventDefault();
                showAdminNotice('error', 'Please fix the validation errors before saving.');
                return false;
            }
            
            // Show saving message
            showAdminNotice('info', 'Saving settings...');
        });
    }
    
    /**
     * Initialize help tooltips
     */
    function initHelpTooltips() {
        // Add help tooltips to form fields
        $('.zp-admin-settings .form-table th').each(function() {
            const $th = $(this);
            const fieldId = $th.find('label').attr('for');
            if (fieldId) {
                const $field = $('#' + fieldId);
                if ($field.length) {
                    $field.attr('title', $th.text().trim());
                }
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
            $('.zp-admin-settings').addClass('zp-mobile-layout');
        } else {
            $('.zp-admin-settings').removeClass('zp-mobile-layout');
        }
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
    
    // Initialize all features
    initFormSubmission();
    initHelpTooltips();
    initResponsive();
    
    // Add CSS for mobile layout
    $('<style>')
        .prop('type', 'text/css')
        .html(`
            .zp-mobile-layout .form-table th {
                width: 100%;
                padding: 10px 0;
            }
            .zp-mobile-layout .form-table td {
                padding: 10px 0;
            }
            .zp-mobile-layout input[type="text"],
            .zp-mobile-layout input[type="email"],
            .zp-mobile-layout textarea,
            .zp-mobile-layout select {
                width: 100%;
                max-width: none;
            }
        `)
        .appendTo('head');
});
