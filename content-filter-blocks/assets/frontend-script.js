jQuery(document).ready(function($) {
    'use strict';
    
    let currentFilters = {};
    let currentPage = 1;
    let isLoading = false;
    
    // Initialize content filters
    initContentFilters();
    
    function initContentFilters() {
        bindFilterEvents();
        bindPaginationEvents();
        loadInitialPosts();
    }
    
    function bindFilterEvents() {
        // Filter form submission
        $(document).on('submit', '.cfb-filter-form', function(e) {
            e.preventDefault();
            applyFilters();
        });
        
        // Reset button
        $(document).on('click', '.cfb-reset-btn', function() {
            resetFilters();
        });
        
        // Real-time filtering on change
        $(document).on('change', '.cfb-filter-form input, .cfb-filter-form select', function() {
            if ($(this).closest('.cfb-filter-form').data('realtime') === true) {
                applyFilters();
            }
        });
        
        // Search input with debounce
        let searchTimeout;
        $(document).on('input', '.cfb-filter-form input[name="search"]', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(function() {
                applyFilters();
            }, 500);
        });
    }
    
    function bindPaginationEvents() {
        $(document).on('click', '.cfb-page-btn', function(e) {
            e.preventDefault();
            const page = parseInt($(this).data('page'));
            if (page && page !== currentPage) {
                currentPage = page;
                applyFilters();
            }
        });
    }
    
    function applyFilters() {
        if (isLoading) return;
        
        const $form = $('.cfb-filter-form');
        const $container = $('.cfb-posts-container');
        
        if ($container.length === 0) {
            console.warn('No posts container found');
            return;
        }
        
        // Collect filter data
        currentFilters = {
            post_type: $container.data('post-type') || 'post',
            posts_per_page: $container.data('posts-per-page') || 10,
            paged: currentPage,
            search: $form.find('input[name="search"]').val(),
            orderby: $form.find('select[name="orderby"]').val() || 'date',
            order: $form.find('select[name="order"]').val() || 'DESC',
            date_from: $form.find('input[name="date_from"]').val(),
            date_to: $form.find('input[name="date_to"]').val()
        };
        
        // Collect taxonomy filters
        currentFilters.taxonomies = {};
        $form.find('select[name^="taxonomies"]').each(function() {
            const $select = $(this);
            const taxonomy = $select.attr('name').match(/\[([^\]]+)\]/)[1];
            const value = $select.val();
            if (value) {
                currentFilters.taxonomies[taxonomy] = value;
            }
        });
        
        // Show loading state
        showLoadingState($container);
        
        // Make AJAX request
        $.ajax({
            url: cfb_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'cfb_filter_posts',
                nonce: cfb_ajax.nonce,
                ...currentFilters
            },
            success: function(response) {
                if (response.success) {
                    renderPosts($container, response.posts);
                    renderPagination($container, response.pagination);
                    updateResultsCount($container, response.total);
                } else {
                    showError($container, 'Failed to load posts');
                }
            },
            error: function() {
                showError($container, 'Error loading posts. Please try again.');
            },
            complete: function() {
                hideLoadingState($container);
                isLoading = false;
            }
        });
    }
    
    function loadInitialPosts() {
        const $container = $('.cfb-posts-container');
        if ($container.length > 0) {
            applyFilters();
        }
    }
    
    function renderPosts($container, posts) {
        const $content = $container.find('.cfb-posts-content');
        const template = $container.data('template') || 'default';
        
        if (posts.length === 0) {
            $content.html(renderNoResults());
            return;
        }
        
        let html = '';
        posts.forEach(function(post) {
            html += renderPostItem(post, template);
        });
        
        $content.html(html);
        $content.addClass('cfb-fade-in');
        
        // Remove animation class after animation completes
        setTimeout(function() {
            $content.removeClass('cfb-fade-in');
        }, 300);
    }
    
    function renderPostItem(post, template) {
        const thumbnail = post.thumbnail ? `<img src="${post.thumbnail}" alt="${post.title}" class="cfb-post-thumbnail">` : '';
        const categories = post.categories ? post.categories.map(cat => `<span class="cfb-post-category">${cat}</span>`).join('') : '';
        const tags = post.tags ? post.tags.map(tag => `<span class="cfb-post-tag">${tag}</span>`).join('') : '';
        
        return `
            <article class="cfb-post-item">
                ${thumbnail}
                <div class="cfb-post-content">
                    <h3 class="cfb-post-title">
                        <a href="${post.permalink}">${post.title}</a>
                    </h3>
                    <div class="cfb-post-meta">
                        <span><i class="dashicons dashicons-calendar"></i> ${post.date}</span>
                        <span><i class="dashicons dashicons-admin-users"></i> ${post.author}</span>
                    </div>
                    <div class="cfb-post-excerpt">${post.excerpt}</div>
                    ${categories ? `<div class="cfb-post-categories">${categories}</div>` : ''}
                    ${tags ? `<div class="cfb-post-tags">${tags}</div>` : ''}
                    <a href="${post.permalink}" class="cfb-post-read-more">Read More</a>
                </div>
            </article>
        `;
    }
    
    function renderPagination($container, pagination) {
        const $pagination = $container.find('.cfb-pagination');
        $pagination.html(pagination);
    }
    
    function renderNoResults() {
        return `
            <div class="cfb-no-results">
                <h3>No posts found</h3>
                <p>Try adjusting your filters or search terms.</p>
                <button class="cfb-reset-btn">Reset Filters</button>
            </div>
        `;
    }
    
    function showLoadingState($container) {
        isLoading = true;
        $container.addClass('cfb-loading');
        $container.find('.cfb-posts-loading').show();
    }
    
    function hideLoadingState($container) {
        $container.removeClass('cfb-loading');
        $container.find('.cfb-posts-loading').hide();
    }
    
    function showError($container, message) {
        const $content = $container.find('.cfb-posts-content');
        $content.html(`
            <div class="cfb-error">
                <strong>Error:</strong> ${message}
            </div>
        `);
    }
    
    function updateResultsCount($container, total) {
        // Update results count if element exists
        const $count = $container.find('.cfb-results-count');
        if ($count.length > 0) {
            $count.text(`${total} result${total !== 1 ? 's' : ''} found`);
        }
    }
    
    function resetFilters() {
        const $form = $('.cfb-filter-form');
        
        // Reset form fields
        $form[0].reset();
        
        // Reset pagination
        currentPage = 1;
        
        // Clear filters
        currentFilters = {};
        
        // Reload posts
        applyFilters();
    }
    
    // Public API for external integration
    window.CFB = {
        applyFilters: function(filters) {
            currentFilters = Object.assign(currentFilters, filters);
            applyFilters();
        },
        
        resetFilters: function() {
            resetFilters();
        },
        
        getCurrentFilters: function() {
            return Object.assign({}, currentFilters);
        },
        
        setPage: function(page) {
            currentPage = page;
            applyFilters();
        },
        
        getCurrentPage: function() {
            return currentPage;
        }
    };
    
    // Auto-initialize filters on page load
    $(document).ready(function() {
        // Check if we have filter forms on the page
        if ($('.cfb-filter-form').length > 0) {
            // Load initial posts if container exists
            if ($('.cfb-posts-container').length > 0) {
                loadInitialPosts();
            }
        }
    });
    
    // Handle browser back/forward buttons
    $(window).on('popstate', function(e) {
        if (e.originalEvent.state && e.originalEvent.state.filters) {
            currentFilters = e.originalEvent.state.filters;
            currentPage = e.originalEvent.state.page || 1;
            applyFilters();
        }
    });
    
    // Update URL with current filters (optional)
    function updateURL() {
        if (history.pushState) {
            const url = new URL(window.location);
            Object.keys(currentFilters).forEach(key => {
                if (currentFilters[key]) {
                    url.searchParams.set(key, currentFilters[key]);
                }
            });
            url.searchParams.set('page', currentPage);
            
            history.pushState({
                filters: currentFilters,
                page: currentPage
            }, '', url);
        }
    }
    
    // Call updateURL after successful filter application
    $(document).on('cfb:postsLoaded', function() {
        updateURL();
    });
    
    // Trigger custom event after posts are loaded
    function triggerPostsLoaded() {
        $(document).trigger('cfb:postsLoaded');
    }
    
    // Modify the success callback to trigger the event
    const originalApplyFilters = applyFilters;
    applyFilters = function() {
        originalApplyFilters.call(this);
        // The event will be triggered in the AJAX success callback
    };
});
