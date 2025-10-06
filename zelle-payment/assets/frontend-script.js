/**
 * Zelle Payment Frontend JavaScript
 */

jQuery(document).ready(function($) {
    
    // Initialize Zelle payment functionality
    initZellePayment();
    
    /**
     * Initialize Zelle payment
     */
    function initZellePayment() {
        // Bind payment verification
        $('.zp-verify-payment-btn').on('click', function() {
            verifyPayment($(this));
        });
        
        // Bind email instructions
        $('.zp-send-instructions-btn').on('click', function() {
            sendInstructions($(this));
        });
        
        // Copy email to clipboard
        $('.zp-email').on('click', function() {
            copyToClipboard($(this).text());
        });
    }
    
    /**
     * Verify payment
     */
    function verifyPayment($btn) {
        const orderId = $btn.data('order-id');
        const $status = $btn.siblings('.zp-verification-status');
        
        // Update button state
        $btn.addClass('loading').prop('disabled', true);
        $status.hide();
        
        // Make AJAX request
        $.ajax({
            url: zp_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'zp_verify_payment',
                nonce: zp_ajax.nonce,
                order_id: orderId
            },
            timeout: 30000,
            success: function(response) {
                if (response.success) {
                    $status.removeClass('error').addClass('success').text(response.data.message).show();
                    
                    // Redirect to thank you page after delay
                    setTimeout(() => {
                        window.location.href = response.data.redirect_url;
                    }, 2000);
                } else {
                    $status.removeClass('success').addClass('error').text(response.data || zp_ajax.strings.payment_failed).show();
                }
            },
            error: function(xhr, status, error) {
                $status.removeClass('success').addClass('error').text(zp_ajax.strings.error).show();
            },
            complete: function() {
                $btn.removeClass('loading').prop('disabled', false);
            }
        });
    }
    
    /**
     * Send payment instructions
     */
    function sendInstructions($btn) {
        const orderId = $btn.data('order-id');
        const $status = $btn.siblings('.zp-email-status');
        
        // Update button state
        $btn.addClass('loading').prop('disabled', true);
        $status.hide();
        
        // Make AJAX request
        $.ajax({
            url: zp_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'zp_send_payment_instructions',
                nonce: zp_ajax.nonce,
                order_id: orderId
            },
            timeout: 30000,
            success: function(response) {
                if (response.success) {
                    $status.removeClass('error').addClass('success').text(response.data.message).show();
                } else {
                    $status.removeClass('success').addClass('error').text(response.data || zp_ajax.strings.error).show();
                }
            },
            error: function(xhr, status, error) {
                $status.removeClass('success').addClass('error').text(zp_ajax.strings.error).show();
            },
            complete: function() {
                $btn.removeClass('loading').prop('disabled', false);
            }
        });
    }
    
    /**
     * Copy text to clipboard
     */
    function copyToClipboard(text) {
        if (navigator.clipboard && window.isSecureContext) {
            // Use modern clipboard API
            navigator.clipboard.writeText(text).then(() => {
                showCopySuccess();
            }).catch(() => {
                fallbackCopyToClipboard(text);
            });
        } else {
            // Fallback for older browsers
            fallbackCopyToClipboard(text);
        }
    }
    
    /**
     * Fallback copy to clipboard
     */
    function fallbackCopyToClipboard(text) {
        const textArea = document.createElement('textarea');
        textArea.value = text;
        textArea.style.position = 'fixed';
        textArea.style.left = '-999999px';
        textArea.style.top = '-999999px';
        document.body.appendChild(textArea);
        textArea.focus();
        textArea.select();
        
        try {
            document.execCommand('copy');
            showCopySuccess();
        } catch (err) {
            showCopyError();
        }
        
        document.body.removeChild(textArea);
    }
    
    /**
     * Show copy success message
     */
    function showCopySuccess() {
        const $toast = $('<div class="zp-toast zp-toast-success">Email copied to clipboard!</div>');
        $('body').append($toast);
        
        setTimeout(() => {
            $toast.fadeOut(300, function() {
                $(this).remove();
            });
        }, 2000);
    }
    
    /**
     * Show copy error message
     */
    function showCopyError() {
        const $toast = $('<div class="zp-toast zp-toast-error">Failed to copy email. Please copy manually.</div>');
        $('body').append($toast);
        
        setTimeout(() => {
            $toast.fadeOut(300, function() {
                $(this).remove();
            });
        }, 3000);
    }
    
    /**
     * Initialize payment status checking
     */
    function initPaymentStatusChecking() {
        // Check payment status every 30 seconds
        setInterval(() => {
            checkPaymentStatus();
        }, 30000);
    }
    
    /**
     * Check payment status
     */
    function checkPaymentStatus() {
        const orderId = $('.zp-verify-payment-btn').data('order-id');
        if (!orderId) return;
        
        // Only check if payment hasn't been verified yet
        if ($('.zp-verification-status.success').length > 0) return;
        
        $.ajax({
            url: zp_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'zp_check_payment_status',
                nonce: zp_ajax.nonce,
                order_id: orderId
            },
            success: function(response) {
                if (response.success && response.data.verified) {
                    // Auto-verify payment
                    $('.zp-verify-payment-btn').trigger('click');
                }
            }
        });
    }
    
    /**
     * Initialize form validation
     */
    function initFormValidation() {
        // Add validation to checkout form
        $('form.checkout').on('checkout_place_order', function() {
            const selectedPaymentMethod = $('input[name="payment_method"]:checked').val();
            
            if (selectedPaymentMethod === 'zelle_payment') {
                // Add any custom validation here
                return validateZellePayment();
            }
            
            return true;
        });
    }
    
    /**
     * Validate Zelle payment
     */
    function validateZellePayment() {
        // Add any custom validation logic here
        return true;
    }
    
    /**
     * Initialize accessibility features
     */
    function initAccessibility() {
        // Add ARIA labels
        $('.zp-verify-payment-btn').attr('aria-label', 'Verify Zelle payment');
        $('.zp-send-instructions-btn').attr('aria-label', 'Send payment instructions via email');
        
        // Add keyboard navigation
        $('.zp-email').attr('tabindex', '0').attr('role', 'button').attr('aria-label', 'Click to copy email address');
        
        // Handle keyboard events
        $('.zp-email').on('keydown', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                copyToClipboard($(this).text());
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
            $('.zelle-payment-instructions').addClass('zp-mobile-layout');
        } else {
            $('.zelle-payment-instructions').removeClass('zp-mobile-layout');
        }
    }
    
    /**
     * Initialize animations
     */
    function initAnimations() {
        // Add scroll animations
        if ('IntersectionObserver' in window) {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('zp-animate-in');
                    }
                });
            }, {
                threshold: 0.1
            });
            
            $('.zp-payment-card').each(function() {
                observer.observe(this);
            });
        }
    }
    
    /**
     * Initialize performance optimizations
     */
    function initPerformance() {
        // Lazy load images
        if ('IntersectionObserver' in window) {
            const imageObserver = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const img = entry.target;
                        img.src = img.dataset.src;
                        img.classList.remove('zp-lazy');
                        imageObserver.unobserve(img);
                    }
                });
            });
            
            $('.zp-payment-card img[data-src]').each(function() {
                imageObserver.observe(this);
            });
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
    initPaymentStatusChecking();
    initFormValidation();
    initAccessibility();
    initResponsive();
    initAnimations();
    initPerformance();
    
    // Add CSS for toast notifications
    $('<style>')
        .prop('type', 'text/css')
        .html(`
            .zp-toast {
                position: fixed;
                top: 20px;
                right: 20px;
                padding: 12px 20px;
                border-radius: 6px;
                color: #fff;
                font-weight: 600;
                z-index: 9999;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            }
            .zp-toast-success {
                background: #28a745;
            }
            .zp-toast-error {
                background: #dc3545;
            }
            .zp-mobile-layout .zp-detail-row {
                flex-direction: column;
                align-items: flex-start;
            }
            .zp-animate-in {
                animation: slideInUp 0.5s ease-out;
            }
            @keyframes slideInUp {
                from {
                    opacity: 0;
                    transform: translateY(20px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }
        `)
        .appendTo('head');
});
