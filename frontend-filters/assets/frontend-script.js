/**
 * Frontend Filters JavaScript
 */

jQuery(document).ready(function($) {
    
    // Initialize all filter instances
    $('.ff-filter-container').each(function() {
        initFilterInstance($(this));
    });
    
    /**
     * Initialize filter instance
     */
    function initFilterInstance($container) {
        const instanceId = $container.data('instance-id');
        const $postsContainer = $container.find('.ff-posts-container');
        const $pagination = $container.find('.ff-pagination');
        const $loading = $container.find('.ff-loading');
        
        // Load initial posts
        loadPosts(instanceId, 1);
        
        // Bind filter events
        $container.find('.ff-filter-select, .ff-filter-input').on('change input', function() {
            debounceFilter(instanceId);
        });
        
        // Bind clear filters
        $container.find('.ff-clear-filters').on('click', function() {
            clearFilters($container);
            loadPosts(instanceId, 1);
        });
        
        // Bind pagination
        $container.on('click', '.ff-pagination-btn', function() {
            const page = $(this).data('page');
            loadPosts(instanceId, page);
        });
    }
    
    /**
     * Load posts via AJAX
     */
    function loadPosts(instanceId, page = 1) {
        const $container = $(`.ff-filter-container[data-instance-id="${instanceId}"]`);
        const $postsContainer = $container.find('.ff-posts-container');
        const $pagination = $container.find('.ff-pagination');
        const $loading = $container.find('.ff-loading');
        
        // Show loading
        $loading.show();
        $postsContainer.hide();
        
        // Get current filters
        const filters = getCurrentFilters($container);
        
        // Make AJAX request
        $.ajax({
            url: ff_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'ff_filter_posts',
                nonce: ff_ajax.nonce,
                instance_id: instanceId,
                filters: filters,
                page: page
            },
            timeout: 30000,
            success: function(response) {
                if (response.success) {
                    // Update posts
                    $postsContainer.html(response.data.posts_html);
                    
                    // Update pagination
                    $pagination.html(response.data.pagination_html);
                    
                    // Show posts with animation
                    $loading.hide();
                    $postsContainer.show();
                    
                    // Add animation class
                    $postsContainer.addClass('ff-fade-in');
                    setTimeout(() => {
                        $postsContainer.removeClass('ff-fade-in');
                    }, 500);
                    
                    // Scroll to top of results
                    $postsContainer[0].scrollIntoView({ 
                        behavior: 'smooth', 
                        block: 'start' 
                    });
                } else {
                    showError($container, response.data || ff_ajax.strings.error);
                }
            },
            error: function(xhr, status, error) {
                showError($container, ff_ajax.strings.error);
            },
            complete: function() {
                $loading.hide();
            }
        });
    }
    
    /**
     * Get current filter values
     */
    function getCurrentFilters($container) {
        const filters = {};
        
        $container.find('.ff-filter-select, .ff-filter-input').each(function() {
            const $input = $(this);
            const filterType = $input.data('filter');
            const value = $input.val();
            
            if (value && value.trim() !== '') {
                filters[filterType] = value.trim();
            }
        });
        
        return filters;
    }
    
    /**
     * Clear all filters
     */
    function clearFilters($container) {
        $container.find('.ff-filter-select, .ff-filter-input').each(function() {
            $(this).val('');
        });
    }
    
    /**
     * Debounce filter changes
     */
    function debounceFilter(instanceId) {
        clearTimeout(window.ffFilterTimeout);
        window.ffFilterTimeout = setTimeout(() => {
            loadPosts(instanceId, 1);
        }, 300);
    }
    
    /**
     * Show error message
     */
    function showError($container, message) {
        const $postsContainer = $container.find('.ff-posts-container');
        $postsContainer.html(`
            <div class="ff-no-results">
                <h3>Error</h3>
                <p>${message}</p>
            </div>
        `);
    }
    
    /**
     * Initialize filter controls
     */
    function initFilterControls($container) {
        // Add filter change indicators
        $container.find('.ff-filter-select, .ff-filter-input').on('change input', function() {
            const $input = $(this);
            const hasValue = $input.val() && $input.val().trim() !== '';
            
            if (hasValue) {
                $input.addClass('ff-filter-active');
            } else {
                $input.removeClass('ff-filter-active');
            }
        });
        
        // Add keyboard navigation
        $container.find('.ff-filter-select, .ff-filter-input').on('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                const instanceId = $container.data('instance-id');
                loadPosts(instanceId, 1);
            }
        });
    }
    
    /**
     * Initialize post interactions
     */
    function initPostInteractions($container) {
        // Add hover effects
        $container.find('.ff-post-item').hover(
            function() {
                $(this).addClass('ff-post-hover');
            },
            function() {
                $(this).removeClass('ff-post-hover');
            }
        );
        
        // Add click tracking
        $container.find('.ff-post-item a').on('click', function() {
            const $link = $(this);
            const href = $link.attr('href');
            
            // Track click for analytics
            trackPostClick(href);
        });
    }
    
    /**
     * Track post click
     */
    function trackPostClick(href) {
        // This could be extended to track clicks for analytics
        console.log('Post clicked:', href);
    }
    
    /**
     * Initialize pagination
     */
    function initPagination($container) {
        $container.on('click', '.ff-pagination-btn', function(e) {
            e.preventDefault();
            
            const $btn = $(this);
            const page = $btn.data('page');
            const instanceId = $container.data('instance-id');
            
            // Disable button during loading
            $btn.prop('disabled', true);
            
            loadPosts(instanceId, page).always(() => {
                $btn.prop('disabled', false);
            });
        });
    }
    
    /**
     * Initialize responsive behavior
     */
    function initResponsive() {
        // Handle window resize
        $(window).on('resize', debounce(function() {
            $('.ff-filter-container').each(function() {
                const $container = $(this);
                const $controls = $container.find('.ff-filter-controls');
                
                // Adjust filter layout for mobile
                if ($(window).width() < 768) {
                    $controls.addClass('ff-mobile-layout');
                } else {
                    $controls.removeClass('ff-mobile-layout');
                }
            });
        }, 250));
        
        // Initial responsive setup
        $(window).trigger('resize');
    }
    
    /**
     * Initialize accessibility features
     */
    function initAccessibility() {
        // Add ARIA labels
        $('.ff-filter-container').each(function() {
            const $container = $(this);
            const $controls = $container.find('.ff-filter-controls');
            const $results = $container.find('.ff-posts-container');
            
            $controls.attr('role', 'search');
            $controls.attr('aria-label', 'Filter posts');
            $results.attr('role', 'main');
            $results.attr('aria-label', 'Filtered posts');
        });
        
        // Add keyboard navigation
        $('.ff-filter-container').on('keydown', function(e) {
            if (e.key === 'Escape') {
                const $container = $(this);
                clearFilters($container);
                const instanceId = $container.data('instance-id');
                loadPosts(instanceId, 1);
            }
        });
    }
    
    /**
     * Initialize animations
     */
    function initAnimations() {
        // Add intersection observer for scroll animations
        if ('IntersectionObserver' in window) {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('ff-animate-in');
                    }
                });
            }, {
                threshold: 0.1
            });
            
            $('.ff-post-item').each(function() {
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
                        img.classList.remove('ff-lazy');
                        imageObserver.unobserve(img);
                    }
                });
            });
            
            $('.ff-post-item img[data-src]').each(function() {
                imageObserver.observe(this);
            });
        }
    }
    
    /**
     * Initialize all features
     */
    function initAllFeatures() {
        $('.ff-filter-container').each(function() {
            const $container = $(this);
            initFilterControls($container);
            initPostInteractions($container);
            initPagination($container);
        });
        
        initResponsive();
        initAccessibility();
        initAnimations();
        initPerformance();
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
    initAllFeatures();
    
    // Re-initialize on AJAX events
    $(document).on('updated_cart_totals', function() {
        initAllFeatures();
    });
    
    // Handle dynamic content loading
    $(document).on('DOMNodeInserted', '.ff-filter-container', function() {
        initFilterInstance($(this));
    });
});
