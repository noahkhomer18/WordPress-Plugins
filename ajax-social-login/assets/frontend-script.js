jQuery(document).ready(function($) {
    'use strict';
    
    // Initialize social login
    initSocialLogin();
    
    function initSocialLogin() {
        bindEvents();
        loadProviders();
    }
    
    function bindEvents() {
        // Social login buttons
        $(document).on('click', '.asl-provider-btn', function(e) {
            e.preventDefault();
            const $btn = $(this);
            const provider = $btn.data('provider');
            const action = $btn.data('action') || 'login';
            
            if (action === 'login') {
                handleSocialLogin(provider, $btn);
            } else if (action === 'register') {
                handleSocialRegister(provider, $btn);
            }
        });
        
        // Unlink account buttons
        $(document).on('click', '.asl-unlink-btn', function(e) {
            e.preventDefault();
            const $btn = $(this);
            const provider = $btn.data('provider');
            unlinkAccount(provider, $btn);
        });
    }
    
    function loadProviders() {
        $.ajax({
            url: asl_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'asl_get_providers',
                nonce: asl_ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    updateProviderButtons(response.data);
                }
            },
            error: function() {
                console.error('Failed to load providers');
            }
        });
    }
    
    function updateProviderButtons(providers) {
        $('.asl-provider-btn').each(function() {
            const $btn = $(this);
            const provider = $btn.data('provider');
            
            if (providers[provider] && !providers[provider].enabled) {
                $btn.prop('disabled', true).addClass('disabled');
                $btn.attr('title', 'This provider is not configured');
            }
        });
    }
    
    function handleSocialLogin(provider, $btn) {
        showLoading($btn);
        
        // Initialize the provider's SDK
        initProviderSDK(provider).then(function() {
            // Authenticate with the provider
            authenticateWithProvider(provider).then(function(authData) {
                // Send to server for processing
                processSocialLogin(provider, authData, $btn);
            }).catch(function(error) {
                hideLoading($btn);
                showError('Authentication failed: ' + error.message);
            });
        }).catch(function(error) {
            hideLoading($btn);
            showError('Failed to initialize ' + provider + ' SDK: ' + error.message);
        });
    }
    
    function handleSocialRegister(provider, $btn) {
        showLoading($btn);
        
        // Initialize the provider's SDK
        initProviderSDK(provider).then(function() {
            // Authenticate with the provider
            authenticateWithProvider(provider).then(function(authData) {
                // Send to server for processing
                processSocialRegister(provider, authData, $btn);
            }).catch(function(error) {
                hideLoading($btn);
                showError('Authentication failed: ' + error.message);
            });
        }).catch(function(error) {
            hideLoading($btn);
            showError('Failed to initialize ' + provider + ' SDK: ' + error.message);
        });
    }
    
    function initProviderSDK(provider) {
        return new Promise(function(resolve, reject) {
            switch (provider) {
                case 'google':
                    initGoogleSDK().then(resolve).catch(reject);
                    break;
                case 'facebook':
                    initFacebookSDK().then(resolve).catch(reject);
                    break;
                default:
                    reject(new Error('Unsupported provider: ' + provider));
            }
        });
    }
    
    function initGoogleSDK() {
        return new Promise(function(resolve, reject) {
            if (typeof gapi !== 'undefined') {
                resolve();
                return;
            }
            
            // Load Google SDK
            const script = document.createElement('script');
            script.src = 'https://apis.google.com/js/api.js';
            script.onload = function() {
                gapi.load('auth2', function() {
                    gapi.auth2.init({
                        client_id: getGoogleClientId()
                    }).then(resolve).catch(reject);
                });
            };
            script.onerror = function() {
                reject(new Error('Failed to load Google SDK'));
            };
            document.head.appendChild(script);
        });
    }
    
    function initFacebookSDK() {
        return new Promise(function(resolve, reject) {
            if (typeof FB !== 'undefined') {
                resolve();
                return;
            }
            
            // Load Facebook SDK
            const script = document.createElement('script');
            script.src = 'https://connect.facebook.net/en_US/sdk.js';
            script.onload = function() {
                FB.init({
                    appId: getFacebookAppId(),
                    cookie: true,
                    xfbml: true,
                    version: 'v18.0'
                });
                resolve();
            };
            script.onerror = function() {
                reject(new Error('Failed to load Facebook SDK'));
            };
            document.head.appendChild(script);
        });
    }
    
    function authenticateWithProvider(provider) {
        return new Promise(function(resolve, reject) {
            switch (provider) {
                case 'google':
                    authenticateWithGoogle().then(resolve).catch(reject);
                    break;
                case 'facebook':
                    authenticateWithFacebook().then(resolve).catch(reject);
                    break;
                default:
                    reject(new Error('Unsupported provider: ' + provider));
            }
        });
    }
    
    function authenticateWithGoogle() {
        return new Promise(function(resolve, reject) {
            const authInstance = gapi.auth2.getAuthInstance();
            authInstance.signIn().then(function(googleUser) {
                const profile = googleUser.getBasicProfile();
                const authResponse = googleUser.getAuthResponse();
                
                resolve({
                    access_token: authResponse.access_token,
                    user_data: {
                        id: profile.getId(),
                        email: profile.getEmail(),
                        name: profile.getName(),
                        first_name: profile.getGivenName(),
                        last_name: profile.getFamilyName(),
                        picture: profile.getImageUrl()
                    }
                });
            }).catch(reject);
        });
    }
    
    function authenticateWithFacebook() {
        return new Promise(function(resolve, reject) {
            FB.login(function(response) {
                if (response.authResponse) {
                    FB.api('/me', { fields: 'id,name,email,first_name,last_name,picture' }, function(userData) {
                        resolve({
                            access_token: response.authResponse.accessToken,
                            user_data: userData
                        });
                    });
                } else {
                    reject(new Error('Facebook login failed'));
                }
            }, { scope: 'email' });
        });
    }
    
    function processSocialLogin(provider, authData, $btn) {
        $.ajax({
            url: asl_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'asl_social_login',
                nonce: asl_ajax.nonce,
                provider: provider,
                access_token: authData.access_token,
                user_data: authData.user_data
            },
            success: function(response) {
                hideLoading($btn);
                
                if (response.success) {
                    showSuccess(response.message);
                    
                    // Redirect after successful login
                    if (response.redirect_url) {
                        window.location.href = response.redirect_url;
                    } else if (asl_ajax.redirect_url) {
                        window.location.href = asl_ajax.redirect_url;
                    } else {
                        window.location.reload();
                    }
                } else {
                    showError(response.message);
                }
            },
            error: function() {
                hideLoading($btn);
                showError('Login failed. Please try again.');
            }
        });
    }
    
    function processSocialRegister(provider, authData, $btn) {
        $.ajax({
            url: asl_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'asl_social_register',
                nonce: asl_ajax.nonce,
                provider: provider,
                access_token: authData.access_token,
                user_data: authData.user_data
            },
            success: function(response) {
                hideLoading($btn);
                
                if (response.success) {
                    showSuccess(response.message);
                    
                    // Redirect after successful registration
                    if (response.redirect_url) {
                        window.location.href = response.redirect_url;
                    } else if (asl_ajax.redirect_url) {
                        window.location.href = asl_ajax.redirect_url;
                    } else {
                        window.location.reload();
                    }
                } else {
                    showError(response.message);
                }
            },
            error: function() {
                hideLoading($btn);
                showError('Registration failed. Please try again.');
            }
        });
    }
    
    function unlinkAccount(provider, $btn) {
        if (!confirm('Are you sure you want to unlink your ' + provider + ' account?')) {
            return;
        }
        
        const $row = $btn.closest('li');
        $row.addClass('loading');
        
        $.ajax({
            url: asl_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'asl_unlink_account',
                nonce: asl_ajax.nonce,
                provider: provider
            },
            success: function(response) {
                $row.removeClass('loading');
                
                if (response.success) {
                    $row.fadeOut(function() {
                        $(this).remove();
                    });
                    showSuccess(response.message);
                } else {
                    showError(response.message);
                }
            },
            error: function() {
                $row.removeClass('loading');
                showError('Failed to unlink account. Please try again.');
            }
        });
    }
    
    function showLoading($btn) {
        $btn.addClass('loading').prop('disabled', true);
        $btn.closest('.asl-social-login, .asl-social-register').find('.asl-loading').show();
    }
    
    function hideLoading($btn) {
        $btn.removeClass('loading').prop('disabled', false);
        $btn.closest('.asl-social-login, .asl-social-register').find('.asl-loading').hide();
    }
    
    function showSuccess(message) {
        showMessage(message, 'success');
    }
    
    function showError(message) {
        showMessage(message, 'error');
    }
    
    function showMessage(message, type) {
        const messageHtml = `
            <div class="asl-message ${type}">
                ${message}
            </div>
        `;
        
        // Remove existing messages
        $('.asl-message').remove();
        
        // Add new message
        $('.asl-social-login, .asl-social-register').after(messageHtml);
        
        // Auto-dismiss after 5 seconds
        setTimeout(function() {
            $('.asl-message').fadeOut();
        }, 5000);
    }
    
    function getGoogleClientId() {
        // This would typically come from the server
        return 'your-google-client-id';
    }
    
    function getFacebookAppId() {
        // This would typically come from the server
        return 'your-facebook-app-id';
    }
    
    // Public API for external integration
    window.ASL = {
        login: function(provider) {
            const $btn = $('.asl-provider-btn[data-provider="' + provider + '"]');
            if ($btn.length) {
                handleSocialLogin(provider, $btn);
            }
        },
        
        register: function(provider) {
            const $btn = $('.asl-provider-btn[data-provider="' + provider + '"]');
            if ($btn.length) {
                handleSocialRegister(provider, $btn);
            }
        },
        
        unlink: function(provider) {
            const $btn = $('.asl-unlink-btn[data-provider="' + provider + '"]');
            if ($btn.length) {
                unlinkAccount(provider, $btn);
            }
        }
    };
    
    // Handle popup blockers
    function checkPopupBlocker() {
        const popup = window.open('', 'test', 'width=1,height=1');
        if (popup) {
            popup.close();
            return false;
        } else {
            showError('Popup blocked. Please allow popups for this site.');
            return true;
        }
    }
    
    // Check for popup blockers before authentication
    $(document).on('click', '.asl-provider-btn', function() {
        if (checkPopupBlocker()) {
            return false;
        }
    });
    
    // Handle authentication errors
    $(document).on('asl:authError', function(e, error) {
        showError('Authentication error: ' + error.message);
    });
    
    // Handle network errors
    $(document).on('asl:networkError', function(e, error) {
        showError('Network error: ' + error.message);
    });
    
    // Handle provider errors
    $(document).on('asl:providerError', function(e, provider, error) {
        showError(provider + ' error: ' + error.message);
    });
});
