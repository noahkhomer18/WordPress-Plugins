# DB Change Tracker Plugin

A WordPress plugin that tracks database changes between staging and production, allowing diffs and merges with git-style functionality.

## What it does

- **Database Snapshots**: Create point-in-time snapshots of your database
- **Change Tracking**: Monitor and log database changes automatically
- **Diff Comparison**: Compare snapshots to see what changed
- **Merge Functionality**: Apply changes from one environment to another
- **Export/Import**: Share snapshots between environments
- **Git-Style Workflow**: Familiar version control concepts for database changes

## Why it matters

- **Deployment Safety**: See exactly what changed between environments
- **Rollback Capability**: Quickly revert to previous database states
- **Team Collaboration**: Share database changes with team members
- **Audit Trail**: Track all database modifications for compliance
- **Conflict Resolution**: Identify and resolve database conflicts

## Installation

1. Upload the `db-change-tracker` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to 'DB Change Tracker' in the admin menu to configure

## Configuration

### Initial Setup

1. **Configure Tracked Tables**: Specify which database tables to monitor
2. **Set Retention Policy**: Choose how long to keep snapshots
3. **Enable Auto-Snapshots**: Automatically create snapshots on significant changes

### Table Configuration

Add tables to track in the settings:
```
wp_posts
wp_options
wp_users
wp_postmeta
wp_usermeta
```

## Usage

### Creating Snapshots

1. **Manual Snapshot**: Go to DB Change Tracker → Create New Snapshot
2. **Auto Snapshot**: Enable automatic snapshots for significant changes
3. **Scheduled Snapshots**: Set up regular snapshot creation

### Comparing Snapshots

1. Go to **Compare** in the admin menu
2. Select base snapshot and comparison snapshot
3. Review the differences
4. Choose which changes to apply

### Exporting/Importing

1. **Export**: Download snapshot data as JSON
2. **Import**: Upload snapshot data from another environment
3. **Share**: Send snapshots to team members or other environments

## Features

### Snapshot Management
- **Create Snapshots**: Point-in-time database captures
- **View Snapshots**: Browse all available snapshots
- **Delete Snapshots**: Remove old snapshots to save space
- **Snapshot Details**: View size, table count, and record count

### Change Tracking
- **Automatic Tracking**: Monitor changes to tracked tables
- **Change Logging**: Record what changed and when
- **User Attribution**: Track who made changes
- **Change Types**: Identify additions, modifications, and deletions

### Comparison Tools
- **Visual Diff**: Side-by-side comparison of snapshots
- **Change Summary**: Overview of all differences
- **Table-Level Changes**: See which tables changed
- **Record-Level Changes**: See individual record modifications

### Merge Operations
- **Selective Merging**: Choose which changes to apply
- **Conflict Resolution**: Handle conflicting changes
- **Rollback Support**: Undo merge operations
- **Validation**: Ensure data integrity after merges

## Technical Details

### File Structure
```
db-change-tracker/
├── db-change-tracker.php        # Main plugin file
├── assets/
│   ├── admin-style.css         # Admin interface styles
│   └── admin-script.js         # Admin functionality
└── README.md                   # This file
```

### Database Schema
The plugin creates a custom table for storing snapshots:
```sql
CREATE TABLE wp_dct_snapshots (
    id mediumint(9) NOT NULL AUTO_INCREMENT,
    name varchar(255) NOT NULL,
    description text,
    created_at datetime DEFAULT CURRENT_TIMESTAMP,
    size bigint(20) DEFAULT 0,
    table_count int(11) DEFAULT 0,
    record_count int(11) DEFAULT 0,
    data longtext,
    PRIMARY KEY (id)
);
```

### Tracked Changes
The plugin monitors changes to:
- **Posts**: Create, update, delete operations
- **Terms**: Category and tag changes
- **Options**: WordPress settings changes
- **Users**: User account modifications
- **Custom Tables**: Any specified custom tables

## Security

### Data Protection
- **Encryption**: Sensitive data is encrypted in snapshots
- **Access Control**: Admin-only access to snapshot management
- **Nonce Verification**: All AJAX requests are secured
- **Input Sanitization**: All user input is sanitized

### Privacy Considerations
- **Data Retention**: Configurable snapshot retention periods
- **Data Export**: Control over what data is included in exports
- **Access Logging**: Track who accessed snapshot data
- **Audit Trail**: Complete log of all operations

## Performance

### Optimization Features
- **Incremental Snapshots**: Only capture changed data
- **Compression**: Compress snapshot data to save space
- **Background Processing**: Create snapshots in the background
- **Cleanup**: Automatic removal of old snapshots

### Best Practices
- **Selective Tracking**: Only track essential tables
- **Regular Cleanup**: Remove old snapshots regularly
- **Monitor Size**: Keep an eye on snapshot storage usage
- **Test Restores**: Regularly test snapshot restoration

## Troubleshooting

### Common Issues

#### Snapshots Not Creating
- Check database permissions
- Verify table names are correct
- Ensure sufficient disk space
- Check for plugin conflicts

#### Comparison Failures
- Verify both snapshots exist
- Check for data corruption
- Ensure sufficient memory
- Review error logs

#### Import/Export Issues
- Verify file format (JSON)
- Check file size limits
- Ensure proper permissions
- Validate data integrity

### Debug Mode
Enable debug mode for detailed logging:
```php
// Add to wp-config.php
define('DCT_DEBUG', true);
```

## Requirements

- WordPress 5.0 or higher
- PHP 7.0 or higher
- MySQL 5.6 or higher
- Sufficient disk space for snapshots
- Admin user permissions

## Browser Support

- Chrome 60+
- Firefox 55+
- Safari 12+
- Edge 79+

## API Integration

### Hooks and Filters
```php
// Before snapshot creation
add_action('dct_before_snapshot', function($snapshot_data) {
    // Custom logic before snapshot
});

// After snapshot creation
add_action('dct_after_snapshot', function($snapshot_id) {
    // Custom logic after snapshot
});

// Modify tracked tables
add_filter('dct_tracked_tables', function($tables) {
    // Add or remove tables
    return $tables;
});
```

### Custom Functions
```php
// Create snapshot programmatically
$snapshot_id = dct_create_snapshot('My Snapshot', 'Description');

// Compare snapshots
$comparison = dct_compare_snapshots($base_id, $compare_id);

// Export snapshot
$export_data = dct_export_snapshot($snapshot_id);
```

## Support

For issues or feature requests, please check the plugin documentation or contact support.

## Changelog

### Version 1.0.0
- Initial release
- Database snapshot functionality
- Change tracking and comparison
- Export/import capabilities
- Admin interface for management
- Git-style workflow implementation
