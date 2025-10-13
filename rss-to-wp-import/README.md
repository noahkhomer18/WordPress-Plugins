# RSS to WordPress Import Plugin

A WordPress plugin that pulls from RSS feeds and converts entries into WordPress posts automatically with duplicate handling, mapping, and image processing.

## What it does

- **RSS Import**: Automatically import posts from RSS feeds
- **Duplicate Handling**: Skip, update, or create new posts for duplicates
- **Image Processing**: Download and attach images from RSS feeds
- **Content Processing**: Clean and process imported content
- **Scheduled Imports**: Automatic importing on configurable schedules
- **Multiple Feeds**: Manage multiple RSS feeds simultaneously

## Why it matters

- **Content Aggregation**: Automatically collect content from multiple sources
- **Time Saving**: Eliminate manual content copying and pasting
- **Consistent Formatting**: Standardize imported content
- **Image Management**: Automatically handle images from RSS feeds
- **Duplicate Prevention**: Avoid duplicate content issues

## Installation

1. Upload the `rss-to-wp-import` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to 'RSS Import' in the admin menu to configure

## Configuration

### Global Settings

1. **Default Post Status**: Choose draft, publish, or private for imported posts
2. **Default Author**: Select the author for imported posts
3. **Import Frequency**: Set how often to check for new content
4. **Duplicate Handling**: Choose how to handle duplicate content
5. **Image Processing**: Enable/disable automatic image downloading
6. **Content Processing**: Enable/disable content cleaning

### Feed Configuration

For each RSS feed, configure:
- **Feed Name**: Descriptive name for the feed
- **RSS URL**: The RSS feed URL to import from
- **Max Items**: Maximum number of items to import per run
- **Post Author**: Author for imported posts
- **Post Status**: Status for imported posts
- **Categories**: Categories to assign to imported posts
- **Active Status**: Enable/disable automatic importing

## Usage

### Adding a New Feed

1. Go to **RSS Import** in your WordPress admin
2. Click **Add New Feed**
3. Enter the feed details:
   - Feed name and RSS URL
   - Import settings (max items, author, status)
   - Categories and other options
4. Click **Test Feed** to verify the RSS feed works
5. Click **Save Feed** to add it to your feeds list

### Managing Feeds

- **Test Feed**: Verify that the RSS feed is accessible and valid
- **Import Feed**: Manually import content from the feed
- **Edit Feed**: Modify feed settings
- **Start/Stop**: Control automatic importing
- **Delete Feed**: Remove the feed from your configuration

### Monitoring Imports

- **Import Log**: View detailed logs of all import operations
- **Statistics**: See import counts and success rates
- **Error Handling**: Get notified of import failures

## Features

### RSS Feed Processing
- **Feed Validation**: Test RSS feeds before adding them
- **Item Processing**: Extract title, content, excerpt, and metadata
- **Date Handling**: Preserve original publication dates
- **Link Preservation**: Maintain links to original content

### Content Processing
- **HTML Cleaning**: Remove unwanted HTML tags and attributes
- **Whitespace Cleanup**: Clean up extra spaces and formatting
- **Content Standardization**: Ensure consistent formatting
- **Excerpt Generation**: Create excerpts from content

### Image Management
- **Automatic Download**: Download images from RSS feeds
- **WordPress Integration**: Attach images to posts
- **URL Replacement**: Update image URLs in content
- **Thumbnail Generation**: Create WordPress thumbnails

### Duplicate Handling
- **Skip Duplicates**: Skip importing duplicate content
- **Update Existing**: Update existing posts with new content
- **Create New**: Always create new posts
- **Smart Detection**: Use title and content to detect duplicates

### Scheduling
- **Automatic Imports**: Run imports on configurable schedules
- **Manual Imports**: Trigger imports manually when needed
- **Batch Processing**: Import multiple feeds simultaneously
- **Error Recovery**: Retry failed imports

## Technical Details

### File Structure
```
rss-to-wp-import/
├── rss-to-wp-import.php        # Main plugin file
├── assets/
│   ├── admin-style.css        # Admin interface styles
│   └── admin-script.js        # Admin functionality
└── README.md                  # This file
```

### Database
- Uses WordPress options table for settings
- Stores feed configurations in options
- Maintains import logs for monitoring
- No additional database tables required

### RSS Processing
- Uses WordPress built-in `fetch_feed()` function
- Supports RSS 2.0 and Atom feeds
- Handles various feed formats and encodings
- Processes feed metadata and item details

## Performance

### Optimization Features
- **Batch Processing**: Import multiple items efficiently
- **Memory Management**: Handle large feeds without memory issues
- **Caching**: Cache feed data to reduce server load
- **Background Processing**: Run imports in the background

### Best Practices
- **Limit Items**: Set reasonable limits for imported items
- **Regular Cleanup**: Remove old import logs
- **Monitor Performance**: Watch for memory and time limits
- **Test Feeds**: Verify feeds before adding them

## Troubleshooting

### Common Issues

#### Feed Not Loading
- Check that the RSS URL is valid and accessible
- Verify the feed format is supported
- Check for network connectivity issues
- Review error logs for specific messages

#### Import Failures
- Ensure sufficient memory and time limits
- Check that the feed has valid content
- Verify WordPress permissions for file uploads
- Review import logs for specific errors

#### Image Issues
- Check that images are accessible from the server
- Verify WordPress upload directory permissions
- Ensure sufficient disk space for images
- Review image processing logs

### Debug Mode
Enable debug mode for detailed logging:
```php
// Add to wp-config.php
define('RSSI_DEBUG', true);
```

## Requirements

- WordPress 5.0 or higher
- PHP 7.0 or higher
- cURL extension enabled
- Sufficient memory for processing feeds
- Write permissions for uploads directory

## Browser Support

- Chrome 60+
- Firefox 55+
- Safari 12+
- Edge 79+

## API Integration

### Hooks and Filters
```php
// Before import
add_action('rssi_before_import', function($feed_data) {
    // Custom logic before import
});

// After import
add_action('rssi_after_import', function($post_id, $feed_data) {
    // Custom logic after import
});

// Modify imported content
add_filter('rssi_imported_content', function($content, $item) {
    // Custom content processing
    return $content;
}, 10, 2);
```

### Custom Functions
```php
// Import feed programmatically
$result = rssi_import_feed($feed_id);

// Test feed URL
$result = rssi_test_feed($feed_url);

// Get import logs
$logs = rssi_get_import_logs();
```

## Security

### Data Protection
- **Input Sanitization**: All user input is sanitized
- **Output Escaping**: All output is properly escaped
- **Nonce Verification**: All AJAX requests are secured
- **Capability Checks**: Admin-only access to import functions

### Privacy Considerations
- **Content Review**: Review imported content before publishing
- **Source Attribution**: Maintain links to original content
- **Copyright Compliance**: Ensure proper attribution and permissions
- **Data Retention**: Control how long import logs are kept

## Support

For issues or feature requests, please check the plugin documentation or contact support.

## Changelog

### Version 1.0.0
- Initial release
- RSS feed import functionality
- Duplicate handling and content processing
- Image downloading and processing
- Scheduled imports and monitoring
- Admin interface for feed management
