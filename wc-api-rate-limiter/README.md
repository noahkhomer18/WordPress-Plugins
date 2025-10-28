# WooCommerce API Rate Limiter Plugin

**Based on Reddit Request:** "Need a plugin to control API call frequency to improve WooCommerce backend performance and reduce server load."

## Description

The WooCommerce API Rate Limiter plugin provides comprehensive control over API call frequency to improve backend performance and reduce server load. It intelligently limits requests from clients while allowing legitimate users to access your WooCommerce APIs without interruption.

## Features

- **Multi-API Support**: Rate limiting for WooCommerce API, REST API, and Admin AJAX calls
- **Flexible Rate Limits**: Configurable per-minute, per-hour, and burst limits for each API type
- **IP Management**: Whitelist trusted IPs and block malicious ones
- **Real-time Monitoring**: Live statistics and API call tracking
- **Smart Logging**: Detailed logs with automatic cleanup
- **Admin Dashboard**: Easy-to-use interface for configuration and monitoring
- **Performance Optimized**: Minimal overhead with efficient database queries

## Why it matters

- **Server Protection**: Prevents API abuse and DDoS attacks
- **Performance Improvement**: Reduces server load and improves response times
- **Resource Management**: Ensures fair usage of API resources
- **Cost Reduction**: Prevents excessive API usage that could increase hosting costs
- **Better User Experience**: Maintains fast response times for legitimate users

## Installation

1. Upload the `wc-api-rate-limiter` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Ensure WooCommerce is installed and active
4. Navigate to WooCommerce > API Rate Limiter to configure

## Configuration

### General Settings

- **Enable Rate Limiting**: Turn rate limiting on/off
- **Log API Calls**: Enable detailed logging of all API calls
- **Auto Cleanup Logs**: Automatically remove old log entries
- **Log Retention**: Set how many days to keep logs (1-365 days)

### Rate Limits

Configure different limits for each API type:

#### WooCommerce API
- **Requests per minute**: 1-1000 (default: 60)
- **Requests per hour**: 1-10000 (default: 1000)
- **Burst limit**: 1-100 (default: 10)

#### REST API
- **Requests per minute**: 1-1000 (default: 100)
- **Requests per hour**: 1-10000 (default: 2000)
- **Burst limit**: 1-100 (default: 20)

#### Admin AJAX
- **Requests per minute**: 1-1000 (default: 30)
- **Requests per hour**: 1-10000 (default: 500)
- **Burst limit**: 1-100 (default: 5)

### IP Management

#### Whitelisted IPs
Add IP addresses or CIDR ranges that bypass rate limiting:
```
192.168.1.1
10.0.0.0/8
203.0.113.0/24
```

#### Blocked IPs
Add IP addresses or CIDR ranges that are completely blocked:
```
192.168.1.100
10.0.0.0/8
203.0.113.0/24
```

## Usage

### Basic Setup

1. **Enable Rate Limiting**: Check the "Enable Rate Limiting" option
2. **Configure Limits**: Set appropriate rate limits for your needs
3. **Add Whitelisted IPs**: Add your office IPs or trusted servers
4. **Save Settings**: Click "Save Settings" to apply changes

### Monitoring

- **Real-time Stats**: View current API call statistics
- **Top IPs**: See which IPs are making the most requests
- **Test Functionality**: Test rate limiting with your current IP
- **Log Management**: Clear logs or adjust retention settings

### Testing

Use the built-in test functionality to verify rate limiting:
1. Click "Test WooCommerce API" to test WC API limits
2. Click "Test REST API" to test REST API limits
3. Click "Test Admin AJAX" to test AJAX limits
4. Review results to ensure proper configuration

## How It Works

### Rate Limiting Algorithm

The plugin uses a multi-tier rate limiting approach:

1. **Burst Protection**: Prevents rapid-fire requests (10-second window)
2. **Per-Minute Limit**: Controls sustained request rate (60-second window)
3. **Per-Hour Limit**: Prevents excessive daily usage (3600-second window)

### Request Flow

1. **IP Check**: Verify if IP is whitelisted or blocked
2. **Rate Check**: Check if request is within configured limits
3. **Logging**: Record the API call (if enabled)
4. **Response**: Allow request or return 429 error

### Database Schema

The plugin creates a `wp_wcarl_api_logs` table:
```sql
CREATE TABLE wp_wcarl_api_logs (
    id mediumint(9) NOT NULL AUTO_INCREMENT,
    client_ip varchar(45) NOT NULL,
    api_type varchar(50) NOT NULL,
    endpoint text NOT NULL,
    timestamp int(11) NOT NULL,
    user_agent text,
    PRIMARY KEY (id),
    KEY client_ip (client_ip),
    KEY api_type (api_type),
    KEY timestamp (timestamp)
);
```

## Technical Details

### File Structure
```
wc-api-rate-limiter/
├── wc-api-rate-limiter.php    # Main plugin file
├── assets/
│   ├── admin-style.css        # Admin interface styles
│   └── admin-script.js        # Admin functionality
├── templates/
│   └── admin-page.php         # Admin page template
└── README.md                  # This file
```

### Hooks and Filters

#### Actions
- `wcarl_before_rate_check`: Fires before rate limit check
- `wcarl_after_rate_check`: Fires after rate limit check
- `wcarl_request_blocked`: Fires when request is blocked

#### Filters
- `wcarl_rate_limits`: Modify default rate limits
- `wcarl_whitelisted_ips`: Add custom whitelisted IPs
- `wcarl_blocked_ips`: Add custom blocked IPs
- `wcarl_client_ip`: Modify client IP detection

### Custom Functions

```php
// Check if IP is whitelisted
$is_whitelisted = wcarl_is_ip_whitelisted($ip);

// Get rate limit status
$status = wcarl_get_rate_limit_status($ip, $api_type);

// Get API call count
$count = wcarl_get_api_call_count($ip, $api_type, $timeframe);
```

## Performance Considerations

### Optimization Features

- **Efficient Queries**: Optimized database queries with proper indexes
- **Memory Management**: Minimal memory usage with efficient data structures
- **Caching**: Cached settings and rate limit data
- **Background Processing**: Automatic log cleanup runs in background

### Best Practices

1. **Start Conservative**: Begin with higher limits and reduce as needed
2. **Monitor Closely**: Watch statistics during initial deployment
3. **Whitelist Important IPs**: Add office IPs and trusted servers
4. **Regular Cleanup**: Enable automatic log cleanup
5. **Test Thoroughly**: Use test functionality before going live

## Security Features

### Data Protection

- **Input Validation**: All user input is validated and sanitized
- **Output Escaping**: All output is properly escaped
- **Nonce Verification**: All AJAX requests use nonce verification
- **Permission Checks**: Admin functions require proper capabilities

### Rate Limiting Security

- **IP-based Limiting**: Prevents abuse from specific IPs
- **Burst Protection**: Prevents rapid-fire attacks
- **Graceful Degradation**: Returns proper HTTP status codes
- **Logging**: Comprehensive logging for security analysis

## Troubleshooting

### Common Issues

1. **Rate Limiting Too Aggressive**:
   - Increase rate limits
   - Add IPs to whitelist
   - Check burst limits

2. **Legitimate Users Blocked**:
   - Add user IPs to whitelist
   - Increase per-minute limits
   - Check for shared IPs

3. **High Server Load**:
   - Reduce rate limits
   - Enable logging to identify abuse
   - Block problematic IPs

4. **Database Performance**:
   - Enable log cleanup
   - Reduce log retention period
   - Check database indexes

### Debug Mode

Enable WordPress debug mode for detailed logging:
```php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
```

## Requirements

- WordPress 5.0 or higher
- WooCommerce 5.0 or higher
- PHP 7.4 or higher
- MySQL 5.6 or higher
- Sufficient database space for logs

## Browser Support

- Chrome 60+
- Firefox 55+
- Safari 12+
- Edge 79+
- Mobile browsers (iOS Safari, Chrome Mobile)

## Compatibility

### WordPress Features
- ✅ WooCommerce Integration
- ✅ REST API
- ✅ Admin AJAX
- ✅ Multisite Support
- ✅ Custom Post Types

### Third-party Plugins
- ✅ WooCommerce Extensions
- ✅ Caching Plugins
- ✅ Security Plugins
- ✅ Most WordPress plugins

## Changelog

### Version 1.0.0
- Initial release
- Multi-API rate limiting (WC API, REST API, Admin AJAX)
- Configurable rate limits per API type
- IP whitelisting and blocking
- Real-time monitoring and statistics
- Comprehensive logging system
- Admin dashboard with test functionality
- Automatic log cleanup
- Performance optimizations

## Support

For support, feature requests, or bug reports, please create an issue in the GitHub repository.

## License

This plugin is licensed under the GPL v2 or later.

## Roadmap

- **Advanced Analytics**: Detailed API usage analytics
- **Webhook Integration**: Real-time notifications for blocked requests
- **Machine Learning**: AI-powered abuse detection
- **API Documentation**: Built-in API documentation generator
- **Multi-site Support**: Enhanced multisite rate limiting
- **Custom Rules**: Advanced rule-based rate limiting

## Credits

Based on Reddit request: "Need a plugin to control API call frequency to improve WooCommerce backend performance and reduce server load."

## Disclaimer

This plugin is for educational and development purposes. For production use, ensure proper testing and monitoring of rate limiting effects on legitimate users.

