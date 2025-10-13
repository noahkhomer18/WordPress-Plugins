# AJAX Social Login Plugin

A WordPress plugin that enables login and registration for site users using social accounts (Google, Facebook, etc) without page reloads via AJAX.

## What it does

- **Social Authentication**: Login and register using Google, Facebook, and other social providers
- **AJAX Integration**: Seamless authentication without page reloads
- **Account Linking**: Link multiple social accounts to existing WordPress accounts
- **User Management**: Manage linked social accounts in user profiles
- **OAuth Configuration**: Easy setup for Google OAuth 2.0 and Facebook Login
- **Customizable UI**: Multiple display styles and shortcode options

## Why it matters

- **Improved User Experience**: Faster, more convenient login process
- **Reduced Friction**: Users can login with existing social accounts
- **Higher Conversion**: Easier registration leads to more user signups
- **Security**: Leverage established OAuth providers for authentication
- **Mobile Friendly**: Works seamlessly on mobile devices

## Installation

1. Upload the `ajax-social-login` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to 'Social Login' in the admin menu to configure OAuth providers

## Configuration

### Google OAuth Setup

1. **Google Cloud Console**:
   - Create a new project or select existing one
   - Enable Google+ API and Google OAuth2 API
   - Go to Credentials → Create Credentials → OAuth 2.0 Client ID
   - Set application type to "Web application"
   - Add authorized redirect URIs

2. **Plugin Configuration**:
   - Enter Client ID and Client Secret
   - Set redirect URI (usually: `your-site.com/wp-admin/admin-ajax.php`)
   - Save settings

### Facebook OAuth Setup

1. **Facebook Developers**:
   - Create a new app in Facebook Developers Console
   - Add Facebook Login product
   - Configure OAuth redirect URIs
   - Get App ID and App Secret

2. **Plugin Configuration**:
   - Enter App ID and App Secret
   - Save settings

### General Settings

- **Default Role**: Choose default role for new users
- **Auto-Link Accounts**: Automatically link accounts with matching emails
- **Email Verification**: Require email verification for new accounts
- **Redirect URL**: Set custom redirect after successful login

## Usage

### Shortcodes

#### Basic Social Login
```
[social_login providers="google,facebook"]
```

#### Social Registration
```
[social_register providers="google,facebook" style="card"]
```

#### Custom Styling
```
[social_login providers="google" style="minimal" show_labels="false"]
```

### Shortcode Parameters

- `providers`: Comma-separated list of providers (google, facebook, twitter, linkedin)
- `style`: Display style (default, minimal, card, dark)
- `show_labels`: Show provider labels (true/false)

### Display Styles

- **Default**: Standard buttons with borders and hover effects
- **Minimal**: Clean, borderless design
- **Card**: Card-like appearance with background
- **Dark**: Dark theme for dark backgrounds

## Features

### Social Providers
- **Google**: OAuth 2.0 integration with Google APIs
- **Facebook**: Facebook Login with Graph API
- **Twitter**: Twitter OAuth integration
- **LinkedIn**: LinkedIn OAuth integration

### User Experience
- **AJAX Authentication**: No page reloads during login
- **Loading States**: Visual feedback during authentication
- **Error Handling**: Clear error messages for failed attempts
- **Success Messages**: Confirmation of successful login/registration

### Account Management
- **Account Linking**: Link multiple social accounts to one WordPress account
- **Account Unlinking**: Remove linked social accounts
- **Profile Integration**: Manage linked accounts in user profiles
- **Auto-Linking**: Automatically link accounts with matching email addresses

### Security
- **OAuth 2.0**: Industry-standard authentication protocol
- **Token Verification**: Server-side verification of access tokens
- **Nonce Protection**: CSRF protection for all AJAX requests
- **Input Sanitization**: All user input is sanitized and validated

## Technical Details

### File Structure
```
ajax-social-login/
├── ajax-social-login.php        # Main plugin file
├── assets/
│   ├── frontend-style.css      # Frontend styles
│   ├── frontend-script.js      # Frontend JavaScript
│   ├── admin-style.css         # Admin interface styles
│   └── admin-script.js         # Admin functionality
└── README.md                   # This file
```

### OAuth Flow
1. **User Clicks Provider Button**: JavaScript initializes provider SDK
2. **Provider Authentication**: User authenticates with social provider
3. **Token Exchange**: Access token is sent to WordPress server
4. **Token Verification**: Server verifies token with provider API
5. **User Creation/Linking**: Create new user or link to existing account
6. **WordPress Login**: Set WordPress authentication cookies

### Database
- Uses WordPress user meta for linked accounts
- Stores provider IDs and linked account data
- No additional database tables required

## Customization

### CSS Classes
The plugin provides CSS classes for easy customization:

```css
/* Main containers */
.asl-social-login
.asl-social-register

/* Provider buttons */
.asl-provider-btn
.asl-provider-btn.asl-google
.asl-provider-btn.asl-facebook

/* States */
.asl-loading
.asl-message.success
.asl-message.error
```

### JavaScript API
Access the authentication functionality programmatically:

```javascript
// Login with specific provider
ASL.login('google');

// Register with specific provider
ASL.register('facebook');

// Unlink account
ASL.unlink('google');
```

### Hooks and Filters
```php
// Before social login
add_action('asl_before_social_login', function($provider, $user_data) {
    // Custom logic before login
}, 10, 2);

// After social login
add_action('asl_after_social_login', function($user_id, $provider) {
    // Custom logic after login
}, 10, 2);

// Modify user data
add_filter('asl_user_data', function($user_data, $provider) {
    // Custom user data processing
    return $user_data;
}, 10, 2);
```

## Troubleshooting

### Common Issues

#### OAuth Configuration
- Verify Client ID/Secret are correct
- Check redirect URI matches exactly
- Ensure OAuth consent screen is configured
- Verify APIs are enabled in provider console

#### JavaScript Errors
- Check browser console for errors
- Ensure provider SDKs are loading
- Verify AJAX endpoints are accessible
- Check for JavaScript conflicts

#### Authentication Failures
- Verify access tokens are valid
- Check server-side token verification
- Ensure user permissions are correct
- Review error logs for specific messages

### Debug Mode
Enable debug mode for detailed logging:
```php
// Add to wp-config.php
define('ASL_DEBUG', true);
```

## Requirements

- WordPress 5.0 or higher
- PHP 7.0 or higher
- JavaScript enabled in browsers
- HTTPS recommended for production
- Valid OAuth provider credentials

## Browser Support

- Chrome 60+
- Firefox 55+
- Safari 12+
- Edge 79+
- Mobile browsers (iOS Safari, Chrome Mobile)

## Security Considerations

### OAuth Security
- Use HTTPS in production
- Validate all OAuth responses
- Implement proper token storage
- Regular security audits

### Data Protection
- Minimal data collection
- Secure token handling
- User consent for data sharing
- GDPR compliance considerations

### Best Practices
- Regular credential rotation
- Monitor authentication logs
- Implement rate limiting
- Use secure redirect URIs

## Performance

### Optimization Features
- Lazy loading of provider SDKs
- Efficient token verification
- Minimal database queries
- Cached provider configurations

### Best Practices
- Use CDN for provider SDKs
- Implement proper caching
- Monitor authentication performance
- Regular performance audits

## Support

For issues or feature requests, please check the plugin documentation or contact support.

## Changelog

### Version 1.0.0
- Initial release
- Google and Facebook OAuth integration
- AJAX authentication without page reloads
- Account linking and management
- Multiple display styles and shortcodes
- Admin interface for configuration
