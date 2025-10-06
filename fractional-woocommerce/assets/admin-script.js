/**
 * Fractional WooCommerce Admin JavaScript
 */

jQuery(document).ready(function($) {
    
    // Settings form change handler
    $('.fw-settings form').on('change', 'input, select', function() {
        updateSettingsPreview();
    });
    
    // Product options change handler
    $('.woocommerce_options_panel').on('change', 'input, select', function() {
        updateProductOptionsPreview();
    });
    
    /**
     * Update settings preview
     */
    function updateSettingsPreview() {
        const decimalPlaces = $('#decimal_places').val();
        const minQuantity = $('#min_quantity').val();
        const maxQuantity = $('#max_quantity').val();
        const stepQuantity = $('#step_quantity').val();
        
        // Update preview information
        updatePreviewInfo({
            decimalPlaces: decimalPlaces,
            minQuantity: minQuantity,
            maxQuantity: maxQuantity,
            stepQuantity: stepQuantity
        });
    }
    
    /**
     * Update product options preview
     */
    function updateProductOptionsPreview() {
        const enableFractional = $('#_enable_fractional_quantity').is(':checked');
        const minQuantity = $('#_fractional_min_quantity').val();
        const maxQuantity = $('#_fractional_max_quantity').val();
        const stepQuantity = $('#_fractional_step_quantity').val();
        
        // Show/hide fractional options based on enable checkbox
        const $fractionalOptions = $('.woocommerce_options_panel .form-field').slice(1, 4);
        if (enableFractional) {
            $fractionalOptions.show();
        } else {
            $fractionalOptions.hide();
        }
        
        // Update preview
        updateProductPreview({
            enabled: enableFractional,
            minQuantity: minQuantity,
            maxQuantity: maxQuantity,
            stepQuantity: stepQuantity
        });
    }
    
    /**
     * Update preview information
     */
    function updatePreviewInfo(settings) {
        // Create or update preview section
        let $preview = $('.fw-settings-preview');
        if ($preview.length === 0) {
            $preview = $('<div class="fw-settings-preview"></div>');
            $('.fw-settings').append($preview);
        }
        
        const previewHtml = `
            <h4>Settings Preview</h4>
            <p><strong>Decimal Places:</strong> ${settings.decimalPlaces}</p>
            <p><strong>Min Quantity:</strong> ${settings.minQuantity}</p>
            <p><strong>Max Quantity:</strong> ${settings.maxQuantity}</p>
            <p><strong>Step Quantity:</strong> ${settings.stepQuantity}</p>
        `;
        
        $preview.html(previewHtml);
    }
    
    /**
     * Update product preview
     */
    function updateProductPreview(settings) {
        // Create or update preview section
        let $preview = $('.fw-product-preview');
        if ($preview.length === 0) {
            $preview = $('<div class="fw-product-preview"></div>');
            $('.woocommerce_options_panel .options_group').append($preview);
        }
        
        if (settings.enabled) {
            const previewHtml = `
                <div style="background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 4px; padding: 15px; margin-top: 15px;">
                    <h4 style="margin: 0 0 10px 0; color: #23282d;">Fractional Quantity Settings</h4>
                    <p style="margin: 5px 0; color: #666; font-size: 13px;"><strong>Min:</strong> ${settings.minQuantity}</p>
                    <p style="margin: 5px 0; color: #666; font-size: 13px;"><strong>Max:</strong> ${settings.maxQuantity}</p>
                    <p style="margin: 5px 0; color: #666; font-size: 13px;"><strong>Step:</strong> ${settings.stepQuantity}</p>
                </div>
            `;
            $preview.html(previewHtml);
        } else {
            $preview.html('');
        }
    }
    
    /**
     * Validate quantity input
     */
    function validateQuantity(quantity, min, max, step) {
        const num = parseFloat(quantity);
        
        if (isNaN(num)) {
            return { valid: false, message: 'Please enter a valid number.' };
        }
        
        if (num < min) {
            return { valid: false, message: `Minimum quantity is ${min}.` };
        }
        
        if (num > max) {
            return { valid: false, message: `Maximum quantity is ${max}.` };
        }
        
        const remainder = num % step;
        if (remainder > 0.0001) {
            return { valid: false, message: `Quantity must be in increments of ${step}.` };
        }
        
        return { valid: true, message: 'Quantity is valid.' };
    }
    
    /**
     * Format quantity display
     */
    function formatQuantity(quantity, decimalPlaces) {
        return parseFloat(quantity).toFixed(decimalPlaces);
    }
    
    /**
     * Add quantity validation to product options
     */
    function addQuantityValidation() {
        $('.woocommerce_options_panel input[type="number"]').on('blur', function() {
            const $input = $(this);
            const value = $input.val();
            const min = parseFloat($input.attr('min')) || 0;
            const max = parseFloat($input.attr('max')) || 999;
            const step = parseFloat($input.attr('step')) || 0.01;
            
            const validation = validateQuantity(value, min, max, step);
            
            // Remove existing validation classes
            $input.removeClass('fw-quantity-valid fw-quantity-invalid fw-quantity-warning');
            
            if (validation.valid) {
                $input.addClass('fw-quantity-valid');
            } else {
                $input.addClass('fw-quantity-invalid');
                showNotice('error', validation.message);
            }
        });
    }
    
    /**
     * Show notice
     */
    function showNotice(type, message) {
        const noticeClass = `fw-notice-${type}`;
        const notice = `<div class="fw-notice ${noticeClass}">${message}</div>`;
        
        // Remove existing notices
        $('.fw-notice').remove();
        
        // Add new notice
        $('.fw-dashboard').prepend(notice);
        
        // Auto-hide after 5 seconds
        setTimeout(() => {
            $('.fw-notice').fadeOut(300, function() {
                $(this).remove();
            });
        }, 5000);
    }
    
    /**
     * Add usage examples
     */
    function addUsageExamples() {
        const examples = `
            <div class="fw-usage-examples">
                <h3>Usage Examples</h3>
                <div class="fw-example-grid">
                    <div class="fw-example-item">
                        <h4>Coffee Beans</h4>
                        <p>Min: 0.25 kg, Max: 10 kg, Step: 0.25 kg</p>
                        <p>Customers can order 0.25, 0.5, 0.75, 1.0, 1.25, etc.</p>
                    </div>
                    <div class="fw-example-item">
                        <h4>Fabric by Meter</h4>
                        <p>Min: 0.1 m, Max: 100 m, Step: 0.1 m</p>
                        <p>Customers can order 0.1, 0.2, 0.3, 0.4, etc.</p>
                    </div>
                    <div class="fw-example-item">
                        <h4>Liquid Products</h4>
                        <p>Min: 0.5 L, Max: 50 L, Step: 0.5 L</p>
                        <p>Customers can order 0.5, 1.0, 1.5, 2.0, etc.</p>
                    </div>
                </div>
            </div>
        `;
        
        $('.fw-examples').append(examples);
    }
    
    /**
     * Add product statistics
     */
    function addProductStatistics() {
        const stats = `
            <div class="fw-product-stats">
                <h3>Product Statistics</h3>
                <div class="fw-stats-grid">
                    <div class="fw-stat-item">
                        <h4>Fractional Products</h4>
                        <p id="fw-fractional-count">Loading...</p>
                    </div>
                    <div class="fw-stat-item">
                        <h4>Total Products</h4>
                        <p id="fw-total-count">Loading...</p>
                    </div>
                    <div class="fw-stat-item">
                        <h4>Fractional Orders</h4>
                        <p id="fw-orders-count">Loading...</p>
                    </div>
                </div>
            </div>
        `;
        
        $('.fw-stats').append(stats);
        
        // Load statistics
        loadProductStatistics();
    }
    
    /**
     * Load product statistics
     */
    function loadProductStatistics() {
        // This would typically make an AJAX call to get real statistics
        // For now, we'll use placeholder values
        $('#fw-fractional-count').text('0');
        $('#fw-total-count').text('0');
        $('#fw-orders-count').text('0');
    }
    
    /**
     * Add CSS for examples
     */
    function addExampleStyles() {
        const styles = `
            <style>
                .fw-usage-examples {
                    margin-top: 20px;
                }
                
                .fw-example-grid {
                    display: grid;
                    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                    gap: 15px;
                    margin: 15px 0;
                }
                
                .fw-example-item {
                    background: #f8f9fa;
                    border: 1px solid #dee2e6;
                    border-radius: 4px;
                    padding: 15px;
                }
                
                .fw-example-item h4 {
                    margin: 0 0 10px 0;
                    color: #23282d;
                    font-size: 14px;
                }
                
                .fw-example-item p {
                    margin: 5px 0;
                    color: #666;
                    font-size: 12px;
                }
                
                .fw-product-stats {
                    margin-top: 20px;
                }
                
                .fw-stats-grid {
                    display: grid;
                    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
                    gap: 15px;
                    margin: 15px 0;
                }
                
                .fw-stat-item {
                    background: #f8f9fa;
                    border: 1px solid #dee2e6;
                    border-radius: 4px;
                    padding: 15px;
                    text-align: center;
                }
                
                .fw-stat-item h4 {
                    margin: 0 0 10px 0;
                    color: #23282d;
                    font-size: 14px;
                }
                
                .fw-stat-item p {
                    margin: 0;
                    color: #666;
                    font-size: 18px;
                    font-weight: 600;
                }
            </style>
        `;
        
        $('head').append(styles);
    }
    
    // Initialize
    updateSettingsPreview();
    updateProductOptionsPreview();
    addQuantityValidation();
    addUsageExamples();
    addProductStatistics();
    addExampleStyles();
});
