/**
 * Fractional WooCommerce Frontend JavaScript
 */

jQuery(document).ready(function($) {
    
    // Initialize fractional quantity support
    initFractionalQuantities();
    
    /**
     * Initialize fractional quantities
     */
    function initFractionalQuantities() {
        // Add fractional support to all quantity inputs
        $('.quantity input[type="number"]').each(function() {
            addFractionalSupport($(this));
        });
        
        // Add fractional support to new quantity inputs (for AJAX loaded content)
        $(document).on('DOMNodeInserted', '.quantity input[type="number"]', function() {
            addFractionalSupport($(this));
        });
        
        // Add fractional support to composite product quantity inputs
        $('.woocommerce-composite-products .quantity input[type="number"]').each(function() {
            addFractionalSupport($(this));
        });
    }
    
    /**
     * Add fractional support to quantity input
     */
    function addFractionalSupport($input) {
        if ($input.hasClass('fw-fractional-enabled')) {
            return;
        }
        
        $input.addClass('fw-fractional-enabled');
        
        // Set input attributes for fractional support
        $input.attr('inputmode', 'decimal');
        $input.attr('step', fw_ajax.step_quantity);
        $input.attr('min', fw_ajax.min_quantity);
        $input.attr('max', fw_ajax.max_quantity);
        
        // Add validation on input change
        $input.on('input blur', function() {
            validateFractionalQuantity($(this));
        });
        
        // Add visual indicators
        addQuantityIndicators($input);
    }
    
    /**
     * Validate fractional quantity
     */
    function validateFractionalQuantity($input) {
        const value = parseFloat($input.val());
        const min = parseFloat($input.attr('min')) || fw_ajax.min_quantity;
        const max = parseFloat($input.attr('max')) || fw_ajax.max_quantity;
        const step = parseFloat($input.attr('step')) || fw_ajax.step_quantity;
        
        // Remove existing validation classes
        $input.removeClass('fw-quantity-valid fw-quantity-invalid fw-quantity-warning');
        
        if (isNaN(value)) {
            $input.addClass('fw-quantity-invalid');
            showQuantityError($input, fw_ajax.strings.invalid_quantity);
            return false;
        }
        
        if (value < min) {
            $input.addClass('fw-quantity-invalid');
            showQuantityError($input, fw_ajax.strings.min_quantity_error.replace('%s', min));
            return false;
        }
        
        if (value > max) {
            $input.addClass('fw-quantity-invalid');
            showQuantityError($input, fw_ajax.strings.max_quantity_error.replace('%s', max));
            return false;
        }
        
        const remainder = value % step;
        if (remainder > 0.0001) {
            $input.addClass('fw-quantity-warning');
            showQuantityError($input, fw_ajax.strings.step_quantity_error.replace('%s', step));
            return false;
        }
        
        $input.addClass('fw-quantity-valid');
        hideQuantityError($input);
        return true;
    }
    
    /**
     * Show quantity error
     */
    function showQuantityError($input, message) {
        let $error = $input.siblings('.fw-quantity-error');
        if ($error.length === 0) {
            $error = $('<div class="fw-quantity-error"></div>');
            $input.after($error);
        }
        
        $error.text(message).addClass('show');
    }
    
    /**
     * Hide quantity error
     */
    function hideQuantityError($input) {
        const $error = $input.siblings('.fw-quantity-error');
        $error.removeClass('show');
    }
    
    /**
     * Add quantity indicators
     */
    function addQuantityIndicators($input) {
        // Add fractional indicator
        if (!$input.siblings('.fw-fractional-indicator').length) {
            const $indicator = $('<span class="fw-fractional-indicator"></span>');
            $input.after($indicator);
        }
        
        // Add step hint
        if (!$input.siblings('.fw-step-hint').length) {
            const step = $input.attr('step') || fw_ajax.step_quantity;
            const $hint = $('<div class="fw-step-hint">' + step + '</div>');
            $input.after($hint);
        }
    }
    
    /**
     * Format quantity display
     */
    function formatQuantity(quantity) {
        return parseFloat(quantity).toFixed(fw_ajax.decimal_places);
    }
    
    /**
     * Add quantity with plus/minus buttons
     */
    function addQuantityButtons($input) {
        if ($input.siblings('.fw-quantity-with-buttons').length > 0) {
            return;
        }
        
        const $container = $('<div class="fw-quantity-with-buttons"></div>');
        const $minusBtn = $('<button type="button" class="fw-quantity-minus">-</button>');
        const $plusBtn = $('<button type="button" class="fw-quantity-plus">+</button>');
        
        $input.wrap($container);
        $input.before($minusBtn);
        $input.after($plusBtn);
        
        // Add button functionality
        $minusBtn.on('click', function() {
            const currentValue = parseFloat($input.val()) || 0;
            const step = parseFloat($input.attr('step')) || fw_ajax.step_quantity;
            const newValue = Math.max(currentValue - step, parseFloat($input.attr('min')) || 0);
            $input.val(formatQuantity(newValue)).trigger('input');
        });
        
        $plusBtn.on('click', function() {
            const currentValue = parseFloat($input.val()) || 0;
            const step = parseFloat($input.attr('step')) || fw_ajax.step_quantity;
            const newValue = Math.min(currentValue + step, parseFloat($input.attr('max')) || 999);
            $input.val(formatQuantity(newValue)).trigger('input');
        });
    }
    
    /**
     * Add quantity validation to forms
     */
    function addFormValidation() {
        $('form.cart, form.woocommerce-cart-form, form.checkout').on('submit', function(e) {
            let hasErrors = false;
            
            $(this).find('.quantity input[type="number"]').each(function() {
                if (!validateFractionalQuantity($(this))) {
                    hasErrors = true;
                }
            });
            
            if (hasErrors) {
                e.preventDefault();
                showNotice('error', 'Please correct the quantity errors before proceeding.');
            }
        });
    }
    
    /**
     * Show notice
     */
    function showNotice(type, message) {
        const noticeClass = `woocommerce-${type}`;
        const notice = `<div class="woocommerce-message ${noticeClass}">${message}</div>`;
        
        // Remove existing notices
        $('.woocommerce-message').remove();
        
        // Add new notice
        $('.woocommerce').prepend(notice);
        
        // Auto-hide after 5 seconds
        setTimeout(() => {
            $('.woocommerce-message').fadeOut(300, function() {
                $(this).remove();
            });
        }, 5000);
    }
    
    /**
     * Add quantity input enhancements
     */
    function addQuantityEnhancements() {
        $('.quantity input[type="number"]').each(function() {
            const $input = $(this);
            
            // Add quantity buttons if not already present
            if (!$input.siblings('.fw-quantity-with-buttons').length) {
                addQuantityButtons($input);
            }
            
            // Add keyboard shortcuts
            $input.on('keydown', function(e) {
                if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    const currentValue = parseFloat($input.val()) || 0;
                    const step = parseFloat($input.attr('step')) || fw_ajax.step_quantity;
                    const newValue = Math.min(currentValue + step, parseFloat($input.attr('max')) || 999);
                    $input.val(formatQuantity(newValue)).trigger('input');
                } else if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    const currentValue = parseFloat($input.val()) || 0;
                    const step = parseFloat($input.attr('step')) || fw_ajax.step_quantity;
                    const newValue = Math.max(currentValue - step, parseFloat($input.attr('min')) || 0);
                    $input.val(formatQuantity(newValue)).trigger('input');
                }
            });
        });
    }
    
    /**
     * Add cart quantity updates
     */
    function addCartQuantityUpdates() {
        $(document).on('click', '.woocommerce-cart-form .quantity input[type="number"]', function() {
            const $input = $(this);
            const $form = $input.closest('form');
            
            // Add auto-update on quantity change
            $input.on('change', function() {
                if (validateFractionalQuantity($input)) {
                    $form.submit();
                }
            });
        });
    }
    
    /**
     * Add checkout quantity validation
     */
    function addCheckoutValidation() {
        $('.woocommerce-checkout .quantity input[type="number"]').each(function() {
            const $input = $(this);
            
            $input.on('blur', function() {
                if (!validateFractionalQuantity($input)) {
                    $input.focus();
                }
            });
        });
    }
    
    /**
     * Add composite product support
     */
    function addCompositeProductSupport() {
        $('.woocommerce-composite-products .quantity input[type="number"]').each(function() {
            addFractionalSupport($(this));
        });
        
        // Support for dynamically loaded composite products
        $(document).on('woocommerce_composite_product_loaded', function() {
            $('.woocommerce-composite-products .quantity input[type="number"]').each(function() {
                addFractionalSupport($(this));
            });
        });
    }
    
    /**
     * Add product page enhancements
     */
    function addProductPageEnhancements() {
        if ($('body').hasClass('single-product')) {
            $('.single-product .quantity input[type="number"]').each(function() {
                addFractionalSupport($(this));
                addQuantityButtons($(this));
            });
        }
    }
    
    // Initialize all enhancements
    addFormValidation();
    addQuantityEnhancements();
    addCartQuantityUpdates();
    addCheckoutValidation();
    addCompositeProductSupport();
    addProductPageEnhancements();
    
    // Re-initialize on AJAX events
    $(document).on('updated_cart_totals', function() {
        initFractionalQuantities();
    });
    
    $(document).on('updated_checkout', function() {
        initFractionalQuantities();
    });
    
    $(document).on('woocommerce_variation_has_changed', function() {
        initFractionalQuantities();
    });
});
