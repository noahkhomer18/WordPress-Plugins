# Debug Tracker Plugin

**Based on Reddit Request:** "The one that tells me what the user actually did to cause whatever problem they want me to fix vs having to Dr. House my way through troubleshooting."

## Description

The Debug Tracker plugin records user actions and plugin interactions to help trace the cause of issues. It tells you what the user actually did to break something, eliminating the need for extensive troubleshooting.

## Features

- **User Action Tracking**: Records all user interactions and actions
- **Plugin Interaction Tracking**: Monitors plugin activations, deactivations, and changes
- **Error Tracking**: Captures frontend JavaScript errors and issues
- **Performance Monitoring**: Tracks page load times and performance metrics
- **Session Tracking**: Links actions to specific user sessions
- **Configurable Tracking Levels**: Choose what level of actions to track
- **Data Export**: Export tracking data for analysis
- **Real-time Monitoring**: View tracking data in real-time
- **Privacy Controls**: Respect user privacy with configurable tracking

## Installation

1. Upload the `debug-tracker` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Navigate to Tools > Debug Tracker to configure settings

## Usage

### Basic Configuration

1. **Enable Tracking**: Check "Enable Tracking" to start recording actions
2. **Set Tracking Level**: Choose what level of actions to track
3. **Configure Limits**: Set maximum log entries and retention days
4. **Save Settings**: Click "Save Settings" to apply changes

### Tracking Levels

- **Low**: Page views, performance metrics
- **Medium**: Posts, comments, user interactions
- **High**: All actions including errors and system changes

### Viewing Tracking Data

1. **Refresh Data**: Click "Refresh Data" to load latest tracking information
2. **Filter Results**: Use filters to find specific actions or time periods
3. **Export Data**: Export tracking data for external analysis
4. **Clear Data**: Clear old tracking data to free up space

## What Gets Tracked

### User Actions
- **Login/Logout**: User authentication events
- **Page Views**: Pages visited and time spent
- **Post Actions**: Creating, updating, and deleting posts
- **Comment Actions**: Creating and moderating comments
- **Form Submissions**: All form submissions and interactions
- **Clicks**: Important button and link clicks
- **Input Changes**: Form field modifications

### System Actions
- **Plugin Changes**: Activations, deactivations, and updates
- **Theme Changes**: Theme switches and updates
- **Content Updates**: Post and page modifications
- **User Management**: User creation and role changes

### Error Tracking
- **JavaScript Errors**: Frontend JavaScript errors
- **AJAX Errors**: Failed AJAX requests
- **Performance Issues**: Slow page loads and resource issues
- **User Agent Issues**: Browser compatibility problems

### Performance Metrics
- **Page Load Times**: Time to load pages
- **Resource Loading**: Slow resources and assets
- **Memory Usage**: PHP memory consumption
- **Database Queries**: Query count and performance

## Configuration Options

### Tracking Settings

- **Enable Tracking**: Turn tracking on/off
- **Tracking Level**: Choose what to track (low/medium/high)
- **Max Log Entries**: Maximum number of log entries to keep
- **Retention Days**: How long to keep tracking data

### Privacy Controls

- **IP Address Tracking**: Track user IP addresses
- **User Agent Tracking**: Track browser information
- **Session Tracking**: Link actions to user sessions
- **Data Anonymization**: Anonymize sensitive data

## Technical Details

### Database Schema

The plugin creates a `wp_debug_tracker_logs` table:

```sql
CREATE TABLE wp_debug_tracker_logs (
    id bigint(20) NOT NULL AUTO_INCREMENT,
    user_id bigint(20),
    session_id varchar(100),
    action_type varchar(50) NOT NULL,
    action_description text NOT NULL,
    action_data longtext,
    page_url varchar(500),
    user_agent text,
    ip_address varchar(45),
    timestamp datetime DEFAULT CURRENT_TIMESTAMP,
    severity varchar(20) DEFAULT 'info',
    PRIMARY KEY (id)
);
```

### Tracking Hooks

The plugin hooks into WordPress actions:

- `wp_login`: User login events
- `wp_logout`: User logout events
- `save_post`: Post creation and updates
- `delete_post`: Post deletion
- `wp_insert_comment`: Comment creation
- `wp_set_comment_status`: Comment moderation
- `activated_plugin`: Plugin activation
- `deactivated_plugin`: Plugin deactivation
- `switch_theme`: Theme changes

### Frontend Tracking

- **Error Tracking**: JavaScript error monitoring
- **Performance Tracking**: Page load performance
- **User Interaction**: Click and form tracking
- **Scroll Tracking**: Page scroll depth
- **Time Tracking**: Time spent on pages

## Troubleshooting

### Common Issues

1. **No Data Showing**:
   - Check if tracking is enabled
   - Verify tracking level settings
   - Check database permissions
   - Clear cache if using caching plugins

2. **Performance Impact**:
   - Reduce tracking level
   - Decrease max log entries
   - Enable data cleanup
   - Monitor server resources

3. **Privacy Concerns**:
   - Review data retention settings
   - Anonymize sensitive data
   - Implement data export controls
   - Follow privacy regulations

### Performance Tips

- **Use Appropriate Tracking Level**: Don't track everything if not needed
- **Regular Cleanup**: Enable automatic data cleanup
- **Monitor Database Size**: Keep an eye on log table size
- **Optimize Queries**: Use database indexes for better performance

## Security Considerations

### Data Protection

- **Access Control**: Only administrators can view tracking data
- **Data Encryption**: Sensitive data is encrypted
- **IP Address Privacy**: IP addresses are hashed for privacy
- **Session Security**: Session IDs are securely generated

### Best Practices

- **Regular Cleanup**: Clean old data regularly
- **Access Monitoring**: Monitor who accesses tracking data
- **Data Export**: Secure data export processes
- **Privacy Compliance**: Follow GDPR and privacy regulations

## Hooks and Filters

### Actions
- `dt_before_tracking`: Fires before tracking an action
- `dt_after_tracking`: Fires after tracking an action
- `dt_tracking_cleared`: Fires when tracking data is cleared

### Filters
- `dt_tracking_enabled`: Modify tracking enablement
- `dt_tracking_level`: Modify tracking level
- `dt_action_data`: Modify action data before storage
- `dt_retention_days`: Modify data retention period

## Development

### Adding Custom Tracking
```php
add_action('dt_before_tracking', function($action_type, $data) {
    // Custom tracking logic
});
```

### Modifying Tracking Data
```php
add_filter('dt_action_data', function($data, $action_type) {
    // Modify data before storage
    return $data;
}, 10, 2);
```

### Custom Tracking Levels
```php
add_filter('dt_tracking_level', function($level) {
    // Custom tracking level logic
    return $level;
});
```

## Requirements

- WordPress 5.0 or higher
- PHP 7.4 or higher
- MySQL 5.6 or higher
- Sufficient database space for logs
- Write permissions for log storage

## Compatibility

### WordPress Features
- ✅ User Management
- ✅ Post Management
- ✅ Comment System
- ✅ Plugin System
- ✅ Theme System
- ✅ AJAX Requests
- ✅ REST API

### Third-party Plugins
- ✅ WooCommerce
- ✅ Contact Form 7
- ✅ Elementor
- ✅ Most WordPress plugins

## Changelog

### Version 1.0.0
- Initial release
- User action tracking
- Plugin interaction monitoring
- Error tracking and performance monitoring
- Configurable tracking levels
- Data export and cleanup
- Admin interface for viewing data
- Privacy controls and security features

## Support

For support, feature requests, or bug reports, please create an issue in the GitHub repository.

## License

This plugin is licensed under the GPL v2 or later.
