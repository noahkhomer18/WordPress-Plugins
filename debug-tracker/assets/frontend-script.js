/**
 * Debug Tracker Frontend JavaScript
 */

jQuery(document).ready(function($) {
    
    // Initialize error tracking
    initErrorTracking();
    
    // Initialize performance tracking
    initPerformanceTracking();
    
    // Initialize user interaction tracking
    initUserInteractionTracking();
    
    /**
     * Initialize error tracking
     */
    function initErrorTracking() {
        // Track JavaScript errors
        window.addEventListener('error', function(event) {
            trackError({
                message: event.message,
                filename: event.filename,
                lineno: event.lineno,
                colno: event.colno,
                stack: event.error ? event.error.stack : '',
                url: window.location.href,
                user_agent: navigator.userAgent
            });
        });
        
        // Track unhandled promise rejections
        window.addEventListener('unhandledrejection', function(event) {
            trackError({
                message: event.reason ? event.reason.toString() : 'Unhandled Promise Rejection',
                filename: 'Promise',
                lineno: 0,
                colno: 0,
                stack: event.reason ? event.reason.stack : '',
                url: window.location.href,
                user_agent: navigator.userAgent
            });
        });
    }
    
    /**
     * Initialize performance tracking
     */
    function initPerformanceTracking() {
        // Track page load performance
        if (window.performance && window.performance.timing) {
            $(window).on('load', function() {
                const timing = window.performance.timing;
                const loadTime = timing.loadEventEnd - timing.navigationStart;
                
                trackPerformance({
                    load_time: loadTime,
                    dom_ready: timing.domContentLoadedEventEnd - timing.navigationStart,
                    first_paint: timing.responseStart - timing.navigationStart,
                    dom_interactive: timing.domInteractive - timing.navigationStart
                });
            });
        }
        
        // Track resource loading performance
        if (window.performance && window.performance.getEntriesByType) {
            $(window).on('load', function() {
                const resources = window.performance.getEntriesByType('resource');
                const slowResources = resources.filter(resource => resource.duration > 1000);
                
                if (slowResources.length > 0) {
                    trackPerformance({
                        slow_resources: slowResources.map(resource => ({
                            name: resource.name,
                            duration: resource.duration,
                            size: resource.transferSize
                        }))
                    });
                }
            });
        }
    }
    
    /**
     * Initialize user interaction tracking
     */
    function initUserInteractionTracking() {
        // Track clicks on important elements
        $('a, button, input[type="submit"], .wp-block-button').on('click', function(e) {
            const $element = $(this);
            const elementType = this.tagName.toLowerCase();
            const elementText = $element.text().trim() || $element.attr('title') || $element.attr('alt') || '';
            const elementHref = $element.attr('href') || '';
            
            trackUserAction('click', {
                element_type: elementType,
                element_text: elementText,
                element_href: elementHref,
                element_class: $element.attr('class') || '',
                element_id: $element.attr('id') || '',
                page_url: window.location.href
            });
        });
        
        // Track form submissions
        $('form').on('submit', function(e) {
            const $form = $(this);
            const formAction = $form.attr('action') || '';
            const formMethod = $form.attr('method') || 'GET';
            const formId = $form.attr('id') || '';
            const formClass = $form.attr('class') || '';
            
            trackUserAction('form_submit', {
                form_action: formAction,
                form_method: formMethod,
                form_id: formId,
                form_class: formClass,
                page_url: window.location.href
            });
        });
        
        // Track input changes on important fields
        $('input[type="text"], input[type="email"], input[type="password"], textarea').on('blur', function() {
            const $input = $(this);
            const inputName = $input.attr('name') || '';
            const inputId = $input.attr('id') || '';
            const inputType = $input.attr('type') || 'text';
            const hasValue = $input.val().length > 0;
            
            trackUserAction('input_blur', {
                input_name: inputName,
                input_id: inputId,
                input_type: inputType,
                has_value: hasValue,
                page_url: window.location.href
            });
        });
        
        // Track page visibility changes
        document.addEventListener('visibilitychange', function() {
            if (document.hidden) {
                trackUserAction('page_hidden', {
                    page_url: window.location.href,
                    timestamp: new Date().toISOString()
                });
            } else {
                trackUserAction('page_visible', {
                    page_url: window.location.href,
                    timestamp: new Date().toISOString()
                });
            }
        });
        
        // Track page unload
        $(window).on('beforeunload', function() {
            trackUserAction('page_unload', {
                page_url: window.location.href,
                timestamp: new Date().toISOString()
            });
        });
    }
    
    /**
     * Track error
     */
    function trackError(errorData) {
        if (!dt_tracker.tracking_level || dt_tracker.tracking_level === 'low') {
            return;
        }
        
        $.ajax({
            url: dt_tracker.ajax_url,
            type: 'POST',
            data: {
                action: 'dt_track_error',
                nonce: dt_tracker.nonce,
                ...errorData
            },
            error: function() {
                // Silently fail to avoid infinite loops
            }
        });
    }
    
    /**
     * Track performance
     */
    function trackPerformance(performanceData) {
        if (!dt_tracker.tracking_level || dt_tracker.tracking_level === 'low') {
            return;
        }
        
        $.ajax({
            url: dt_tracker.ajax_url,
            type: 'POST',
            data: {
                action: 'dt_track_performance',
                nonce: dt_tracker.nonce,
                ...performanceData
            },
            error: function() {
                // Silently fail to avoid infinite loops
            }
        });
    }
    
    /**
     * Track user action
     */
    function trackUserAction(actionType, actionData) {
        if (!dt_tracker.tracking_level || dt_tracker.tracking_level === 'low') {
            return;
        }
        
        $.ajax({
            url: dt_tracker.ajax_url,
            type: 'POST',
            data: {
                action: 'dt_track_user_action',
                nonce: dt_tracker.nonce,
                action_type: actionType,
                action_data: actionData
            },
            error: function() {
                // Silently fail to avoid infinite loops
            }
        });
    }
    
    /**
     * Track page view
     */
    function trackPageView() {
        if (!dt_tracker.tracking_level || dt_tracker.tracking_level === 'low') {
            return;
        }
        
        $.ajax({
            url: dt_tracker.ajax_url,
            type: 'POST',
            data: {
                action: 'dt_track_page_view',
                nonce: dt_tracker.nonce,
                page_url: window.location.href,
                page_title: document.title,
                referrer: document.referrer,
                viewport_width: window.innerWidth,
                viewport_height: window.innerHeight,
                user_agent: navigator.userAgent
            },
            error: function() {
                // Silently fail to avoid infinite loops
            }
        });
    }
    
    /**
     * Track scroll depth
     */
    function trackScrollDepth() {
        let maxScrollDepth = 0;
        let scrollCheckpoints = [25, 50, 75, 90, 100];
        let reachedCheckpoints = [];
        
        $(window).on('scroll', function() {
            const scrollTop = $(window).scrollTop();
            const documentHeight = $(document).height();
            const windowHeight = $(window).height();
            const scrollDepth = Math.round((scrollTop / (documentHeight - windowHeight)) * 100);
            
            if (scrollDepth > maxScrollDepth) {
                maxScrollDepth = scrollDepth;
                
                // Check if we've reached any new checkpoints
                scrollCheckpoints.forEach(checkpoint => {
                    if (scrollDepth >= checkpoint && !reachedCheckpoints.includes(checkpoint)) {
                        reachedCheckpoints.push(checkpoint);
                        trackUserAction('scroll_depth', {
                            depth: checkpoint,
                            page_url: window.location.href
                        });
                    }
                });
            }
        });
    }
    
    /**
     * Track time on page
     */
    function trackTimeOnPage() {
        const startTime = Date.now();
        
        $(window).on('beforeunload', function() {
            const timeOnPage = Date.now() - startTime;
            
            trackUserAction('time_on_page', {
                time_on_page: timeOnPage,
                page_url: window.location.href
            });
        });
    }
    
    /**
     * Track focus events
     */
    function trackFocusEvents() {
        $(window).on('focus', function() {
            trackUserAction('window_focus', {
                page_url: window.location.href,
                timestamp: new Date().toISOString()
            });
        });
        
        $(window).on('blur', function() {
            trackUserAction('window_blur', {
                page_url: window.location.href,
                timestamp: new Date().toISOString()
            });
        });
    }
    
    /**
     * Track AJAX requests
     */
    function trackAjaxRequests() {
        // Override jQuery AJAX to track requests
        const originalAjax = $.ajax;
        
        $.ajax = function(options) {
            const startTime = Date.now();
            
            return originalAjax.call(this, options).done(function(data, textStatus, jqXHR) {
                const duration = Date.now() - startTime;
                
                trackUserAction('ajax_request', {
                    url: options.url,
                    method: options.type || 'GET',
                    duration: duration,
                    status: jqXHR.status,
                    page_url: window.location.href
                });
            }).fail(function(jqXHR, textStatus, errorThrown) {
                const duration = Date.now() - startTime;
                
                trackUserAction('ajax_error', {
                    url: options.url,
                    method: options.type || 'GET',
                    duration: duration,
                    status: jqXHR.status,
                    error: errorThrown,
                    page_url: window.location.href
                });
            });
        };
    }
    
    // Initialize additional tracking
    trackPageView();
    trackScrollDepth();
    trackTimeOnPage();
    trackFocusEvents();
    trackAjaxRequests();
    
    // Track page changes for single-page applications
    if (window.history && window.history.pushState) {
        const originalPushState = history.pushState;
        const originalReplaceState = history.replaceState;
        
        history.pushState = function() {
            originalPushState.apply(history, arguments);
            trackPageView();
        };
        
        history.replaceState = function() {
            originalReplaceState.apply(history, arguments);
            trackPageView();
        };
        
        window.addEventListener('popstate', function() {
            trackPageView();
        });
    }
});
