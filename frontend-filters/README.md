# Frontend Filters Plugin

**Based on Reddit Request:** "I would really like a feature that creates content filtering of posts in a query block … Preferably without having to refresh the page."

## Description

The Frontend Filters plugin provides lightweight post filtering on the frontend without full page reloads. It creates content filtering of posts in a query block with AJAX-powered filtering, making it easy for users to find the content they're looking for.

## Features

- **AJAX Filtering**: Filter posts without page reloads
- **Multiple Filter Types**: Categories, tags, custom taxonomies, date, search, and sort
- **Responsive Design**: Works on all device sizes
- **Smooth Animations**: Fade, slide, and scale animations for better UX
- **Pagination Support**: Navigate through filtered results
- **Shortcode Support**: Easy integration with shortcodes
- **Gutenberg Block**: Native Gutenberg block support
- **Customizable**: Highly customizable appearance and behavior
- **Performance Optimized**: Lightweight and fast loading

## Installation

1. Upload the `frontend-filters` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Use shortcodes or Gutenberg blocks to add filters to your pages

## Usage

### Shortcode Usage

#### Basic Filter
```
[frontend_filters post_type="post" posts_per_page="10"]
```

#### Advanced Filter
```
[frontend_filters 
    post_type="post" 
    posts_per_page="12" 
    show_filters="true" 
    show_pagination="true" 
    filter_animation="fade"
]
```

#### Individual Filter Controls
```
[ff_filter type="category" label="Categories" show_count="true"]
[ff_filter type="post_tag" label="Tags" show_count="true"]
[ff_filter type="date" label="Date"]
```

### Gutenberg Block

1. **Add Block**: In the Gutenberg editor, add the "Frontend Filters" block
2. **Configure Settings**: Set post type, posts per page, and other options
3. **Customize Appearance**: Choose filter types and layout options
4. **Publish**: Save and publish your page

### PHP Usage

```php
// Display filter in template
echo do_shortcode('[frontend_filters post_type="post" posts_per_page="10"]');

// Or use the class directly
$filter = new FrontendFilters();
echo $filter->render_filter(array(
    'post_type' => 'post',
    'posts_per_page' => 10,
    'show_filters' => true
));
```

## Configuration Options

### Basic Settings

- **Post Type**: Choose which post type to filter
- **Posts Per Page**: Number of posts to show per page
- **Show Filters**: Display filter controls
- **Show Pagination**: Display pagination controls
- **Filter Animation**: Choose animation type (fade, slide, scale)

### Filter Types

- **Categories**: Filter by post categories
- **Tags**: Filter by post tags
- **Custom Taxonomies**: Filter by any custom taxonomy
- **Date**: Filter by date ranges (today, this week, this month, etc.)
- **Search**: Text search through post content
- **Sort**: Sort by date, title, comment count, etc.

### Advanced Settings

- **Loading Text**: Custom loading message
- **No Results Text**: Custom no results message
- **AJAX Timeout**: Timeout for AJAX requests
- **Animation Duration**: Control animation speed

## Filter Types

### Category Filter
```
[ff_filter type="category" label="Categories" show_count="true"]
```

### Tag Filter
```
[ff_filter type="post_tag" label="Tags" show_count="true"]
```

### Custom Taxonomy Filter
```
[ff_filter type="product_category" label="Product Categories" show_count="true"]
```

### Date Filter
```
[ff_filter type="date" label="Date"]
```

### Search Filter
```
[ff_filter type="search" label="Search" placeholder="Search posts..."]
```

### Sort Filter
```
[ff_filter type="sort" label="Sort By"]
```

## Styling and Customization

### CSS Classes

The plugin provides extensive CSS classes for customization:

- `.ff-filter-container`: Main container
- `.ff-filter-controls`: Filter controls wrapper
- `.ff-filter-group`: Individual filter group
- `.ff-filter-select`: Select dropdowns
- `.ff-filter-input`: Text inputs
- `.ff-posts-container`: Posts grid container
- `.ff-post-item`: Individual post item
- `.ff-pagination`: Pagination controls

### Custom CSS Example

```css
/* Custom filter styling */
.ff-filter-container {
    max-width: 1200px;
    margin: 0 auto;
}

.ff-filter-controls {
    background: #f8f9fa;
    border-radius: 8px;
    padding: 20px;
}

.ff-post-item {
    background: #fff;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.ff-post-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}
```

### Theme Integration

The plugin is designed to work with any WordPress theme. It uses semantic HTML and follows WordPress coding standards.

## Performance Optimization

### AJAX Optimization

- **Debounced Filtering**: Prevents excessive AJAX requests
- **Caching**: Results are cached for better performance
- **Lazy Loading**: Images are lazy loaded for faster initial page load
- **Minimal DOM Updates**: Only updates necessary elements

### Database Optimization

- **Efficient Queries**: Uses WordPress query optimization
- **Indexed Fields**: Leverages database indexes
- **Query Caching**: Results are cached when possible

### Frontend Optimization

- **Minimal JavaScript**: Lightweight JavaScript implementation
- **CSS Optimization**: Efficient CSS with minimal overhead
- **Responsive Images**: Optimized image loading

## Accessibility Features

### Keyboard Navigation

- **Tab Navigation**: Full keyboard navigation support
- **Enter Key**: Apply filters with Enter key
- **Escape Key**: Clear all filters with Escape key

### Screen Reader Support

- **ARIA Labels**: Proper ARIA labels for screen readers
- **Semantic HTML**: Uses semantic HTML elements
- **Focus Management**: Proper focus management

### High Contrast Support

- **High Contrast Mode**: Supports high contrast mode
- **Focus Indicators**: Clear focus indicators
- **Color Contrast**: Meets accessibility color contrast requirements

## Browser Support

### Modern Browsers

- ✅ Chrome 60+
- ✅ Firefox 60+
- ✅ Safari 12+
- ✅ Edge 79+

### Mobile Browsers

- ✅ iOS Safari 12+
- ✅ Chrome Mobile 60+
- ✅ Samsung Internet 8+

### Internet Explorer

- ⚠️ IE 11 (limited support)
- ❌ IE 10 and below (not supported)

## Troubleshooting

### Common Issues

1. **Filters Not Working**:
   - Check if AJAX is enabled
   - Verify nonce is working
   - Check for JavaScript errors

2. **Styling Issues**:
   - Check for theme CSS conflicts
   - Verify CSS is loading correctly
   - Check for responsive design issues

3. **Performance Issues**:
   - Reduce posts per page
   - Enable caching
   - Check for plugin conflicts

### Debug Mode

Enable debug mode to see detailed information:

```php
// Add to wp-config.php
define('FF_DEBUG', true);
```

## Hooks and Filters

### Actions
- `ff_before_filter`: Fires before filtering posts
- `ff_after_filter`: Fires after filtering posts
- `ff_before_render`: Fires before rendering filter
- `ff_after_render`: Fires after rendering filter

### Filters
- `ff_query_args`: Modify query arguments
- `ff_post_html`: Modify post HTML output
- `ff_filter_options`: Modify filter options
- `ff_pagination_html`: Modify pagination HTML

## Development

### Adding Custom Filters

```php
add_filter('ff_filter_options', function($options) {
    $options['custom_filter'] = array(
        'label' => 'Custom Filter',
        'type' => 'select',
        'options' => array(
            'option1' => 'Option 1',
            'option2' => 'Option 2'
        )
    );
    return $options;
});
```

### Modifying Query Arguments

```php
add_filter('ff_query_args', function($args, $filters) {
    if (isset($filters['custom_filter'])) {
        $args['meta_query'] = array(
            array(
                'key' => 'custom_field',
                'value' => $filters['custom_filter']
            )
        );
    }
    return $args;
}, 10, 2);
```

### Custom Post HTML

```php
add_filter('ff_post_html', function($html, $post) {
    // Custom post HTML
    return $html;
}, 10, 2);
```

## Requirements

- WordPress 5.0 or higher
- PHP 7.4 or higher
- MySQL 5.6 or higher
- Modern web browser with JavaScript enabled

## Compatibility

### WordPress Features
- ✅ Gutenberg Editor
- ✅ Classic Editor
- ✅ Custom Post Types
- ✅ Custom Taxonomies
- ✅ WordPress Multisite

### Third-party Plugins
- ✅ WooCommerce
- ✅ Elementor
- ✅ Contact Form 7
- ✅ Most WordPress plugins

## Changelog

### Version 1.0.0
- Initial release
- AJAX-powered post filtering
- Multiple filter types support
- Shortcode and Gutenberg block support
- Responsive design
- Smooth animations
- Pagination support
- Accessibility features
- Performance optimizations

## Support

For support, feature requests, or bug reports, please create an issue in the GitHub repository.

## License

This plugin is licensed under the GPL v2 or later.
