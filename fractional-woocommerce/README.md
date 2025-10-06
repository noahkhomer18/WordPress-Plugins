# Fractional WooCommerce Plugin

**Based on Reddit Request:** "Like woo composite products but be able to totally control order quantity, i.e. let someone order 1.5 of an item within composite products!"

## Description

The Fractional WooCommerce plugin enables fractional quantities in WooCommerce products, allowing customers to order decimal quantities like 1.5, 2.25, or 0.75 of a product. Perfect for weight-based products, fabric by length, liquid products, and bulk materials.

## Features

- **Fractional Quantities**: Enable decimal quantities for individual products
- **Configurable Limits**: Set minimum, maximum, and step quantities per product
- **Global Settings**: Default fractional quantity settings for all products
- **WooCommerce Integration**: Full integration with WooCommerce cart, checkout, and orders
- **Composite Products**: Support for WooCommerce composite products
- **Validation**: Real-time quantity validation with user-friendly error messages
- **Admin Interface**: Easy-to-use admin interface for managing fractional quantities
- **Frontend Enhancements**: Enhanced quantity inputs with visual indicators

## Installation

1. Upload the `fractional-woocommerce` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Ensure WooCommerce is installed and active
4. Navigate to WooCommerce > Fractional Quantities to configure settings

## Usage

### Global Settings

1. **Configure Defaults**:
   - Set decimal places (1-4)
   - Set default minimum quantity
   - Set default maximum quantity
   - Set default step quantity

2. **Save Settings**: Click "Save Settings" to apply global defaults

### Product Configuration

1. **Edit Product**: Go to Products > Edit Product
2. **Enable Fractional**: Check "Enable Fractional Quantities"
3. **Set Limits**: Configure minimum, maximum, and step quantities
4. **Save Product**: Update the product to save settings

### Common Use Cases

#### Weight-based Products
- **Coffee Beans**: Min: 0.25 kg, Max: 10 kg, Step: 0.25 kg
- **Spices**: Min: 0.1 kg, Max: 5 kg, Step: 0.1 kg
- **Bulk Materials**: Min: 0.5 kg, Max: 100 kg, Step: 0.5 kg

#### Fabric by Length
- **Fabric**: Min: 0.1 m, Max: 100 m, Step: 0.1 m
- **Ribbon**: Min: 0.25 m, Max: 50 m, Step: 0.25 m
- **Cord**: Min: 0.5 m, Max: 200 m, Step: 0.5 m

#### Liquid Products
- **Oils**: Min: 0.25 L, Max: 10 L, Step: 0.25 L
- **Cleaning Products**: Min: 0.5 L, Max: 20 L, Step: 0.5 L
- **Beverages**: Min: 0.33 L, Max: 5 L, Step: 0.33 L

## Configuration Options

### Global Settings

- **Decimal Places**: Number of decimal places to display (1-4)
- **Default Minimum Quantity**: Default minimum quantity for products
- **Default Maximum Quantity**: Default maximum quantity for products
- **Default Step Quantity**: Default quantity increment for products

### Product Settings

- **Enable Fractional Quantities**: Turn on fractional quantities for the product
- **Minimum Quantity**: Minimum quantity that can be ordered
- **Maximum Quantity**: Maximum quantity that can be ordered
- **Step Quantity**: Quantity increment (e.g., 0.25 for quarters)

### Step Quantity Examples

- **0.25**: Quarter increments (0.25, 0.5, 0.75, 1.0)
- **0.5**: Half increments (0.5, 1.0, 1.5, 2.0)
- **0.1**: Tenth increments (0.1, 0.2, 0.3, 0.4)
- **0.33**: Third increments (0.33, 0.66, 1.0, 1.33)

## Technical Details

### WooCommerce Integration

The plugin integrates with WooCommerce through:

- **Product Options**: Adds fractional quantity settings to product edit pages
- **Cart Validation**: Validates fractional quantities in cart
- **Checkout Validation**: Validates fractional quantities at checkout
- **Order Processing**: Handles fractional quantities in orders
- **Composite Products**: Supports WooCommerce composite products

### Validation System

The plugin includes comprehensive validation:

- **Minimum Quantity**: Ensures quantity meets minimum requirements
- **Maximum Quantity**: Ensures quantity doesn't exceed maximum
- **Step Quantity**: Ensures quantity is in correct increments
- **Real-time Validation**: Validates quantities as users type
- **Error Messages**: User-friendly error messages for validation failures

### Frontend Enhancements

- **Enhanced Inputs**: Improved quantity input fields
- **Visual Indicators**: Shows fractional quantity support
- **Step Hints**: Displays step quantity information
- **Validation Feedback**: Real-time validation feedback
- **Keyboard Support**: Arrow key support for quantity adjustment

## Hooks and Filters

### Actions
- `fw_before_quantity_validation`: Fires before quantity validation
- `fw_after_quantity_validation`: Fires after quantity validation
- `fw_quantity_validation_failed`: Fires when validation fails

### Filters
- `fw_fractional_quantity_enabled`: Modify fractional quantity enablement
- `fw_quantity_validation_rules`: Modify validation rules
- `fw_quantity_display_format`: Modify quantity display format

## Development

### Adding Custom Validation
```php
add_filter('fw_quantity_validation_rules', function($rules, $product) {
    // Add custom validation rules
    $rules['custom_rule'] = function($quantity) {
        return $quantity > 0;
    };
    return $rules;
}, 10, 2);
```

### Modifying Display Format
```php
add_filter('fw_quantity_display_format', function($format, $quantity) {
    return number_format($quantity, 2, ',', '.');
}, 10, 2);
```

### Custom Step Quantities
```php
add_filter('fw_step_quantity', function($step, $product) {
    if ($product->get_id() === 123) {
        return 0.25; // Quarter increments for specific product
    }
    return $step;
}, 10, 2);
```

## Requirements

- WordPress 5.0 or higher
- WooCommerce 3.0 or higher
- PHP 7.4 or higher
- MySQL 5.6 or higher

## Compatibility

### WooCommerce Features
- ✅ Simple Products
- ✅ Variable Products
- ✅ Composite Products
- ✅ Cart Functionality
- ✅ Checkout Process
- ✅ Order Management
- ✅ Product Variations

### Third-party Plugins
- ✅ WooCommerce Composite Products
- ✅ WooCommerce Subscriptions
- ✅ WooCommerce Memberships
- ✅ Most WooCommerce extensions

## Troubleshooting

### Common Issues

1. **Quantities Not Saving**:
   - Check if WooCommerce is active
   - Verify product permissions
   - Check for plugin conflicts

2. **Validation Errors**:
   - Verify quantity limits are set correctly
   - Check step quantity configuration
   - Ensure quantities are within limits

3. **Display Issues**:
   - Clear cache if using caching plugins
   - Check theme compatibility
   - Verify CSS is loading correctly

### Performance Tips

- **Use Appropriate Step Sizes**: Smaller steps increase validation overhead
- **Set Reasonable Limits**: Avoid extremely large maximum quantities
- **Monitor Validation**: Check validation performance on high-traffic sites
- **Cache Settings**: Cache product settings for better performance

## Security Considerations

- **Input Validation**: All quantity inputs are validated
- **Sanitization**: All user input is sanitized
- **Permission Checks**: Admin functions require proper permissions
- **Nonce Verification**: All forms use nonce verification

## Changelog

### Version 1.0.0
- Initial release
- Fractional quantity support for WooCommerce products
- Global and per-product configuration
- Real-time validation system
- Frontend enhancements
- Composite products support
- Admin interface
- Comprehensive documentation

## Support

For support, feature requests, or bug reports, please create an issue in the GitHub repository.

## License

This plugin is licensed under the GPL v2 or later.
