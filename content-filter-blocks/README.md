# Content Filter Blocks Plugin

A WordPress plugin that allows front-end filtering of posts by category, taxonomy, and other criteria without page refresh using AJAX for Query blocks.

## What it does

- **AJAX Filtering**: Filter posts without page reloads for smooth user experience
- **Multiple Criteria**: Filter by categories, tags, date ranges, search terms, and custom fields
- **Block Editor Support**: Gutenberg blocks for easy integration
- **Shortcode Support**: Use shortcodes for flexible placement
- **Responsive Design**: Works perfectly on desktop and mobile devices
- **Customizable Templates**: Multiple display styles and layouts

## Why it matters

- **Better User Experience**: No page refreshes when filtering content
- **Improved Performance**: AJAX requests are faster than full page loads
- **Flexible Integration**: Works with any theme and page builder
- **SEO Friendly**: Maintains clean URLs and proper pagination
- **Accessibility**: Keyboard navigation and screen reader support

## Installation

1. Upload the `content-filter-blocks` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Use the blocks in the Gutenberg editor or add shortcodes to your content

## Usage

### Gutenberg Blocks

1. **Content Filter Block**: Add a filter form to your page
   - Go to the block editor
   - Search for "Content Filter" or "Filtered Posts"
   - Add the block and configure the settings

2. **Filtered Posts Block**: Display posts that can be filtered
   - Add the "Filtered Posts" block
   - Configure post type, posts per page, and template
   - The posts will automatically respond to filter changes

### Shortcodes

#### Filter Form
```
[content_filter post_type="post" taxonomies="category,tag" search="true" date="true" order="true" style="default"]
```

#### Posts Display
```
[filtered_posts post_type="post" posts_per_page="10" template="default"]
```

### Shortcode Parameters

#### Content Filter Shortcode
- `post_type`: Post type to filter (default: 'post')
- `taxonomies`: Comma-separated list of taxonomies to include
- `search`: Show search field (true/false)
- `date`: Show date filters (true/false)
- `order`: Show sort options (true/false)
- `style`: Display style (default, minimal, card)

#### Filtered Posts Shortcode
- `post_type`: Post type to display (default: 'post')
- `posts_per_page`: Number of posts per page (default: 10)
- `template`: Display template (default, grid, list)

## Features

### Filter Options
- **Search**: Text search across post titles and content
- **Categories**: Filter by post categories
- **Tags**: Filter by post tags
- **Date Range**: Filter by publication date
- **Sort Options**: Sort by date, title, author, comments, or random
- **Custom Fields**: Filter by custom field values

### Display Options
- **Grid Layout**: Responsive grid of post cards
- **List Layout**: Vertical list of posts
- **Custom Templates**: Create your own display templates
- **Pagination**: Navigate through multiple pages of results
- **Loading States**: Smooth loading animations

### Styling
- **Default Style**: Clean, modern design
- **Minimal Style**: Simplified, borderless design
- **Card Style**: Gradient background with card-like appearance
- **Custom CSS**: Easy to customize with CSS classes

## Customization

### CSS Classes
The plugin provides CSS classes for easy customization:

```css
/* Main containers */
.cfb-filter-container
.cfb-posts-container

/* Filter form elements */
.cfb-filter-form
.cfb-filter-group
.cfb-filter-btn
.cfb-reset-btn

/* Post display */
.cfb-post-item
.cfb-post-title
.cfb-post-excerpt
.cfb-post-meta

/* Pagination */
.cfb-pagination
.cfb-page-btn
```

### JavaScript API
Access the filter functionality programmatically:

```javascript
// Apply filters
CFB.applyFilters({
    search: 'keyword',
    category: 'news'
});

// Reset filters
CFB.resetFilters();

// Get current filters
var filters = CFB.getCurrentFilters();

// Set page
CFB.setPage(2);
```

### Hooks and Filters
```php
// Modify filter query
add_filter('cfb_filter_query', function($query_args, $filters) {
    // Custom query modifications
    return $query_args;
}, 10, 2);

// Custom post template
add_filter('cfb_post_template', function($template, $post, $template_name) {
    // Custom template logic
    return $template;
}, 10, 3);
```

## Technical Details

### File Structure
```
content-filter-blocks/
├── content-filter-blocks.php     # Main plugin file
├── assets/
│   ├── frontend-style.css        # Frontend styles
│   ├── frontend-script.js        # Frontend JavaScript
│   ├── block-editor.js           # Gutenberg block editor
│   └── block-editor.css         # Block editor styles
└── README.md                     # This file
```

### AJAX Endpoints
- `cfb_filter_posts`: Filter and retrieve posts
- `cfb_get_taxonomies`: Get available taxonomies for a post type

### Database
- Uses standard WordPress queries
- No additional database tables required
- Leverages existing post meta and taxonomy tables

## Performance

### Optimization Features
- **AJAX Caching**: Caches filter results for better performance
- **Lazy Loading**: Loads posts as needed
- **Debounced Search**: Reduces server requests during typing
- **Efficient Queries**: Optimized database queries

### Best Practices
- Use appropriate `posts_per_page` limits
- Enable caching for better performance
- Optimize images for faster loading
- Consider using a CDN for static assets

## Browser Support

- Chrome 60+
- Firefox 55+
- Safari 12+
- Edge 79+
- Mobile browsers (iOS Safari, Chrome Mobile)

## Troubleshooting

### Common Issues

#### Filters Not Working
- Check that JavaScript is enabled
- Verify AJAX endpoints are accessible
- Check browser console for errors

#### Posts Not Displaying
- Verify post type exists and has published posts
- Check that taxonomies are properly configured
- Ensure user has permission to view posts

#### Styling Issues
- Check for CSS conflicts with theme
- Verify plugin styles are loading
- Test with default WordPress theme

### Debug Mode
Enable debug mode to see detailed error messages:

```php
// Add to wp-config.php
define('CFB_DEBUG', true);
```

## Requirements

- WordPress 5.0 or higher
- PHP 7.0 or higher
- jQuery (included with WordPress)
- Modern browser with JavaScript enabled

## Security

- Nonce verification for all AJAX requests
- Input sanitization and output escaping
- Capability checks for admin functions
- SQL injection prevention through WordPress APIs

## Support

For issues or feature requests, please check the plugin documentation or contact support.

## Changelog

### Version 1.0.0
- Initial release
- Gutenberg block support
- AJAX filtering functionality
- Multiple filter criteria
- Responsive design
- Shortcode support
- Customizable templates
