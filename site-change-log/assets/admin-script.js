/**
 * Site Change Log Admin JavaScript
 */

jQuery(document).ready(function($) {
    
    // Auto-resize textareas
    $('textarea').on('input', function() {
        this.style.height = 'auto';
        this.style.height = (this.scrollHeight) + 'px';
    });
    
    // Form validation
    $('form').on('submit', function(e) {
        var changeType = $('#change_type').val();
        var description = $('#change_description').val().trim();
        
        if (!changeType) {
            alert('Please select a change type.');
            e.preventDefault();
            return false;
        }
        
        if (!description) {
            alert('Please enter a description.');
            e.preventDefault();
            return false;
        }
        
        if (description.length < 10) {
            alert('Please provide a more detailed description (at least 10 characters).');
            e.preventDefault();
            return false;
        }
    });
    
    // Change type specific placeholders
    $('#change_type').on('change', function() {
        var type = $(this).val();
        var descriptionField = $('#change_description');
        var reasonField = $('#change_reason');
        
        var placeholders = {
            'plugin_installation': {
                description: 'e.g., "Installed WooCommerce plugin for e-commerce functionality"',
                reason: 'e.g., "Client requested online store capabilities"'
            },
            'plugin_removal': {
                description: 'e.g., "Removed unused contact form plugin"',
                reason: 'e.g., "Plugin was causing conflicts and was no longer needed"'
            },
            'theme_change': {
                description: 'e.g., "Switched from Twenty Twenty-One to custom theme"',
                reason: 'e.g., "Client requested brand-specific design"'
            },
            'custom_modification': {
                description: 'e.g., "Added custom CSS for header styling"',
                reason: 'e.g., "To match client\'s brand guidelines"'
            },
            'content_update': {
                description: 'e.g., "Updated homepage content and images"',
                reason: 'e.g., "Client provided new company information"'
            },
            'other': {
                description: 'Describe the change in detail...',
                reason: 'Why was this change made?'
            }
        };
        
        if (placeholders[type]) {
            descriptionField.attr('placeholder', placeholders[type].description);
            reasonField.attr('placeholder', placeholders[type].reason);
        }
    });
    
    // Auto-focus on first empty field
    var firstEmpty = $('input:empty, textarea:empty, select:empty').first();
    if (firstEmpty.length) {
        firstEmpty.focus();
    }
    
    // Smooth scrolling for long change logs
    $('.scl-entries').on('scroll', function() {
        var scrollTop = $(this).scrollTop();
        var scrollHeight = $(this)[0].scrollHeight;
        var clientHeight = $(this).innerHeight();
        
        // Add loading indicator if near bottom (for future pagination)
        if (scrollTop + clientHeight >= scrollHeight - 50) {
            // Future: Load more entries
        }
    });
    
    // Add keyboard shortcuts
    $(document).on('keydown', function(e) {
        // Ctrl/Cmd + Enter to submit form
        if ((e.ctrlKey || e.metaKey) && e.which === 13) {
            $('form').submit();
        }
    });
    
    // Character counter for description
    $('#change_description').on('input', function() {
        var length = $(this).val().length;
        var minLength = 10;
        
        if (length < minLength) {
            $(this).addClass('scl-short-description');
        } else {
            $(this).removeClass('scl-short-description');
        }
    });
    
    // Add CSS for short descriptions
    $('<style>')
        .prop('type', 'text/css')
        .html('.scl-short-description { border-color: #dc3545 !important; }')
        .appendTo('head');
    
});
