/* WooCommerce Backend Optimizer Lazy Loading JavaScript */

jQuery(document).ready(function($) {
    
    var lazyLoadThreshold = wcbo_lazy.threshold || 100;
    var loadedMeta = {};
    
    // Lazy load meta data for large lists
    function initLazyLoading() {
        $('.wcbo-lazy-meta').each(function() {
            var $element = $(this);
            var postId = $element.data('post-id');
            var metaKey = $element.data('meta-key');
            
            if (postId && metaKey && !loadedMeta[postId + '_' + metaKey]) {
                loadMetaData(postId, metaKey, $element);
            }
        });
    }
    
    // Load meta data via AJAX
    function loadMetaData(postId, metaKey, $element) {
        var cacheKey = postId + '_' + metaKey;
        
        if (loadedMeta[cacheKey]) {
            return;
        }
        
        $element.addClass('wcbo-loading');
        
        $.ajax({
            url: wcbo_lazy.ajax_url,
            type: 'POST',
            data: {
                action: 'wcbo_load_meta',
                post_id: postId,
                meta_key: metaKey,
                nonce: wcbo_lazy.nonce
            },
            success: function(response) {
                if (response.success) {
                    $element.html(response.data.meta_value);
                    loadedMeta[cacheKey] = true;
                } else {
                    $element.html('<span class="wcbo-error">Error loading data</span>');
                }
            },
            error: function() {
                $element.html('<span class="wcbo-error">Request failed</span>');
            },
            complete: function() {
                $element.removeClass('wcbo-loading');
            }
        });
    }
    
    // Intersection Observer for lazy loading
    if ('IntersectionObserver' in window) {
        var observer = new IntersectionObserver(function(entries) {
            entries.forEach(function(entry) {
                if (entry.isIntersecting) {
                    var $element = $(entry.target);
                    var postId = $element.data('post-id');
                    var metaKey = $element.data('meta-key');
                    
                    if (postId && metaKey) {
                        loadMetaData(postId, metaKey, $element);
                        observer.unobserve(entry.target);
                    }
                }
            });
        }, {
            threshold: 0.1
        });
        
        // Observe elements for lazy loading
        $('.wcbo-lazy-meta').each(function() {
            observer.observe(this);
        });
    } else {
        // Fallback for older browsers
        initLazyLoading();
    }
    
    // Lazy load images
    function lazyLoadImages() {
        $('img[data-src]').each(function() {
            var $img = $(this);
            var src = $img.data('src');
            
            if (src) {
                $img.attr('src', src).removeAttr('data-src');
            }
        });
    }
    
    // Load images when they come into view
    if ('IntersectionObserver' in window) {
        var imageObserver = new IntersectionObserver(function(entries) {
            entries.forEach(function(entry) {
                if (entry.isIntersecting) {
                    var $img = $(entry.target);
                    var src = $img.data('src');
                    
                    if (src) {
                        $img.attr('src', src).removeAttr('data-src');
                        imageObserver.unobserve(entry.target);
                    }
                }
            });
        });
        
        $('img[data-src]').each(function() {
            imageObserver.observe(this);
        });
    } else {
        // Fallback: load all images immediately
        lazyLoadImages();
    }
    
    // Lazy load WooCommerce product data
    function lazyLoadProductData() {
        $('.wcbo-lazy-product').each(function() {
            var $element = $(this);
            var productId = $element.data('product-id');
            var dataType = $element.data('data-type');
            
            if (productId && dataType && !$element.hasClass('wcbo-loaded')) {
                loadProductData(productId, dataType, $element);
            }
        });
    }
    
    // Load product data via AJAX
    function loadProductData(productId, dataType, $element) {
        $element.addClass('wcbo-loading');
        
        $.ajax({
            url: wcbo_lazy.ajax_url,
            type: 'POST',
            data: {
                action: 'wcbo_load_product_data',
                product_id: productId,
                data_type: dataType,
                nonce: wcbo_lazy.nonce
            },
            success: function(response) {
                if (response.success) {
                    $element.html(response.data.content);
                    $element.addClass('wcbo-loaded');
                } else {
                    $element.html('<span class="wcbo-error">Error loading product data</span>');
                }
            },
            error: function() {
                $element.html('<span class="wcbo-error">Request failed</span>');
            },
            complete: function() {
                $element.removeClass('wcbo-loading');
            }
        });
    }
    
    // Initialize lazy loading for product data
    lazyLoadProductData();
    
    // Add loading styles
    $('<style>')
        .prop('type', 'text/css')
        .html(`
            .wcbo-loading {
                position: relative;
                color: transparent;
            }
            
            .wcbo-loading:after {
                content: '';
                position: absolute;
                top: 50%;
                left: 50%;
                width: 20px;
                height: 20px;
                margin: -10px 0 0 -10px;
                border: 2px solid #f3f3f3;
                border-top: 2px solid #0073aa;
                border-radius: 50%;
                animation: wcbo-spin 1s linear infinite;
            }
            
            @keyframes wcbo-spin {
                0% { transform: rotate(0deg); }
                100% { transform: rotate(360deg); }
            }
            
            .wcbo-error {
                color: #dc3545;
                font-style: italic;
            }
            
            .wcbo-lazy-meta,
            .wcbo-lazy-product {
                min-height: 20px;
            }
        `)
        .appendTo('head');
});

