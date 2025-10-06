# CSS Animations Plugin

A plugin to globally enable/disable or configure CSS animations across the site via UI — for those wanting visual flair without manually coding it each time.

## Overview

This plugin was created based on a Reddit request: "... allow me to instantly apply site-wide CSS animation … and it'll apply to every page and every post." It provides a comprehensive solution for managing CSS animations across your entire WordPress site.

## Features

- **Global Animation Control**: Enable/disable animations site-wide
- **Multiple Animation Types**: Fade, slide, bounce, pulse, shake, zoom, rotate, flip
- **Customizable Settings**: Duration, delay, timing, direction, iteration
- **Animation Categories**: Hover effects, scroll animations, button animations, form animations, image animations, text animations, page transitions
- **Custom CSS Support**: Add your own custom animations
- **Accessibility**: Respects reduced motion preferences
- **Mobile Support**: Control animations on mobile devices
- **Performance Optimized**: Efficient animation handling
- **Admin Dashboard**: Easy configuration and preview

## Installation

1. Upload the plugin files to `/wp-content/plugins/css-animations/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to Settings > CSS Animations to configure

## Configuration

### General Settings

- **Enable Animations**: Toggle all animations on/off
- **Animation Type**: Choose default animation type
- **Duration**: Set animation duration (e.g., 0.5s, 1s, 2s)
- **Delay**: Set animation delay (e.g., 0s, 0.2s, 1s)
- **Timing**: Choose animation timing function

### Animation Types

- **Hover Effects**: Animations on hover
- **Scroll Animations**: Animations triggered by scrolling
- **Button Animations**: Button hover and click effects
- **Form Animations**: Form field focus and validation effects
- **Image Animations**: Image hover and loading effects
- **Text Animations**: Text reveal and typing effects
- **Page Transitions**: Page load animations

### Advanced Settings

- **Custom CSS**: Add your own animation styles
- **Exclude Elements**: CSS selectors to exclude from animations
- **Include Elements**: CSS selectors to include in animations
- **Mobile Animations**: Enable/disable on mobile devices
- **Reduced Motion**: Respect user's motion preferences

## Usage

### Basic Implementation

The plugin automatically applies animations to elements with specific CSS classes:

```html
<!-- Hover effect -->
<div class="ca-hover-effect">Hover me!</div>

<!-- Scroll animation -->
<div class="ca-scroll-animation">Scroll to see me!</div>

<!-- Button animation -->
<button class="ca-button-animation">Click me!</button>

<!-- Form animation -->
<input type="text" class="ca-form-animation" placeholder="Enter text">

<!-- Image animation -->
<img src="image.jpg" class="ca-image-animation" alt="Image">

<!-- Text animation -->
<div class="ca-text-animation">Animated text</div>
```

### Advanced Usage

#### Staggered Animations

```html
<ul class="ca-stagger-list">
    <li class="ca-stagger-1">Item 1</li>
    <li class="ca-stagger-2">Item 2</li>
    <li class="ca-stagger-3">Item 3</li>
</ul>
```

#### Scroll-triggered Animations

```html
<div class="ca-scroll-fade">Fades in on scroll</div>
<div class="ca-scroll-slide-left">Slides in from left</div>
<div class="ca-scroll-slide-right">Slides in from right</div>
<div class="ca-scroll-zoom">Zooms in on scroll</div>
```

#### Text Animations

```html
<div class="ca-text-reveal">Text with reveal effect</div>
<div class="ca-text-typing">Typing animation</div>
```

#### Image Effects

```html
<div class="ca-image-zoom-on-hover">
    <img src="image.jpg" alt="Image">
</div>
```

#### Button Effects

```html
<button class="ca-button-ripple">Ripple effect</button>
<button class="ca-loading-button">Loading animation</button>
```

#### Form Effects

```html
<div class="ca-form-floating-label">
    <input type="text" id="name" placeholder=" ">
    <label for="name">Name</label>
</div>
```

#### Card Effects

```html
<div class="ca-card">Card with hover effect</div>
<div class="ca-card-flip">
    <div class="ca-card-flip-inner">
        <div class="ca-card-flip-front">Front</div>
        <div class="ca-card-flip-back">Back</div>
    </div>
</div>
```

## Technical Details

### File Structure

```
css-animations/
├── css-animations.php          # Main plugin file
├── assets/
│   ├── frontend-style.css     # Frontend styles
│   ├── frontend-script.js     # Frontend JavaScript
│   ├── admin-style.css        # Admin styles
│   └── admin-script.js        # Admin JavaScript
└── README.md                  # This file
```

### CSS Classes

The plugin provides numerous CSS classes for different animation effects:

- **Base Classes**: `ca-hover-effect`, `ca-scroll-animation`, `ca-button-animation`
- **Form Classes**: `ca-form-animation`, `ca-form-floating-label`
- **Image Classes**: `ca-image-animation`, `ca-image-zoom-on-hover`
- **Text Classes**: `ca-text-animation`, `ca-text-reveal`, `ca-text-typing`
- **Utility Classes**: `ca-fade-in`, `ca-slide-in`, `ca-bounce-in`, etc.

### JavaScript API

The plugin provides JavaScript functions for advanced control:

```javascript
// Initialize animations
initAnimations();

// Update animation settings
updateAnimationSettings(settings);

// Add custom animation
addCustomAnimation(element, animation);

// Remove animation
removeAnimation(element);
```

### Hooks and Filters

- `ca_animation_settings` - Filter animation settings
- `ca_custom_animations` - Add custom animations
- `ca_animation_classes` - Modify animation classes
- `ca_animation_scripts` - Add custom scripts

## Performance

### Optimization Features

- **Lazy Loading**: Images are loaded only when needed
- **Debounced Events**: Scroll and resize events are debounced
- **RequestAnimationFrame**: Smooth animations using RAF
- **Intersection Observer**: Efficient scroll detection
- **Reduced Motion**: Respects user preferences

### Best Practices

1. **Use sparingly**: Don't animate everything
2. **Test performance**: Check on slower devices
3. **Respect preferences**: Honor reduced motion settings
4. **Mobile optimization**: Consider mobile performance
5. **Accessibility**: Ensure animations don't interfere with usability

## Accessibility

### Features

- **Reduced Motion**: Automatically disables animations for users who prefer reduced motion
- **Keyboard Navigation**: Full keyboard support
- **Screen Reader Support**: ARIA labels and descriptions
- **High Contrast**: Support for high contrast mode
- **Focus Management**: Proper focus handling

### Implementation

```css
@media (prefers-reduced-motion: reduce) {
    .ca-hover-effect,
    .ca-scroll-animation,
    .ca-button-animation {
        animation: none !important;
        transition: none !important;
    }
}
```

## Browser Support

- **Modern Browsers**: Chrome, Firefox, Safari, Edge
- **Mobile Browsers**: iOS Safari, Chrome Mobile
- **Legacy Support**: Internet Explorer 11+ (with polyfills)

## Troubleshooting

### Common Issues

1. **Animations not working**: Check if animations are enabled
2. **Performance issues**: Reduce animation complexity
3. **Mobile problems**: Check mobile animation settings
4. **Accessibility issues**: Ensure reduced motion is respected

### Debug Mode

Enable WordPress debug mode to see detailed error messages:

```php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
```

## Development

### Local Development

1. Clone the repository
2. Install dependencies: `npm install`
3. Build assets: `npm run build`
4. Activate the plugin in WordPress

### Testing

- **Unit Tests**: Run `npm test`
- **Integration Tests**: Test with different themes
- **Browser Tests**: Test across different browsers
- **Performance Tests**: Check animation performance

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
- Global animation control
- Multiple animation types
- Custom CSS support
- Accessibility features
- Mobile optimization
- Performance optimizations

## Roadmap

- **Animation Builder**: Visual animation builder
- **Preset Library**: Pre-built animation presets
- **A/B Testing**: Test different animations
- **Analytics**: Track animation performance
- **Export/Import**: Share animation configurations

## Credits

Based on Reddit request: "... allow me to instantly apply site-wide CSS animation … and it'll apply to every page and every post."

## Disclaimer

This plugin is for educational and development purposes. For production use, ensure proper testing and performance optimization.
