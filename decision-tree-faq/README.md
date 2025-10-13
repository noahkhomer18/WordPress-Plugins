# Decision Tree FAQ Plugin

A WordPress plugin that creates interactive decision trees and guided FAQs with a visual builder, conditional logic, and back buttons.

## What it does

- **Visual Builder**: Drag-and-drop interface for creating decision trees
- **Conditional Logic**: Create branching paths based on user responses
- **Back Navigation**: Users can navigate back through their choices
- **Responsive Design**: Works on desktop and mobile devices
- **Shortcode Integration**: Easy embedding with `[decision_tree id="123"]`

## Why it matters

- **Better User Experience**: Guide users to the right information through logical paths
- **Reduced Support Load**: Self-service troubleshooting and FAQ navigation
- **Flexible Content**: Adapt to different user scenarios and needs
- **No Coding Required**: Visual builder makes it accessible to non-technical users

## Installation

1. Upload the `decision-tree-faq` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to 'Decision Trees' in the admin menu to start building

## Usage

### Creating a Decision Tree

1. Go to **Decision Trees** in your WordPress admin
2. Click **Add Question** to create your first question node
3. Click **Add Answer** to create answer nodes
4. Connect questions to answers by setting target options
5. Use drag-and-drop to position nodes visually
6. Click **Save Tree** when finished

### Displaying Trees

Use the shortcode to display your decision tree:

```
[decision_tree id="123" title="Customer Support"]
```

Replace `123` with your tree ID and customize the title as needed.

### Tree Structure

- **Questions**: Present options to users, can branch to other questions or answers
- **Answers**: Final destinations that provide solutions or information
- **Options**: User choices that determine the next step in the tree
- **Navigation**: Built-in back button and progress tracking

## Features

### Visual Builder
- Drag-and-drop node positioning
- Real-time preview of tree structure
- Easy node editing with inline forms
- Connection management between nodes

### User Experience
- Smooth animations and transitions
- Mobile-responsive design
- Progress tracking
- Back navigation support
- Loading states and error handling

### Admin Features
- Tree management (create, edit, delete)
- Node type management (questions vs answers)
- Option configuration
- Tree data export/import

## Customization

### Styling
The plugin includes CSS classes for easy customization:
- `.dtf-tree-container` - Main container
- `.dtf-question` - Question nodes
- `.dtf-answer` - Answer nodes
- `.dtf-option-btn` - Option buttons
- `.dtf-navigation` - Navigation controls

### JavaScript API
Access the tree programmatically:

```javascript
// Navigate to a specific node
DTF.navigateToNode('container-id', 'node-id');

// Get current step
var currentStep = DTF.getCurrentStep();

// Reset tree
DTF.resetTree('container-id');
```

## Technical Details

### File Structure
```
decision-tree-faq/
├── decision-tree-faq.php          # Main plugin file
├── assets/
│   ├── admin-style.css           # Admin interface styles
│   ├── admin-script.js           # Admin builder functionality
│   ├── frontend-style.css        # Frontend display styles
│   └── frontend-script.js        # Frontend interaction logic
└── README.md                     # This file
```

### Database
- Uses custom post type `dtf_tree` for storing trees
- Tree data stored in post meta as JSON
- No additional database tables required

### Security
- Nonce verification for all AJAX requests
- Capability checks for admin functions
- Input sanitization and output escaping
- CSRF protection

## Requirements

- WordPress 5.0 or higher
- PHP 7.0 or higher
- jQuery (included with WordPress)

## Browser Support

- Chrome 60+
- Firefox 55+
- Safari 12+
- Edge 79+
- Mobile browsers (iOS Safari, Chrome Mobile)

## Troubleshooting

### Tree Not Loading
- Check that the tree ID is correct
- Verify the tree is published and not in trash
- Check browser console for JavaScript errors

### Styling Issues
- Ensure your theme doesn't override plugin styles
- Check for CSS conflicts with other plugins
- Verify responsive design on mobile devices

### Builder Not Working
- Check user permissions (admin access required)
- Verify JavaScript is enabled
- Check for plugin conflicts

## Support

For issues or feature requests, please check the plugin documentation or contact support.

## Changelog

### Version 1.0.0
- Initial release
- Visual drag-and-drop builder
- Question and answer node types
- Back navigation support
- Responsive design
- Shortcode integration
- Admin management interface
