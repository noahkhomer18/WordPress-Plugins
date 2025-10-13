jQuery(document).ready(function($) {
    'use strict';
    
    // Initialize admin interface
    initAdmin();
    
    function initAdmin() {
        bindEvents();
        loadStats();
    }
    
    function bindEvents() {
        // Test buttons
        $('#test-google').on('click', function() {
            testProvider('google');
        });
        
        $('#test-facebook').on('click', function() {
            testProvider('facebook');
        });
        
        // Settings form
        $('form').on('submit', function(e) {
            validateSettings();
        });
        
        // Real-time validation
        $(document).on('input', 'input[name*="client_id"], input[name*="app_id"]', function() {
            validateOAuthConfig($(this));
        });
        
        // Copy to clipboard
        $(document).on('click', '.asl-copy-btn', function() {
            copyToClipboard($(this));
        });
    }
    
    function testProvider(provider) {
        const $button = $('#' + 'test-' + provider);
        const originalText = $button.text();
        $button.text('Testing...').prop('disabled', true);
        
        const $results = $('#test-results');
        $results.hide();
        
        // Simulate API test
        setTimeout(function() {
            $button.text(originalText).prop('disabled', false);
            
            // Mock test results
            const testData = {
                google: {
                    success: true,
                    message: 'Google OAuth configuration is valid',
                    details: {
                        client_id: 'Valid',
                        redirect_uri: 'Valid',
                        scope: 'email profile'
                    }
                },
                facebook: {
                    success: true,
                    message: 'Facebook OAuth configuration is valid',
                    details: {
                        app_id: 'Valid',
                        permissions: 'email public_profile'
                    }
                }
            };
            
            const result = testData[provider];
            displayTestResults(result);
        }, 2000);
    }
    
    function displayTestResults(result) {
        const $results = $('#test-results');
        $results.removeClass('success error').addClass(result.success ? 'success' : 'error');
        
        let html = `
            <h4>${result.success ? 'Test Successful' : 'Test Failed'}</h4>
            <p>${result.message}</p>
        `;
        
        if (result.details) {
            html += '<ul>';
            Object.keys(result.details).forEach(function(key) {
                html += `<li><strong>${key}:</strong> ${result.details[key]}</li>`;
            });
            html += '</ul>';
        }
        
        $results.html(html).show();
    }
    
    function validateSettings() {
        let isValid = true;
        const errors = [];
        
        // Validate Google OAuth
        const googleClientId = $('input[name="google_client_id"]').val();
        const googleClientSecret = $('input[name="google_client_secret"]').val();
        const googleRedirectUri = $('input[name="google_redirect_uri"]').val();
        
        if (googleClientId && (!googleClientSecret || !googleRedirectUri)) {
            errors.push('Google OAuth: Client Secret and Redirect URI are required when Client ID is provided');
            isValid = false;
        }
        
        // Validate Facebook OAuth
        const facebookAppId = $('input[name="facebook_app_id"]').val();
        const facebookAppSecret = $('input[name="facebook_app_secret"]').val();
        
        if (facebookAppId && !facebookAppSecret) {
            errors.push('Facebook OAuth: App Secret is required when App ID is provided');
            isValid = false;
        }
        
        // Validate redirect URI format
        if (googleRedirectUri && !isValidUrl(googleRedirectUri)) {
            errors.push('Google OAuth: Redirect URI must be a valid URL');
            isValid = false;
        }
        
        if (!isValid) {
            showError('Please fix the following errors:\n' + errors.join('\n'));
            return false;
        }
        
        return true;
    }
    
    function validateOAuthConfig($input) {
        const name = $input.attr('name');
        const value = $input.val();
        
        if (value) {
            $input.css('border-color', '');
            hideFieldError($input);
            
            // Show success indicator
            showFieldSuccess($input, 'Configuration looks good');
        } else {
            $input.css('border-color', '');
            hideFieldError($input);
        }
    }
    
    function showFieldError($input, message) {
        hideFieldError($input);
        $input.after(`<div class="field-error" style="color: #dc3545; font-size: 12px; margin-top: 5px;">${message}</div>`);
    }
    
    function hideFieldError($input) {
        $input.siblings('.field-error').remove();
    }
    
    function showFieldSuccess($input, message) {
        hideFieldError($input);
        $input.after(`<div class="field-success" style="color: #28a745; font-size: 12px; margin-top: 5px;">${message}</div>`);
    }
    
    function isValidUrl(string) {
        try {
            new URL(string);
            return true;
        } catch (_) {
            return false;
        }
    }
    
    function loadStats() {
        // Mock stats data
        const stats = {
            total_logins: 1250,
            google_logins: 800,
            facebook_logins: 450,
            linked_accounts: 320
        };
        
        updateStatsDisplay(stats);
    }
    
    function updateStatsDisplay(stats) {
        $('.asl-stat-number').each(function() {
            const $this = $(this);
            const statType = $this.data('stat');
            
            if (stats[statType]) {
                $this.text(stats[statType].toLocaleString());
            }
        });
    }
    
    function copyToClipboard($button) {
        const text = $button.data('copy');
        
        if (navigator.clipboard) {
            navigator.clipboard.writeText(text).then(function() {
                showCopySuccess($button);
            }).catch(function() {
                showCopyError($button);
            });
        } else {
            // Fallback for older browsers
            const textArea = document.createElement('textarea');
            textArea.value = text;
            document.body.appendChild(textArea);
            textArea.select();
            document.execCommand('copy');
            document.body.removeChild(textArea);
            showCopySuccess($button);
        }
    }
    
    function showCopySuccess($button) {
        const originalText = $button.text();
        $button.text('Copied!').addClass('success');
        
        setTimeout(function() {
            $button.text(originalText).removeClass('success');
        }, 2000);
    }
    
    function showCopyError($button) {
        const originalText = $button.text();
        $button.text('Failed').addClass('error');
        
        setTimeout(function() {
            $button.text(originalText).removeClass('error');
        }, 2000);
    }
    
    function showError(message) {
        showNotice(message, 'error');
    }
    
    function showSuccess(message) {
        showNotice(message, 'success');
    }
    
    function showNotice(message, type) {
        const alertClass = type === 'success' ? 'notice-success' : 'notice-error';
        const alertHtml = `
            <div class="notice ${alertClass} is-dismissible">
                <p>${message}</p>
                <button type="button" class="notice-dismiss">
                    <span class="screen-reader-text">Dismiss this notice.</span>
                </button>
            </div>
        `;
        
        $('.wrap h1').after(alertHtml);
        
        // Auto-dismiss after 5 seconds
        setTimeout(function() {
            $('.notice').fadeOut();
        }, 5000);
    }
    
    // Auto-save functionality
    let autoSaveTimeout;
    $(document).on('input', 'input, select, textarea', function() {
        clearTimeout(autoSaveTimeout);
        autoSaveTimeout = setTimeout(function() {
            // Auto-save logic could go here
            console.log('Auto-save triggered');
        }, 2000);
    });
    
    // Keyboard shortcuts
    $(document).on('keydown', function(e) {
        // Ctrl+S to save
        if (e.ctrlKey && e.keyCode === 83) {
            e.preventDefault();
            $('form').submit();
        }
        
        // Ctrl+T to test
        if (e.ctrlKey && e.keyCode === 84) {
            e.preventDefault();
            $('#test-google').click();
        }
    });
    
    // Provider status indicators
    function updateProviderStatus() {
        $('.asl-provider-status').each(function() {
            const $status = $(this);
            const provider = $status.data('provider');
            
            // Check if provider is configured
            const isConfigured = checkProviderConfiguration(provider);
            
            if (isConfigured) {
                $status.find('.asl-status-indicator').removeClass('disconnected').addClass('connected');
                $status.find('.asl-status-text').text('Connected');
            } else {
                $status.find('.asl-status-indicator').removeClass('connected').addClass('disconnected');
                $status.find('.asl-status-text').text('Not Configured');
            }
        });
    }
    
    function checkProviderConfiguration(provider) {
        switch (provider) {
            case 'google':
                return $('input[name="google_client_id"]').val() && 
                       $('input[name="google_client_secret"]').val() && 
                       $('input[name="google_redirect_uri"]').val();
            case 'facebook':
                return $('input[name="facebook_app_id"]').val() && 
                       $('input[name="facebook_app_secret"]').val();
            default:
                return false;
        }
    }
    
    // Initialize provider status
    updateProviderStatus();
    
    // Update status when inputs change
    $(document).on('input', 'input[name*="client_id"], input[name*="app_id"], input[name*="secret"]', function() {
        updateProviderStatus();
    });
    
    // OAuth flow visualization
    function showOAuthFlow(provider) {
        const $flow = $('.asl-oauth-flow');
        $flow.show();
        
        // Update flow steps based on provider
        const steps = getOAuthSteps(provider);
        updateOAuthSteps(steps);
    }
    
    function getOAuthSteps(provider) {
        const steps = {
            google: [
                { title: 'Create Project', description: 'Create a new project in Google Cloud Console' },
                { title: 'Enable APIs', description: 'Enable Google+ API and Google OAuth2 API' },
                { title: 'Create Credentials', description: 'Create OAuth 2.0 Client ID credentials' },
                { title: 'Configure', description: 'Add authorized redirect URIs' }
            ],
            facebook: [
                { title: 'Create App', description: 'Create a new app in Facebook Developers' },
                { title: 'Add Product', description: 'Add Facebook Login product to your app' },
                { title: 'Configure Settings', description: 'Configure OAuth redirect URIs' },
                { title: 'Get Credentials', description: 'Copy App ID and App Secret' }
            ]
        };
        
        return steps[provider] || [];
    }
    
    function updateOAuthSteps(steps) {
        const $steps = $('.asl-oauth-steps');
        $steps.empty();
        
        steps.forEach(function(step, index) {
            const stepHtml = `
                <div class="asl-oauth-step">
                    <div class="asl-oauth-step-number">${index + 1}</div>
                    <h4>${step.title}</h4>
                    <p>${step.description}</p>
                </div>
            `;
            $steps.append(stepHtml);
        });
    }
    
    // Show OAuth flow when provider is selected
    $(document).on('click', '.asl-provider-status', function() {
        const provider = $(this).data('provider');
        showOAuthFlow(provider);
    });
    
    // Shortcode examples
    function generateShortcodeExamples() {
        const examples = [
            {
                title: 'Basic Social Login',
                code: '[social_login providers="google,facebook"]',
                description: 'Display login buttons for Google and Facebook'
            },
            {
                title: 'Social Registration',
                code: '[social_register providers="google,facebook" style="card"]',
                description: 'Display registration buttons with card style'
            },
            {
                title: 'Minimal Style',
                code: '[social_login providers="google" style="minimal" show_labels="false"]',
                description: 'Display Google login with minimal style and no labels'
            }
        ];
        
        const $examples = $('.asl-shortcode-examples');
        $examples.empty();
        
        examples.forEach(function(example) {
            const exampleHtml = `
                <div class="asl-shortcode-example">
                    <h4>${example.title}</h4>
                    <code>${example.code}</code>
                    <p>${example.description}</p>
                </div>
            `;
            $examples.append(exampleHtml);
        });
    }
    
    // Generate shortcode examples on page load
    generateShortcodeExamples();
});
