# Media Cleanup Plugin

**Based on Reddit Request:** "I would like a plugin that helps me identify and delete unused images in the media library in Elementor."

## Description

The Media Cleanup plugin helps you identify and safely delete unused images and media files from your WordPress site. It scans your content for media references to find orphaned files, including those used in Elementor, custom fields, and theme files.

## Features

- **Comprehensive Scanning**: Scans posts, pages, custom fields, Elementor content, and theme files
- **Smart Detection**: Finds media references in various formats (URLs, IDs, shortcodes)
- **Safe Preview**: View media details before deletion
- **Bulk Operations**: Select and delete multiple files at once
- **Size Calculation**: Shows potential storage savings
- **Elementor Support**: Specifically designed to work with Elementor content
- **Custom Fields**: Scans all custom field data for media references
- **Theme Files**: Checks theme PHP files for hardcoded media references

## Installation

1. Upload the `media-cleanup` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Navigate to Media > Cleanup to start using the plugin

## Usage

### Basic Usage

1. **Start a Scan**:
   - Go to Media > Cleanup
   - Choose what to scan (posts, custom fields, Elementor, theme files)
   - Click "Start Scan"

2. **Review Results**:
   - View the list of unused media files
   - Check file details, sizes, and dates
   - Preview files if needed

3. **Delete Unused Media**:
   - Select files you want to delete
   - Use "Select All" or "Deselect All" for bulk operations
   - Click "Delete Selected" to remove files

### Scan Options

- **Scan Posts and Pages**: Checks post content for media references
- **Scan Custom Fields**: Searches all custom field data
- **Scan Elementor Content**: Specifically scans Elementor data structures
- **Scan Theme Files**: Checks theme PHP files for hardcoded references

### Safety Features

- **Preview Before Delete**: View media details before deletion
- **Confirmation Dialog**: Confirms before deleting files
- **Selective Deletion**: Choose which files to delete
- **Error Handling**: Graceful handling of deletion errors

## How It Works

### Detection Methods

1. **Content Scanning**: Searches post content for:
   - `wp-image-{id}` classes
   - Media URLs in content
   - Shortcode references

2. **Custom Fields**: Scans meta data for:
   - Media URLs
   - Numeric IDs that might be attachment IDs
   - JSON data structures

3. **Elementor Support**: Parses Elementor data structures to find:
   - Media IDs in settings
   - URL references
   - Nested element data

4. **Theme Files**: Searches PHP files for:
   - Hardcoded media URLs
   - Attachment references

### File Types Detected

- Images: JPG, JPEG, PNG, GIF, WebP, SVG
- Documents: PDF, DOC, DOCX
- Videos: MP4, AVI, MOV
- Audio: MP3, WAV
- And more...

## Technical Details

### Database Queries

The plugin uses optimized queries to scan:
- Post content for media references
- Custom field data
- Elementor meta data
- Theme file content

### AJAX Operations

- **Scanning**: Asynchronous scanning with progress updates
- **Media Details**: Lazy loading of media information
- **Deletion**: Batch deletion with error handling

### Performance Considerations

- **Chunked Processing**: Handles large media libraries efficiently
- **Memory Management**: Optimized for large sites
- **Progress Tracking**: Real-time scan progress
- **Error Recovery**: Graceful handling of scan errors

## Hooks and Filters

### Actions
- `mc_before_scan`: Fires before starting a scan
- `mc_after_scan`: Fires after scan completion
- `mc_before_delete`: Fires before deleting media
- `mc_after_delete`: Fires after media deletion

### Filters
- `mc_scan_options`: Modify default scan options
- `mc_media_types`: Add custom media types to scan
- `mc_exclude_media`: Exclude specific media from deletion

## Development

### Adding Custom Scan Methods
```php
add_filter('mc_scan_options', function($options) {
    $options['custom_scan'] = true;
    return $options;
});
```

### Excluding Media from Deletion
```php
add_filter('mc_exclude_media', function($exclude_ids, $media_id) {
    // Add custom logic to exclude specific media
    if ($media_id === 123) {
        return true;
    }
    return $exclude_ids;
}, 10, 2);
```

## Requirements

- WordPress 5.0 or higher
- PHP 7.4 or higher
- MySQL 5.6 or higher
- Sufficient server memory for large media libraries

## Security

- **Permission Checks**: Only administrators can use the plugin
- **Nonce Verification**: All AJAX requests are verified
- **Input Sanitization**: All user input is sanitized
- **File Validation**: Validates file types before deletion

## Troubleshooting

### Common Issues

1. **Scan Timeout**: Increase PHP execution time for large sites
2. **Memory Issues**: Increase PHP memory limit
3. **Permission Errors**: Ensure proper file permissions
4. **Elementor Not Detected**: Check if Elementor is active

### Performance Tips

- Run scans during low-traffic periods
- Use selective scanning options
- Monitor server resources during large scans
- Consider staging environment for testing

## Changelog

### Version 1.0.0
- Initial release
- Comprehensive media scanning
- Elementor support
- Custom fields scanning
- Theme files scanning
- Bulk deletion operations
- Progress tracking
- Safety features

## Support

For support, feature requests, or bug reports, please create an issue in the GitHub repository.

## License

This plugin is licensed under the GPL v2 or later.
