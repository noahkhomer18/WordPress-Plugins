# Simple Cache Plugin

**Based on Reddit Request:** "A simple page cache plugin that does 1-2 things well would be awesome."

## Description

Simple Cache is a lightweight, trustworthy page caching plugin that focuses on doing one thing well: providing fast, reliable page caching without the bloat. It's designed to be simple, effective, and easy to understand.

## Features

- **File-based Caching**: Simple, reliable file-based cache system
- **Automatic Cache Management**: Clears cache on content updates
- **Configurable Duration**: Set cache duration from 15 minutes to 24 hours
- **Smart Exclusions**: Exclude specific pages and user agents
- **Cache Statistics**: Monitor cache performance and hit rates
- **Lightweight**: Minimal resource usage and fast performance
- **No Dependencies**: Works without external services or databases
- **Easy Configuration**: Simple settings with clear explanations

## Installation

1. Upload the `simple-cache` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Navigate to Settings > Simple Cache to configure the plugin

## Usage

### Basic Configuration

1. **Enable Cache**: Check the "Enable Cache" option
2. **Set Duration**: Choose how long to keep cached pages (1-4 hours recommended)
3. **Configure Exclusions**: Add pages or user agents to exclude from caching
4. **Save Settings**: Click "Save Settings" to apply changes

### Cache Controls

- **Clear All Cache**: Remove all cached files
- **Test Cache**: Verify cache is working correctly
- **Refresh Stats**: Update cache statistics

### Cache Information

The plugin provides information about:
- Cache directory location
- Cache method (file-based)
- Auto-clear triggers
- Cache headers used

## How It Works

### Caching Process

1. **Request Check**: Plugin checks if page should be cached
2. **Cache Lookup**: Looks for existing cached file
3. **Cache Validation**: Checks if cache is still valid
4. **Content Delivery**: Serves cached content if valid
5. **Cache Creation**: Creates new cache file if needed

### Cache Invalidation

Cache is automatically cleared when:
- Posts are updated or deleted
- Comments are added or moderated
- Theme is changed
- Plugins are activated/deactivated

### Cache Headers

The plugin adds appropriate cache headers:
- `Cache-Control`: Public cache control
- `Last-Modified`: File modification time
- `Expires`: Cache expiration time
- `X-Simple-Cache`: Cache hit/miss indicator

## Configuration Options

### Cache Settings

- **Enable Cache**: Turn caching on/off
- **Cache Duration**: How long to keep cached pages
- **Excluded Pages**: Page IDs to exclude from caching
- **Excluded User Agents**: User agents to exclude from caching

### Cache Duration Options

- 15 minutes
- 30 minutes
- 1 hour (recommended)
- 2 hours
- 4 hours
- 24 hours

### Excluded Pages

Add page IDs (comma-separated) to exclude from caching:
- Contact forms
- Shopping cart pages
- User account pages
- Any dynamic content

### Excluded User Agents

Add user agents (comma-separated) to exclude from caching:
- Search engine bots
- Social media crawlers
- Monitoring tools
- Custom user agents

## Performance Benefits

### Speed Improvements

- **Faster Page Loads**: Cached pages load instantly
- **Reduced Server Load**: Less database queries and processing
- **Better User Experience**: Faster response times
- **Improved SEO**: Better page speed scores

### Resource Usage

- **Low Memory Usage**: Minimal memory footprint
- **Efficient Storage**: Compressed cache files
- **Smart Cleanup**: Automatic cache management
- **No Database Overhead**: File-based system

## Technical Details

### Cache Directory

- **Location**: `/wp-content/cache/simple-cache/`
- **Permissions**: 755 (recommended)
- **Owner**: Web server user
- **Structure**: Flat file structure for performance

### Cache Files

- **Format**: HTML files with metadata
- **Naming**: MD5 hash of request URI
- **Size**: Compressed for efficiency
- **Lifespan**: Configurable duration

### Cache Headers

```http
Cache-Control: public, max-age=3600
Last-Modified: Wed, 21 Oct 2023 07:28:00 GMT
Expires: Wed, 21 Oct 2023 08:28:00 GMT
X-Simple-Cache: HIT
```

## Troubleshooting

### Common Issues

1. **Cache Not Working**:
   - Check if cache is enabled
   - Verify cache directory permissions
   - Test cache functionality
   - Check for plugin conflicts

2. **Low Hit Rate**:
   - Increase cache duration
   - Reduce excluded pages
   - Check for dynamic content
   - Monitor user behavior

3. **Permission Errors**:
   - Set correct directory permissions
   - Check file ownership
   - Verify web server access

### Performance Tips

- **Optimal Duration**: 1-4 hours for most sites
- **Smart Exclusions**: Only exclude necessary pages
- **Monitor Stats**: Check hit rates regularly
- **Regular Cleanup**: Clear cache after major changes

## Security Considerations

### Cache Security

- **File Permissions**: Proper directory permissions
- **Access Control**: Restricted cache directory access
- **Content Validation**: Safe content caching
- **Header Security**: Secure cache headers

### Best Practices

- **Regular Updates**: Keep plugin updated
- **Monitor Access**: Check cache directory access
- **Secure Headers**: Use appropriate cache headers
- **Content Validation**: Ensure safe content caching

## Hooks and Filters

### Actions
- `sc_before_cache`: Fires before caching content
- `sc_after_cache`: Fires after caching content
- `sc_cache_cleared`: Fires after cache is cleared

### Filters
- `sc_cache_duration`: Modify default cache duration
- `sc_excluded_pages`: Add custom page exclusions
- `sc_excluded_user_agents`: Add custom user agent exclusions
- `sc_cache_key`: Modify cache key generation

## Development

### Adding Custom Exclusions
```php
add_filter('sc_excluded_pages', function($pages) {
    $pages[] = 123; // Add page ID 123
    return $pages;
});
```

### Modifying Cache Duration
```php
add_filter('sc_cache_duration', function($duration) {
    return 7200; // 2 hours
});
```

### Custom Cache Key
```php
add_filter('sc_cache_key', function($key, $request_uri) {
    return md5($request_uri . $_SERVER['HTTP_HOST']);
}, 10, 2);
```

## Requirements

- WordPress 5.0 or higher
- PHP 7.4 or higher
- Write permissions to `/wp-content/cache/`
- Sufficient disk space for cache files

## Comparison with Other Cache Plugins

### Advantages

- **Simplicity**: Easy to understand and configure
- **Lightweight**: Minimal resource usage
- **Reliability**: Stable, predictable behavior
- **Transparency**: Clear cache operations
- **No Bloat**: Focused on core functionality

### When to Use

- **Simple Sites**: Basic WordPress sites
- **Performance Focus**: Sites needing speed
- **Reliability**: Sites requiring stable caching
- **Learning**: Understanding cache concepts
- **Customization**: Sites needing simple cache control

## Changelog

### Version 1.0.0
- Initial release
- File-based caching system
- Configurable cache duration
- Page and user agent exclusions
- Cache statistics and monitoring
- Automatic cache invalidation
- Simple admin interface
- Performance optimization

## Support

For support, feature requests, or bug reports, please create an issue in the GitHub repository.

## License

This plugin is licensed under the GPL v2 or later.
