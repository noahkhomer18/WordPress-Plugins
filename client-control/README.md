# Client Control Plugin

A more tongue-in-cheek request, but it reflects real pain points. "The one that makes clients pay on time and not change scope halfway through the project."

## Overview

This plugin was created based on a Reddit request: "The one that makes clients pay on time and not change scope halfway through the project." While humorous in nature, it addresses real pain points in client management and project delivery.

## Features

- **Client Management**: Comprehensive client and project tracking
- **Payment Reminders**: Automated payment reminders and tracking
- **Scope Change Detection**: Monitor and track scope changes
- **Deadline Alerts**: Proactive deadline management
- **Communication Log**: Track all client communications
- **Budget Tracking**: Monitor project budgets and costs
- **Invoice Generation**: Create and send invoices
- **Client Portal**: Self-service portal for clients
- **Automated Notifications**: Smart reminders and alerts
- **Project Statistics**: Real-time project metrics

## Installation

1. Upload the plugin files to `/wp-content/plugins/client-control/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to Tools > Client Control to start managing clients

## Usage

### Adding Clients

1. **Client Information**: Name, email, project details
2. **Project Settings**: Budget, deadline, payment terms
3. **Communication Preferences**: How to contact the client
4. **Project Status**: Track progress and milestones

### Payment Management

- **Payment Tracking**: Monitor payment status and due dates
- **Automated Reminders**: Send payment reminders automatically
- **Late Payment Fees**: Apply fees for overdue payments
- **Invoice Generation**: Create professional invoices
- **Payment History**: Track all payment transactions

### Scope Change Management

- **Change Detection**: Automatically detect scope changes
- **Change Tracking**: Log all scope modifications
- **Cost Calculation**: Calculate additional costs
- **Approval Workflow**: Get client approval for changes
- **Change History**: Complete audit trail

### Communication Management

- **Communication Log**: Track all client interactions
- **Email Integration**: Send emails directly from the plugin
- **Meeting Notes**: Record meeting discussions
- **Follow-up Reminders**: Automated follow-up scheduling
- **Communication Templates**: Pre-written message templates

## Client Portal

### Features

- **Project Status**: Real-time project progress
- **Payment Status**: Current payment information
- **Scope Changes**: Recent project modifications
- **Communication History**: All client communications
- **Document Access**: Project documents and files
- **Feedback System**: Submit feedback and requests

### Access

Clients can access their portal through:
- Direct link sent via email
- Login page with client credentials
- Embedded portal on your website
- Mobile-responsive interface

## Settings

### General Settings

- **Enable Client Control**: Toggle plugin functionality
- **Client Portal**: Enable/disable client portal
- **Payment Tracking**: Track payment status
- **Scope Tracking**: Monitor scope changes
- **Communication Log**: Log all communications
- **Deadline Tracking**: Track project deadlines
- **Budget Tracking**: Monitor project budgets

### Reminder Settings

- **Reminder Frequency**: Daily, weekly, or monthly
- **Payment Reminder Days**: Days before due date
- **Deadline Alerts**: Days before deadline
- **Scope Change Notifications**: Immediate or batched
- **Communication Reminders**: Follow-up scheduling

### Fee Settings

- **Change Request Fee**: Cost for scope changes
- **Late Payment Fee**: Penalty for late payments
- **Rush Fee**: Additional cost for rush requests
- **Administrative Fee**: General administrative costs

## Templates

### Reminder Templates

- **Payment Reminder**: Template for payment reminders
- **Scope Change Warning**: Template for scope change notifications
- **Deadline Alert**: Template for deadline reminders
- **Custom Templates**: Create your own message templates

### Invoice Templates

- **Professional Invoice**: Clean, professional design
- **Detailed Invoice**: Itemized breakdown
- **Simple Invoice**: Basic invoice format
- **Custom Invoice**: Branded invoice design

## Technical Details

### File Structure

```
client-control/
├── client-control.php          # Main plugin file
├── assets/
│   ├── admin-style.css        # Admin styles
│   ├── admin-script.js       # Admin JavaScript
│   ├── frontend-style.css    # Frontend styles
│   └── frontend-script.js    # Frontend JavaScript
└── README.md                 # This file
```

### Database Tables

The plugin creates the following database entries:

- `client_control_options` - Plugin settings
- `client_control_data` - Client and project data

### Hooks and Filters

- `cc_save_client` - AJAX handler for saving clients
- `cc_get_client_data` - AJAX handler for client data
- `cc_send_reminder` - AJAX handler for reminders
- `cc_track_scope_change` - AJAX handler for scope changes
- `cc_generate_invoice` - AJAX handler for invoices

### Security

- **Permission Checks**: Requires manage_options capability
- **Nonce Verification**: All AJAX requests are protected
- **Input Sanitization**: All inputs are sanitized
- **Output Escaping**: All outputs are properly escaped
- **Data Validation**: Comprehensive input validation

## Best Practices

### Client Management

1. **Set Clear Expectations**: Define project scope upfront
2. **Document Everything**: Keep detailed records
3. **Communicate Regularly**: Maintain open communication
4. **Track Changes**: Log all scope modifications
5. **Follow Up**: Proactive client engagement

### Payment Management

1. **Clear Terms**: Define payment terms clearly
2. **Timely Invoicing**: Send invoices promptly
3. **Follow Up**: Track payment status
4. **Late Fees**: Apply fees consistently
5. **Payment Methods**: Offer multiple payment options

### Scope Management

1. **Change Process**: Define change request process
2. **Approval Workflow**: Get client approval
3. **Cost Impact**: Calculate additional costs
4. **Timeline Impact**: Assess schedule changes
5. **Documentation**: Record all changes

## Troubleshooting

### Common Issues

1. **Reminders Not Sending**: Check email configuration
2. **Portal Access Issues**: Verify client credentials
3. **Data Not Saving**: Check database permissions
4. **Template Issues**: Verify template syntax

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
- **Integration Tests**: Test with different client scenarios
- **User Acceptance Tests**: Test with real clients
- **Performance Tests**: Check plugin performance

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
- Client management system
- Payment tracking and reminders
- Scope change detection
- Communication logging
- Client portal
- Automated notifications
- Project statistics

## Roadmap

- **Advanced Analytics**: Detailed project analytics
- **Integration**: Connect with other tools
- **Mobile App**: Dedicated mobile application
- **API**: REST API for external integrations
- **Automation**: Advanced workflow automation

## Credits

Based on Reddit request: "The one that makes clients pay on time and not change scope halfway through the project."

## Disclaimer

This plugin is for educational and development purposes. For production use, ensure proper testing and client communication.
