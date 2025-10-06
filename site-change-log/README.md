# Site Change Log Plugin

**Based on Reddit Request:** "I wish there was a plugin that let one keep a record of site changes, etc. Like a record of why a plugin was installed, what it's used for..."

## Description

The Site Change Log plugin helps you maintain a comprehensive record of all changes made to your WordPress site. Track plugin installations, theme changes, custom modifications, and more with detailed reasons for each change.

## Features

- **Automatic Change Tracking**: Automatically logs plugin activations/deactivations, theme changes, and WordPress core updates
- **Manual Entry System**: Add custom change entries with detailed descriptions and reasons
- **Change Type Categorization**: Organize changes by type (plugin, theme, content, etc.)
- **Reason Tracking**: Document why each change was made
- **User Attribution**: Track which user made each change
- **Clean Admin Interface**: Easy-to-use interface in WordPress admin
- **Searchable History**: View and search through change history

## Installation

1. Upload the `site-change-log` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Navigate to Tools > Change Log to start using the plugin

## Usage

### Automatic Tracking
The plugin automatically tracks:
- Plugin activations and deactivations
- Theme changes
- WordPress core updates

### Manual Entries
To add manual change entries:
1. Go to Tools > Change Log
2. Fill out the "Add Manual Change Entry" form
3. Select the change type
4. Describe what was changed
5. Explain why the change was made
6. Click "Add Change Entry"

### Change Types
- **Plugin Installation**: New plugins added to the site
- **Plugin Removal**: Plugins removed or deactivated
- **Theme Change**: Switching between themes
- **Custom Modification**: Custom code changes
- **Content Update**: Content or page updates
- **Other**: Any other type of change

## Database

The plugin creates a custom table `wp_site_change_log` with the following structure:
- `id`: Unique identifier
- `change_type`: Type of change
- `change_description`: What was changed
- `change_reason`: Why the change was made
- `user_id`: Who made the change
- `change_date`: When the change occurred
- `metadata`: Additional data (JSON format)

## Hooks and Filters

### Actions
- `scl_before_log_change`: Fires before logging a change
- `scl_after_log_change`: Fires after logging a change

### Filters
- `scl_change_types`: Modify available change types
- `scl_log_entry`: Modify log entry before saving

## Development

### Adding Custom Change Types
```php
add_filter('scl_change_types', function($types) {
    $types['custom_type'] = 'Custom Type Label';
    return $types;
});
```

### Hooking into Changes
```php
add_action('scl_after_log_change', function($change_data) {
    // Custom logic after change is logged
    error_log('Change logged: ' . $change_data['change_description']);
});
```

## Requirements

- WordPress 5.0 or higher
- PHP 7.4 or higher
- MySQL 5.6 or higher

## Changelog

### Version 1.0.0
- Initial release
- Automatic change tracking
- Manual entry system
- Admin interface
- Database table creation
- Basic styling and JavaScript

## Support

For support, feature requests, or bug reports, please create an issue in the GitHub repository.

## License

This plugin is licensed under the GPL v2 or later.
