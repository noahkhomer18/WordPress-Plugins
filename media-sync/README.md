# Media Sync Plugin

**Based on Reddit Request:** "Something to synchronize media between sites (ie staging → prod). Not just copy the uploads folder but synchronize media ID references."

## Description

The Media Sync plugin enables you to synchronize media files between WordPress sites (staging to production) while maintaining ID references. Unlike simple file copying, this plugin intelligently syncs media and updates all content references to use the correct IDs.

## Features

- **Intelligent Media Sync**: Syncs media files while preserving relationships
- **ID Reference Updates**: Automatically updates content references to use correct IDs
- **Multiple Sync Modes**: Full sync, incremental sync, or selective sync
- **Content Type Support**: Works with posts, custom fields, and Elementor content
- **Progress Tracking**: Real-time sync progress with detailed logging
- **Connection Testing**: Test connection to source site before syncing
- **Backup Options**: Option to backup existing files before sync
- **Comprehensive Logging**: Detailed sync log with success/error tracking

## Installation

1. Upload the `media-sync` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Navigate to Tools > Media Sync to configure and use the plugin

## Usage

### Basic Setup

1. **Configure Source Site**:
   - Enter the URL of your staging/source site
   - Provide API key for authentication
   - Test the connection

2. **Choose Sync Mode**:
   - **Full Sync**: Sync all media files
   - **Incremental Sync**: Only sync new/modified files
   - **Selective Sync**: Choose specific files to sync

3. **Select Options**:
   - Choose file types to sync (images, documents, videos)
   - Enable content reference updates
   - Option to backup existing files

4. **Start Sync**:
   - Click "Start Sync" to begin the process
   - Monitor progress in real-time
   - Review sync log for details

### Sync Process

The plugin performs the following steps:

1. **Connection Test**: Verifies connection to source site
2. **Media Discovery**: Gets list of media files from source
3. **File Download**: Downloads media files from source site
4. **File Upload**: Uploads files to current site
5. **ID Mapping**: Creates mapping between old and new IDs
6. **Reference Updates**: Updates all content references
7. **Logging**: Records all operations for review

### Content Reference Updates

The plugin updates references in:

- **Post Content**: Updates `wp-image-{id}` classes and URLs
- **Custom Fields**: Updates meta values with media references
- **Elementor Content**: Updates Elementor data structures
- **Theme Files**: Updates hardcoded references (if applicable)

## Technical Details

### API Requirements

The source site must have the Media Sync API enabled:

```php
// Add to source site's functions.php or plugin
add_action('rest_api_init', function() {
    register_rest_route('media-sync/v1', '/test', array(
        'methods' => 'GET',
        'callback' => 'ms_api_test',
        'permission_callback' => 'ms_api_permission_check'
    ));
    
    register_rest_route('media-sync/v1', '/media-list', array(
        'methods' => 'GET',
        'callback' => 'ms_api_media_list',
        'permission_callback' => 'ms_api_permission_check'
    ));
});
```

### Database Schema

The plugin creates a `wp_media_sync_log` table:

```sql
CREATE TABLE wp_media_sync_log (
    id mediumint(9) NOT NULL AUTO_INCREMENT,
    source_id bigint(20) NOT NULL,
    target_id bigint(20) NOT NULL,
    sync_type varchar(50) NOT NULL,
    sync_status varchar(20) NOT NULL,
    sync_date datetime DEFAULT CURRENT_TIMESTAMP,
    error_message text,
    file_path varchar(500),
    file_size bigint(20),
    PRIMARY KEY (id)
);
```

### Security Features

- **API Key Authentication**: Secure communication between sites
- **Permission Checks**: Only administrators can perform sync operations
- **Nonce Verification**: All AJAX requests are verified
- **Input Sanitization**: All user input is sanitized
- **File Validation**: Validates file types and sizes

## Configuration

### Source Site Setup

1. **Enable API**: Add the Media Sync API to your source site
2. **Generate API Key**: Create a secure API key
3. **Configure Permissions**: Ensure proper access controls

### Sync Options

- **File Types**: Choose which media types to sync
- **Sync Mode**: Full, incremental, or selective sync
- **Backup**: Option to backup existing files
- **References**: Update content references automatically

## Troubleshooting

### Common Issues

1. **Connection Failed**:
   - Verify source site URL is correct
   - Check API key is valid
   - Ensure source site has Media Sync API enabled

2. **Sync Errors**:
   - Check file permissions on uploads directory
   - Verify sufficient disk space
   - Review sync log for specific error messages

3. **Reference Update Issues**:
   - Ensure content is not cached
   - Check for custom content structures
   - Verify database permissions

### Performance Considerations

- **Large Sites**: Use incremental sync for large sites
- **Server Resources**: Monitor server resources during sync
- **Network**: Ensure stable connection between sites
- **Timing**: Run syncs during low-traffic periods

## Hooks and Filters

### Actions
- `ms_before_sync`: Fires before sync starts
- `ms_after_sync`: Fires after sync completion
- `ms_before_file_sync`: Fires before syncing individual file
- `ms_after_file_sync`: Fires after syncing individual file

### Filters
- `ms_sync_options`: Modify default sync options
- `ms_file_types`: Add custom file types to sync
- `ms_exclude_files`: Exclude specific files from sync

## Development

### Adding Custom Sync Logic
```php
add_action('ms_before_file_sync', function($file_data) {
    // Custom logic before syncing file
});
```

### Excluding Files from Sync
```php
add_filter('ms_exclude_files', function($exclude_files, $file_data) {
    if ($file_data['filename'] === 'sensitive-file.jpg') {
        return true;
    }
    return $exclude_files;
}, 10, 2);
```

## Requirements

- WordPress 5.0 or higher
- PHP 7.4 or higher
- MySQL 5.6 or higher
- Sufficient server resources for file operations
- Network access between source and target sites

## Security Considerations

- Use strong API keys
- Limit API access to trusted IPs
- Regularly rotate API keys
- Monitor sync logs for suspicious activity
- Backup data before major syncs

## Changelog

### Version 1.0.0
- Initial release
- Basic media sync functionality
- ID reference updates
- Progress tracking and logging
- Connection testing
- Multiple sync modes
- Content reference updates for posts, custom fields, and Elementor

## Support

For support, feature requests, or bug reports, please create an issue in the GitHub repository.

## License

This plugin is licensed under the GPL v2 or later.
