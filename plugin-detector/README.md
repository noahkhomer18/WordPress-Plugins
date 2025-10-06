# Plugin Usage Detector

The plugin that detects what plugin is not in use. Not like active or anything. Like if you ever build any section with it, so you don't mess up your site by deleting it.

## Overview

This plugin was created based on a Reddit request: "The plugin that's detects what plugin is not in use. Not like active or anything. Like if you ever build any section with it, so you don't mess up your site by deleting it." It provides a comprehensive solution for identifying truly unused plugins on your WordPress site.

## Features

- **Comprehensive Scanning**: Scans database, files, shortcodes, widgets, menus, custom fields, theme files, uploads, comments, users, options, transients, cron jobs, .htaccess, and wp-config.php
- **Smart Detection**: Identifies actual plugin usage, not just activation status
- **Risk Assessment**: Provides risk levels and recommendations for each plugin
- **Detailed Reports**: Shows exactly where plugins are being used
- **Export Functionality**: Export scan results for analysis
- **Configurable Scanning**: Choose which areas to scan
- **Performance Optimized**: Efficient scanning with memory and time limits
- **Admin Dashboard**: Easy-to-use interface for managing scans

## Installation

1. Upload the plugin files to `/wp-content/plugins/plugin-detector/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to Tools > Plugin Detector to start scanning

## Usage

### Basic Scanning

1. **Configure Settings**: Choose which areas to scan
2. **Start Scan**: Click "Start Scan" to begin the analysis
3. **Review Results**: See which plugins are used or unused
4. **Take Action**: Follow recommendations for each plugin

### Scan Areas

The plugin can scan the following areas:

- **Database Tables**: Looks for plugin-specific database tables
- **File System**: Scans plugin directories for files
- **Shortcodes**: Finds shortcode usage in posts and pages
- **Widgets**: Checks widget areas for plugin widgets
- **Menus**: Scans navigation menus for plugin links
- **Custom Fields**: Searches post meta for plugin data
- **Theme Files**: Checks theme files for plugin references
- **Uploads Directory**: Scans uploads for plugin-specific files
- **Comments**: Searches comment meta for plugin data
- **Users**: Checks user meta for plugin information
- **Options**: Scans WordPress options for plugin settings
- **Transients**: Looks for plugin-specific transients
- **Cron Jobs**: Finds scheduled tasks from plugins
- **.htaccess**: Checks for plugin-specific rewrite rules
- **wp-config.php**: Scans for plugin constants

### Advanced Options

- **Deep Scan**: More thorough but slower scanning
- **Include Inactive**: Scan inactive plugins
- **Include Must-Use**: Scan must-use plugins
- **Include Network**: Scan network plugins (multisite)
- **Exclude Core**: Skip WordPress core plugins
- **Timeout Control**: Set maximum scan time
- **Memory Limits**: Control memory usage

## Results Interpretation

### Plugin Status

- **Used**: Plugin is actively being used on the site
- **Unused**: Plugin appears to be unused
- **Unknown**: Unable to determine usage status

### Risk Levels

- **High Risk**: Plugin is being used - do not delete
- **Low Risk**: Plugin appears unused - safe to test deactivation
- **Medium Risk**: Some usage detected - proceed with caution

### Usage Locations

The plugin shows exactly where each plugin is being used:

- Database tables created by the plugin
- Files in the plugin directory
- Shortcodes used in content
- Widgets in widget areas
- Menu items linking to plugin pages
- Custom fields containing plugin data
- Theme files referencing the plugin
- Uploads directory files
- Comment meta data
- User meta information
- WordPress options
- Transient data
- Cron job schedules
- .htaccess rules
- wp-config.php constants

## Recommendations

The plugin provides specific recommendations for each plugin:

- **Safe to Deactivate**: Plugin appears unused
- **Do Not Delete**: Plugin is actively being used
- **Test Carefully**: Some usage detected, test before removing
- **Backup First**: Always backup before making changes

## Technical Details

### File Structure

```
plugin-detector/
├── plugin-detector.php          # Main plugin file
├── assets/
│   ├── admin-style.css         # Admin styles
│   └── admin-script.js         # Admin JavaScript
└── README.md                   # This file
```

### Database Tables

The plugin creates the following database entries:

- `plugin_detector_options` - Plugin settings
- `plugin_detector_results` - Scan results

### Hooks and Filters

- `pd_scan_plugins` - AJAX handler for scanning
- `pd_get_plugin_details` - AJAX handler for plugin details
- `pd_save_scan_results` - AJAX handler for saving results
- `pd_export_results` - AJAX handler for exporting results

### Performance Considerations

- **Memory Limits**: Configurable memory usage (128M to 1G)
- **Time Limits**: Configurable timeout (30s to 600s)
- **Efficient Scanning**: Uses optimized database queries
- **Progress Tracking**: Real-time scan progress updates
- **Error Handling**: Graceful handling of scan errors

## Security

- **Permission Checks**: Requires manage_options capability
- **Nonce Verification**: All AJAX requests are protected
- **Input Sanitization**: All inputs are sanitized
- **Output Escaping**: All outputs are properly escaped
- **File Access**: Safe file system access

## Troubleshooting

### Common Issues

1. **Scan Timeout**: Increase timeout setting
2. **Memory Exhaustion**: Increase memory limit
3. **Permission Errors**: Check file permissions
4. **Database Errors**: Check database connectivity

### Debug Mode

Enable WordPress debug mode to see detailed error messages:

```php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
```

### Performance Tips

1. **Start Small**: Begin with basic scan areas
2. **Increase Gradually**: Add more areas as needed
3. **Monitor Resources**: Watch memory and time usage
4. **Schedule Scans**: Run scans during low-traffic periods

## Best Practices

### Before Scanning

1. **Backup Site**: Always backup before scanning
2. **Test Environment**: Test on staging site first
3. **Review Settings**: Configure scan options carefully
4. **Check Resources**: Ensure sufficient memory and time

### After Scanning

1. **Review Results**: Carefully analyze all results
2. **Test Deactivation**: Test plugins before deletion
3. **Monitor Site**: Watch for issues after changes
4. **Document Changes**: Keep records of what was removed

### Regular Maintenance

1. **Schedule Scans**: Run scans regularly
2. **Update Results**: Re-scan after plugin changes
3. **Clean Up**: Remove truly unused plugins
4. **Monitor Performance**: Check site performance

## Development

### Local Development

1. Clone the repository
2. Install dependencies: `npm install`
3. Build assets: `npm run build`
4. Activate the plugin in WordPress

### Testing

- **Unit Tests**: Run `npm test`
- **Integration Tests**: Test with different plugin configurations
- **Performance Tests**: Check scan performance
- **Browser Tests**: Test across different browsers

## Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Submit a pull request

## License

This plugin is licensed under the GPL v2 or later.

## Support

For support, please contact:
- Email: support@yoursite.com
- Phone: (555) 123-4567

## Changelog

### Version 1.0.0
- Initial release
- Comprehensive plugin usage detection
- Multiple scan areas
- Risk assessment and recommendations
- Export functionality
- Admin dashboard
- Performance optimizations

## Roadmap

- **Scheduled Scans**: Automatic scanning on schedule
- **Email Reports**: Send scan results via email
- **Plugin Recommendations**: Suggest alternatives for unused plugins
- **Integration**: Connect with other WordPress tools
- **API**: REST API for external integrations

## Credits

Based on Reddit request: "The plugin that's detects what plugin is not in use. Not like active or anything. Like if you ever build any section with it, so you don't mess up your site by deleting it."

## Disclaimer

This plugin is for educational and development purposes. For production use, ensure proper testing and backup procedures.
