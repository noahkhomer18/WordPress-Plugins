/**
 * CSS Animations Frontend JavaScript
 */

jQuery(document).ready(function($) {
    
    // Initialize animations
    initAnimations();
    
    /**
     * Initialize all animations
     */
    function initAnimations() {
        // Check if animations are enabled
        if (typeof ca_settings === 'undefined' || !ca_settings.enabled) {
            return;
        }
        
        // Initialize different animation types
        initScrollAnimations();
        initHoverEffects();
        initButtonAnimations();
        initFormAnimations();
        initImageAnimations();
        initTextAnimations();
        initPageTransitions();
        initStaggeredAnimations();
        initParallaxEffects();
        initLoadingAnimations();
        
        // Initialize accessibility features
        initAccessibility();
        
        // Initialize performance optimizations
        initPerformance();
    }
    
    /**
     * Initialize scroll animations
     */
    function initScrollAnimations() {
        if (!ca_settings.scroll_animations) {
            return;
        }
        
        // Create intersection observer for scroll animations
        if ('IntersectionObserver' in window) {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('ca-animated');
                        observer.unobserve(entry.target);
                    }
                });
            }, {
                threshold: 0.1,
                rootMargin: '0px 0px -50px 0px'
            });
            
            // Observe scroll animation elements
            $('.ca-scroll-animation, .ca-scroll-fade, .ca-scroll-slide-left, .ca-scroll-slide-right, .ca-scroll-zoom').each(function() {
                observer.observe(this);
            });
        }
    }
    
    /**
     * Initialize hover effects
     */
    function initHoverEffects() {
        if (!ca_settings.hover_effects) {
            return;
        }
        
        // Add hover effects to elements
        $('.ca-hover-effect').on('mouseenter', function() {
            $(this).addClass('ca-hover-active');
        }).on('mouseleave', function() {
            $(this).removeClass('ca-hover-active');
        });
        
        // Add ripple effect to buttons
        $('.ca-button-ripple').on('click', function(e) {
            const $button = $(this);
            const $ripple = $('<span class="ca-ripple"></span>');
            
            const rect = this.getBoundingClientRect();
            const size = Math.max(rect.width, rect.height);
            const x = e.clientX - rect.left - size / 2;
            const y = e.clientY - rect.top - size / 2;
            
            $ripple.css({
                width: size,
                height: size,
                left: x,
                top: y
            });
            
            $button.append($ripple);
            
            setTimeout(() => {
                $ripple.remove();
            }, 600);
        });
    }
    
    /**
     * Initialize button animations
     */
    function initButtonAnimations() {
        if (!ca_settings.button_animations) {
            return;
        }
        
        // Add click animations to buttons
        $('.ca-button-animation').on('click', function() {
            $(this).addClass('ca-clicked');
            setTimeout(() => {
                $(this).removeClass('ca-clicked');
            }, 200);
        });
        
        // Add focus animations
        $('.ca-button-animation').on('focus', function() {
            $(this).addClass('ca-focused');
        }).on('blur', function() {
            $(this).removeClass('ca-focused');
        });
    }
    
    /**
     * Initialize form animations
     */
    function initFormAnimations() {
        if (!ca_settings.form_animations) {
            return;
        }
        
        // Add floating label effect
        $('.ca-form-floating-label input').on('focus blur', function() {
            const $input = $(this);
            const $label = $input.siblings('label');
            
            if ($input.val() || $input.is(':focus')) {
                $label.addClass('ca-floating');
            } else {
                $label.removeClass('ca-floating');
            }
        });
        
        // Add validation animations
        $('.ca-form-animation').on('invalid', function() {
            $(this).addClass('ca-invalid');
            setTimeout(() => {
                $(this).removeClass('ca-invalid');
            }, 1000);
        });
    }
    
    /**
     * Initialize image animations
     */
    function initImageAnimations() {
        if (!ca_settings.image_animations) {
            return;
        }
        
        // Add lazy loading with animation
        if ('IntersectionObserver' in window) {
            const imageObserver = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const img = entry.target;
                        img.src = img.dataset.src;
                        img.classList.add('ca-loaded');
                        imageObserver.unobserve(img);
                    }
                });
            });
            
            $('.ca-image-animation img[data-src]').each(function() {
                imageObserver.observe(this);
            });
        }
        
        // Add hover effects to images
        $('.ca-image-zoom-on-hover').on('mouseenter', function() {
            $(this).addClass('ca-zoom-active');
        }).on('mouseleave', function() {
            $(this).removeClass('ca-zoom-active');
        });
    }
    
    /**
     * Initialize text animations
     */
    function initTextAnimations() {
        if (!ca_settings.text_animations) {
            return;
        }
        
        // Add typing animation
        $('.ca-text-typing').each(function() {
            const $element = $(this);
            const text = $element.text();
            $element.text('');
            $element.addClass('ca-typing');
            
            let i = 0;
            const typeInterval = setInterval(() => {
                if (i < text.length) {
                    $element.text(text.substring(0, i + 1));
                    i++;
                } else {
                    clearInterval(typeInterval);
                    $element.removeClass('ca-typing');
                }
            }, 100);
        });
        
        // Add reveal animation
        $('.ca-text-reveal').each(function() {
            const $element = $(this);
            const text = $element.text();
            $element.html('');
            
            for (let i = 0; i < text.length; i++) {
                const $span = $('<span>').text(text[i]);
                $span.css('animation-delay', (i * 0.1) + 's');
                $element.append($span);
            }
        });
    }
    
    /**
     * Initialize page transitions
     */
    function initPageTransitions() {
        if (!ca_settings.page_transitions) {
            return;
        }
        
        // Add page transition class
        $('body').addClass('ca-page-transition');
        
        // Handle page transitions
        $(window).on('beforeunload', function() {
            $('body').addClass('ca-page-exit');
        });
    }
    
    /**
     * Initialize staggered animations
     */
    function initStaggeredAnimations() {
        // Add staggered animation to lists
        $('.ca-stagger-list li').each(function(index) {
            $(this).css('animation-delay', (index * 0.1) + 's');
        });
        
        // Add staggered animation to grid items
        $('.ca-stagger-grid .ca-grid-item').each(function(index) {
            $(this).css('animation-delay', (index * 0.1) + 's');
        });
    }
    
    /**
     * Initialize parallax effects
     */
    function initParallaxEffects() {
        if (!ca_settings.scroll_animations) {
            return;
        }
        
        // Add parallax scrolling
        $(window).on('scroll', throttle(function() {
            $('.ca-image-parallax').each(function() {
                const $element = $(this);
                const scrollTop = $(window).scrollTop();
                const elementTop = $element.offset().top;
                const elementHeight = $element.outerHeight();
                const windowHeight = $(window).height();
                
                if (scrollTop + windowHeight > elementTop && scrollTop < elementTop + elementHeight) {
                    const yPos = -(scrollTop - elementTop) * 0.5;
                    $element.css('transform', `translateY(${yPos}px)`);
                }
            });
        }, 16));
    }
    
    /**
     * Initialize loading animations
     */
    function initLoadingAnimations() {
        // Add loading animation to buttons
        $('.ca-loading-button').on('click', function() {
            const $button = $(this);
            $button.addClass('ca-loading');
            
            // Simulate loading
            setTimeout(() => {
                $button.removeClass('ca-loading');
            }, 2000);
        });
        
        // Add loading animation to forms
        $('.ca-loading-form').on('submit', function() {
            const $form = $(this);
            $form.addClass('ca-loading');
        });
    }
    
    /**
     * Initialize accessibility features
     */
    function initAccessibility() {
        // Respect reduced motion preference
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            $('body').addClass('ca-reduced-motion');
        }
        
        // Add keyboard navigation
        $('.ca-hover-effect').attr('tabindex', '0');
        
        // Handle keyboard events
        $('.ca-hover-effect').on('keydown', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                $(this).trigger('click');
            }
        });
        
        // Add ARIA labels
        $('.ca-button-animation').attr('aria-label', 'Animated button');
        $('.ca-form-animation').attr('aria-label', 'Animated form field');
    }
    
    /**
     * Initialize performance optimizations
     */
    function initPerformance() {
        // Debounce scroll events
        $(window).on('scroll', debounce(function() {
            // Handle scroll-based animations
        }, 16));
        
        // Throttle resize events
        $(window).on('resize', throttle(function() {
            // Handle resize-based animations
        }, 250));
        
        // Use requestAnimationFrame for smooth animations
        function animate() {
            // Update animations here
            requestAnimationFrame(animate);
        }
        animate();
    }
    
    /**
     * Throttle function
     */
    function throttle(func, limit) {
        let inThrottle;
        return function() {
            const args = arguments;
            const context = this;
            if (!inThrottle) {
                func.apply(context, args);
                inThrottle = true;
                setTimeout(() => inThrottle = false, limit);
            }
        };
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
    
    /**
     * Initialize mobile optimizations
     */
    function initMobileOptimizations() {
        // Disable animations on mobile if setting is disabled
        if (!ca_settings.mobile_animations && $(window).width() < 768) {
            $('body').addClass('ca-mobile-no-animations');
        }
        
        // Handle orientation change
        $(window).on('orientationchange', function() {
            setTimeout(() => {
                // Recalculate animations after orientation change
                initScrollAnimations();
            }, 100);
        });
    }
    
    /**
     * Initialize animation controls
     */
    function initAnimationControls() {
        // Add play/pause controls
        $('.ca-animation-controls').on('click', function() {
            const $control = $(this);
            const $target = $($control.data('target'));
            
            if ($control.hasClass('ca-pause')) {
                $target.css('animation-play-state', 'paused');
                $control.removeClass('ca-pause').addClass('ca-play');
            } else {
                $target.css('animation-play-state', 'running');
                $control.removeClass('ca-play').addClass('ca-pause');
            }
        });
        
        // Add speed controls
        $('.ca-speed-control').on('change', function() {
            const speed = $(this).val();
            const $target = $($(this).data('target'));
            $target.css('animation-duration', speed + 's');
        });
    }
    
    // Initialize additional features
    initMobileOptimizations();
    initAnimationControls();
    
    // Add CSS for additional animations
    $('<style>')
        .prop('type', 'text/css')
        .html(`
            .ca-ripple {
                position: absolute;
                border-radius: 50%;
                background: rgba(255,255,255,0.3);
                transform: scale(0);
                animation: ripple 0.6s linear;
                pointer-events: none;
            }
            
            @keyframes ripple {
                to {
                    transform: scale(4);
                    opacity: 0;
                }
            }
            
            .ca-clicked {
                transform: scale(0.95);
            }
            
            .ca-focused {
                box-shadow: 0 0 0 3px rgba(0,123,255,0.25);
            }
            
            .ca-floating {
                top: 0;
                left: 8px;
                font-size: 12px;
                color: #007cba;
                background: white;
                padding: 0 4px;
            }
            
            .ca-invalid {
                animation: shake 0.5s ease;
                border-color: #dc3545;
            }
            
            .ca-loaded {
                opacity: 1;
                transform: scale(1);
            }
            
            .ca-typing {
                border-right: 2px solid #007cba;
            }
            
            .ca-page-exit {
                animation: fadeOut 0.3s ease;
            }
            
            @keyframes fadeOut {
                from { opacity: 1; }
                to { opacity: 0; }
            }
            
            .ca-loading {
                position: relative;
                color: transparent;
            }
            
            .ca-loading::after {
                content: '';
                position: absolute;
                top: 50%;
                left: 50%;
                width: 20px;
                height: 20px;
                margin: -10px 0 0 -10px;
                border: 2px solid #f3f3f3;
                border-top: 2px solid #007cba;
                border-radius: 50%;
                animation: spin 1s linear infinite;
            }
            
            @keyframes spin {
                0% { transform: rotate(0deg); }
                100% { transform: rotate(360deg); }
            }
            
            .ca-reduced-motion * {
                animation: none !important;
                transition: none !important;
                transform: none !important;
            }
            
            .ca-mobile-no-animations * {
                animation: none !important;
                transition: none !important;
                transform: none !important;
            }
        `)
        .appendTo('head');
});
