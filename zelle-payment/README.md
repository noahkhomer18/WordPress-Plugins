# Zelle Payment Plugin

A Zelle payment processor for WordPress and WooCommerce. Simple, reliable, and not overly complicated payment gateway integration.

## Overview

This plugin was created based on a Reddit request: "A Zelle payment processor for WordPress would be a huge hit." It provides a straightforward way to accept payments via Zelle without the complexity of traditional payment gateways.

## Features

- **Simple Integration**: Easy setup with WooCommerce
- **Payment Verification**: Customers can verify their payments after sending
- **Email Instructions**: Automatic payment instructions via email
- **Responsive Design**: Works on all devices
- **Admin Dashboard**: Easy configuration and management
- **Security**: Secure payment processing with nonce verification
- **Accessibility**: Full keyboard navigation and screen reader support

## Installation

1. Upload the plugin files to `/wp-content/plugins/zelle-payment/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to WooCommerce > Settings > Payments
4. Enable and configure the Zelle Payment gateway

## Configuration

### Required Settings

- **Zelle Email**: The email address associated with your Zelle account
- **Zelle Name**: The name associated with your Zelle account (optional)

### Optional Settings

- **Payment Verification**: Enable automatic payment verification
- **Email Instructions**: Send payment instructions via email
- **Order Status**: Choose the order status after payment verification

## How It Works

1. **Customer Checkout**: Customer selects Zelle Payment as their payment method
2. **Order Creation**: Order is created with "On Hold" status
3. **Payment Instructions**: Customer receives detailed payment instructions
4. **Payment Verification**: Customer can verify their payment after sending
5. **Order Completion**: Order status is updated to "Processing" or "Completed"

## Payment Instructions

The plugin provides customers with:

- **Payment Details**: Order amount, Zelle email, and Zelle name
- **Step-by-Step Guide**: How to send payment via Zelle
- **Verification Process**: How to verify payment after sending
- **Support Information**: Contact details for assistance

## Technical Details

### File Structure

```
zelle-payment/
├── zelle-payment.php          # Main plugin file
├── includes/
│   └── class-zelle-gateway.php  # Payment gateway class
├── assets/
│   ├── frontend-style.css    # Frontend styles
│   ├── frontend-script.js    # Frontend JavaScript
│   ├── admin-style.css       # Admin styles
│   └── admin-script.js       # Admin JavaScript
└── README.md                 # This file
```

### Hooks and Filters

- `woocommerce_payment_gateways` - Add gateway to WooCommerce
- `woocommerce_checkout_process` - Validate checkout
- `woocommerce_thankyou_zelle_payment` - Thank you page
- `wp_ajax_zp_verify_payment` - Payment verification
- `wp_ajax_zp_send_payment_instructions` - Email instructions

### Database

The plugin uses WordPress options to store settings:
- `zelle_payment_email` - Zelle email address
- `zelle_payment_name` - Zelle name
- `zelle_payment_instructions` - Payment instructions

## Security

- **Nonce Verification**: All AJAX requests are protected with nonces
- **Input Validation**: All user inputs are validated and sanitized
- **Output Escaping**: All outputs are properly escaped
- **Permission Checks**: Admin functions require proper permissions

## Performance

- **Lazy Loading**: Images are loaded only when needed
- **Minified Assets**: CSS and JavaScript are optimized
- **Caching**: Settings are cached for better performance
- **Debounced Events**: Window resize events are debounced

## Accessibility

- **Keyboard Navigation**: Full keyboard support
- **Screen Reader Support**: ARIA labels and descriptions
- **High Contrast**: Support for high contrast mode
- **Reduced Motion**: Respects user's motion preferences

## Browser Support

- **Modern Browsers**: Chrome, Firefox, Safari, Edge
- **Mobile Browsers**: iOS Safari, Chrome Mobile
- **Legacy Support**: Internet Explorer 11+ (with polyfills)

## Troubleshooting

### Common Issues

1. **Gateway Not Showing**: Ensure WooCommerce is active
2. **Payment Not Verified**: Check Zelle email configuration
3. **Email Not Sending**: Check WordPress email settings
4. **Styling Issues**: Clear any caching plugins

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
- **Integration Tests**: Test with WooCommerce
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
- Basic payment gateway functionality
- Payment verification system
- Email instructions
- Admin dashboard
- Responsive design
- Accessibility features

## Roadmap

- **Zelle API Integration**: Real-time payment verification
- **Multiple Currencies**: Support for different currencies
- **Payment Analytics**: Detailed payment reports
- **Mobile App**: Dedicated mobile app for payment management
- **Webhook Support**: Real-time payment notifications

## Credits

Based on Reddit request: "A Zelle payment processor for WordPress would be a huge hit."

## Disclaimer

This plugin is for educational and development purposes. For production use, ensure compliance with Zelle's terms of service and applicable regulations.
