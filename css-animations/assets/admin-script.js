/**
 * CSS Animations Admin JavaScript
 */

jQuery(document).ready(function($) {
    
    // Initialize admin functionality
    initAdminFeatures();
    
    /**
     * Initialize admin features
     */
    function initAdminFeatures() {
        // Settings form handling
        initSettingsForm();
        
        // Animation preview
        initAnimationPreview();
        
        // Settings validation
        initSettingsValidation();
        
        // Animation controls
        initAnimationControls();
        
        // Settings import/export
        initSettingsImportExport();
        
        // Responsive behavior
        initResponsive();
    }
    
    /**
     * Initialize settings form
     */
    function initSettingsForm() {
        // Handle form submission
        $('#ca-settings-form').on('submit', function(e) {
            e.preventDefault();
            saveSettings();
        });
        
        // Handle settings changes
        $('.ca-admin-main input, .ca-admin-main textarea, .ca-admin-main select').on('change input', function() {
            updatePreview();
            validateField($(this));
        });
        
        // Handle checkbox changes
        $('.ca-admin-main input[type="checkbox"]').on('change', function() {
            updatePreview();
            updateStatusIndicators();
        });
    }
    
    /**
     * Save settings
     */
    function saveSettings() {
        const $form = $('#ca-settings-form');
        const formData = $form.serialize();
        
        // Show saving indicator
        const $submitBtn = $form.find('button[type="submit"]');
        const originalText = $submitBtn.text();
        $submitBtn.prop('disabled', true).text('Saving...');
        
        // Make AJAX request
        $.ajax({
            url: ca_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'ca_save_settings',
                nonce: ca_ajax.nonce,
                ...Object.fromEntries(new URLSearchParams(formData))
            },
            success: function(response) {
                if (response.success) {
                    showAdminNotice('success', response.data);
                } else {
                    showAdminNotice('error', response.data || ca_ajax.strings.error);
                }
            },
            error: function() {
                showAdminNotice('error', ca_ajax.strings.error);
            },
            complete: function() {
                $submitBtn.prop('disabled', false).text(originalText);
            }
        });
    }
    
    /**
     * Initialize animation preview
     */
    function initAnimationPreview() {
        // Update preview when settings change
        $('.ca-admin-main input, .ca-admin-main textarea, .ca-admin-main select').on('change input', function() {
            updatePreview();
        });
        
        // Initial preview update
        updatePreview();
    }
    
    /**
     * Update animation preview
     */
    function updatePreview() {
        const animationType = $('#animation_type').val();
        const duration = $('#animation_duration').val();
        const delay = $('#animation_delay').val();
        const timing = $('#animation_timing').val();
        
        // Update preview elements
        $('.ca-preview-element').each(function() {
            const $element = $(this);
            $element.css({
                'animation': `${animationType} ${duration} ${timing} ${delay}`,
                'animation-iteration-count': '1',
                'animation-fill-mode': 'both'
            });
        });
        
        // Update status indicators
        updateStatusIndicators();
    }
    
    /**
     * Update status indicators
     */
    function updateStatusIndicators() {
        const enabled = $('#enabled').is(':checked');
        const hoverEffects = $('#hover_effects').is(':checked');
        const scrollAnimations = $('#scroll_animations').is(':checked');
        const buttonAnimations = $('#button_animations').is(':checked');
        const formAnimations = $('#form_animations').is(':checked');
        const imageAnimations = $('#image_animations').is(':checked');
        const textAnimations = $('#text_animations').is(':checked');
        const pageTransitions = $('#page_transitions').is(':checked');
        
        // Update main status
        updateStatusIndicator('.ca-main-status', enabled);
        
        // Update individual status indicators
        updateStatusIndicator('.ca-hover-status', hoverEffects);
        updateStatusIndicator('.ca-scroll-status', scrollAnimations);
        updateStatusIndicator('.ca-button-status', buttonAnimations);
        updateStatusIndicator('.ca-form-status', formAnimations);
        updateStatusIndicator('.ca-image-status', imageAnimations);
        updateStatusIndicator('.ca-text-status', textAnimations);
        updateStatusIndicator('.ca-page-status', pageTransitions);
    }
    
    /**
     * Update status indicator
     */
    function updateStatusIndicator(selector, enabled) {
        const $indicator = $(selector);
        $indicator.removeClass('enabled disabled partial');
        
        if (enabled) {
            $indicator.addClass('enabled');
        } else {
            $indicator.addClass('disabled');
        }
    }
    
    /**
     * Initialize settings validation
     */
    function initSettingsValidation() {
        // Validate duration field
        $('#animation_duration').on('blur', function() {
            validateDurationField($(this));
        });
        
        // Validate delay field
        $('#animation_delay').on('blur', function() {
            validateDelayField($(this));
        });
        
        // Validate custom CSS field
        $('#custom_css').on('blur', function() {
            validateCustomCSSField($(this));
        });
    }
    
    /**
     * Validate duration field
     */
    function validateDurationField($field) {
        const duration = $field.val().trim();
        const $message = $field.siblings('.ca-validation-message');
        
        // Remove existing validation classes
        $field.removeClass('ca-field-error ca-field-success');
        $message.remove();
        
        if (!duration) {
            $field.addClass('ca-field-error');
            $field.after('<div class="ca-validation-message error">Duration is required.</div>');
            return false;
        }
        
        if (!isValidDuration(duration)) {
            $field.addClass('ca-field-error');
            $field.after('<div class="ca-validation-message error">Please enter a valid duration (e.g., 0.5s, 1s, 2s).</div>');
            return false;
        }
        
        $field.addClass('ca-field-success');
        $field.after('<div class="ca-validation-message success">Duration is valid.</div>');
        return true;
    }
    
    /**
     * Validate delay field
     */
    function validateDelayField($field) {
        const delay = $field.val().trim();
        const $message = $field.siblings('.ca-validation-message');
        
        // Remove existing validation classes
        $field.removeClass('ca-field-error ca-field-success');
        $message.remove();
        
        if (!delay) {
            $field.addClass('ca-field-success');
            $field.after('<div class="ca-validation-message success">Delay is valid.</div>');
            return true;
        }
        
        if (!isValidDuration(delay)) {
            $field.addClass('ca-field-error');
            $field.after('<div class="ca-validation-message error">Please enter a valid delay (e.g., 0s, 0.2s, 1s).</div>');
            return false;
        }
        
        $field.addClass('ca-field-success');
        $field.after('<div class="ca-validation-message success">Delay is valid.</div>');
        return true;
    }
    
    /**
     * Validate custom CSS field
     */
    function validateCustomCSSField($field) {
        const css = $field.val().trim();
        const $message = $field.siblings('.ca-validation-message');
        
        // Remove existing validation classes
        $field.removeClass('ca-field-error ca-field-success');
        $message.remove();
        
        if (!css) {
            $field.addClass('ca-field-success');
            $field.after('<div class="ca-validation-message success">Custom CSS is valid.</div>');
            return true;
        }
        
        if (!isValidCSS(css)) {
            $field.addClass('ca-field-error');
            $field.after('<div class="ca-validation-message error">Please enter valid CSS syntax.</div>');
            return false;
        }
        
        $field.addClass('ca-field-success');
        $field.after('<div class="ca-validation-message success">Custom CSS is valid.</div>');
        return true;
    }
    
    /**
     * Validate duration format
     */
    function isValidDuration(duration) {
        const durationRegex = /^\d+(\.\d+)?(s|ms)$/;
        return durationRegex.test(duration);
    }
    
    /**
     * Validate CSS syntax
     */
    function isValidCSS(css) {
        try {
            // Basic CSS validation
            const cssRegex = /^[^{}]*\{[^{}]*\}[^{}]*$/;
            return cssRegex.test(css) || css.trim() === '';
        } catch (e) {
            return false;
        }
    }
    
    /**
     * Initialize animation controls
     */
    function initAnimationControls() {
        // Add animation controls to preview
        const $controls = $('<div class="ca-animation-controls"></div>');
        $controls.html(`
            <button type="button" class="ca-play-btn">Play</button>
            <button type="button" class="ca-pause-btn">Pause</button>
            <button type="button" class="ca-reset-btn">Reset</button>
            <select class="ca-speed-control">
                <option value="0.5">0.5x</option>
                <option value="1" selected>1x</option>
                <option value="1.5">1.5x</option>
                <option value="2">2x</option>
            </select>
        `);
        
        $('.ca-preview-box').append($controls);
        
        // Handle control events
        $('.ca-play-btn').on('click', function() {
            $('.ca-preview-element').css('animation-play-state', 'running');
        });
        
        $('.ca-pause-btn').on('click', function() {
            $('.ca-preview-element').css('animation-play-state', 'paused');
        });
        
        $('.ca-reset-btn').on('click', function() {
            $('.ca-preview-element').css('animation', 'none');
            setTimeout(() => {
                updatePreview();
            }, 100);
        });
        
        $('.ca-speed-control').on('change', function() {
            const speed = $(this).val();
            $('.ca-preview-element').css('animation-duration', function() {
                const currentDuration = $(this).css('animation-duration');
                const duration = parseFloat(currentDuration);
                return (duration / speed) + 's';
            });
        });
    }
    
    /**
     * Initialize settings import/export
     */
    function initSettingsImportExport() {
        // Add import/export buttons
        const $importBtn = $('<button type="button" class="button button-secondary ca-import-settings">Import Settings</button>');
        const $exportBtn = $('<button type="button" class="button button-secondary ca-export-settings">Export Settings</button>');
        
        $('.ca-settings-actions').append($importBtn).append($exportBtn);
        
        $importBtn.on('click', function() {
            importSettings();
        });
        
        $exportBtn.on('click', function() {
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
            enabled: $('#enabled').is(':checked'),
            animation_type: $('#animation_type').val(),
            animation_duration: $('#animation_duration').val(),
            animation_delay: $('#animation_delay').val(),
            animation_timing: $('#animation_timing').val(),
            hover_effects: $('#hover_effects').is(':checked'),
            scroll_animations: $('#scroll_animations').is(':checked'),
            button_animations: $('#button_animations').is(':checked'),
            form_animations: $('#form_animations').is(':checked'),
            image_animations: $('#image_animations').is(':checked'),
            text_animations: $('#text_animations').is(':checked'),
            page_transitions: $('#page_transitions').is(':checked'),
            custom_css: $('#custom_css').val(),
            exclude_elements: $('#exclude_elements').val(),
            include_elements: $('#include_elements').val(),
            mobile_animations: $('#mobile_animations').is(':checked'),
            reduced_motion: $('#reduced_motion').is(':checked')
        };
        
        const dataStr = JSON.stringify(settings, null, 2);
        const dataBlob = new Blob([dataStr], {type: 'application/json'});
        
        const link = document.createElement('a');
        link.href = URL.createObjectURL(dataBlob);
        link.download = 'css-animations-settings.json';
        link.click();
        
        showAdminNotice('success', 'Settings exported successfully!');
    }
    
    /**
     * Apply imported settings
     */
    function applyImportedSettings(settings) {
        if (settings.enabled !== undefined) $('#enabled').prop('checked', settings.enabled);
        if (settings.animation_type) $('#animation_type').val(settings.animation_type);
        if (settings.animation_duration) $('#animation_duration').val(settings.animation_duration);
        if (settings.animation_delay) $('#animation_delay').val(settings.animation_delay);
        if (settings.animation_timing) $('#animation_timing').val(settings.animation_timing);
        if (settings.hover_effects !== undefined) $('#hover_effects').prop('checked', settings.hover_effects);
        if (settings.scroll_animations !== undefined) $('#scroll_animations').prop('checked', settings.scroll_animations);
        if (settings.button_animations !== undefined) $('#button_animations').prop('checked', settings.button_animations);
        if (settings.form_animations !== undefined) $('#form_animations').prop('checked', settings.form_animations);
        if (settings.image_animations !== undefined) $('#image_animations').prop('checked', settings.image_animations);
        if (settings.text_animations !== undefined) $('#text_animations').prop('checked', settings.text_animations);
        if (settings.page_transitions !== undefined) $('#page_transitions').prop('checked', settings.page_transitions);
        if (settings.custom_css) $('#custom_css').val(settings.custom_css);
        if (settings.exclude_elements) $('#exclude_elements').val(settings.exclude_elements);
        if (settings.include_elements) $('#include_elements').val(settings.include_elements);
        if (settings.mobile_animations !== undefined) $('#mobile_animations').prop('checked', settings.mobile_animations);
        if (settings.reduced_motion !== undefined) $('#reduced_motion').prop('checked', settings.reduced_motion);
        
        // Update preview
        updatePreview();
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
            $('.ca-admin-container').addClass('ca-mobile-layout');
        } else {
            $('.ca-admin-container').removeClass('ca-mobile-layout');
        }
    }
    
    /**
     * Show admin notice
     */
    function showAdminNotice(type, message) {
        const noticeClass = `ca-admin-notice-${type}`;
        const notice = `<div class="ca-admin-notice ${noticeClass}">${message}</div>`;
        
        // Remove existing notices
        $('.ca-admin-notice').remove();
        
        // Add new notice
        $('.ca-admin-container').prepend(notice);
        
        // Auto-hide after 5 seconds
        setTimeout(() => {
            $('.ca-admin-notice').fadeOut(300, function() {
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
    
    // Add CSS for mobile layout
    $('<style>')
        .prop('type', 'text/css')
        .html(`
            .ca-mobile-layout .ca-admin-container {
                flex-direction: column;
            }
            
            .ca-mobile-layout .ca-admin-sidebar {
                width: 100%;
            }
            
            .ca-mobile-layout .ca-admin-main .form-table th {
                width: 100%;
                padding: 10px 0;
            }
            
            .ca-mobile-layout .ca-admin-main .form-table td {
                padding: 10px 0;
            }
            
            .ca-mobile-layout .ca-admin-main input[type="text"],
            .ca-mobile-layout .ca-admin-main input[type="email"],
            .ca-mobile-layout .ca-admin-main textarea,
            .ca-mobile-layout .ca-admin-main select {
                width: 100%;
                max-width: none;
            }
            
            .ca-mobile-layout .ca-settings-actions {
                flex-direction: column;
                align-items: stretch;
            }
            
            .ca-mobile-layout .ca-settings-actions .button {
                margin: 5px 0;
                width: 100%;
            }
        `)
        .appendTo('head');
});
