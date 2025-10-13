# Auto Sync Git Plugin

A WordPress plugin that automatically syncs plugin updates from Git/GitHub repositories, including private repos, with conflict handling and versioning.

## What it does

- **GitHub Integration**: Connects to GitHub repositories using personal access tokens
- **Auto-Sync**: Automatically checks for and applies updates from configured repositories
- **Private Repo Support**: Works with private repositories using GitHub tokens
- **Conflict Handling**: Detects and manages conflicts during updates
- **Backup System**: Creates backups before applying updates
- **Sync Logging**: Tracks all sync operations with detailed logs

## Why it matters

- **Agency Efficiency**: Automatically deploy plugin updates across multiple sites
- **Version Control**: Keep plugins in sync with their Git repositories
- **Reduced Manual Work**: Eliminates manual zip uploads and updates
- **Better Security**: Use private repositories for proprietary plugins
- **Audit Trail**: Complete log of all sync operations for compliance

## Installation

1. Upload the `auto-sync-git` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to 'Auto Sync Git' in the admin menu to configure

## Configuration

### GitHub Token Setup

1. Go to GitHub → Settings → Developer settings → Personal access tokens
2. Generate a new token with `repo` scope for private repositories
3. Copy the token and paste it in the plugin settings

### Repository Configuration

1. Go to **Auto Sync Git** in your WordPress admin
2. Click **Add Plugin Repository** for each plugin you want to sync
3. Enter the repository details:
   - **Plugin Name**: Internal name for the plugin
   - **Repository**: GitHub repository in format `owner/repo`
   - **Branch**: Branch to sync from (usually `main` or `master`)

### Sync Settings

- **Sync Frequency**: Choose how often to check for updates (hourly, daily, weekly)
- **Auto-Update**: Automatically apply updates when changes are detected
- **Backup Before Update**: Create backups before applying updates

## Usage

### Manual Sync

1. Go to **Auto Sync Git** in your admin
2. Click **Manual Sync All** to sync all configured repositories
3. Check the **Sync Log** to see the results

### Monitoring

- **Sync Log**: View detailed logs of all sync operations
- **Status Indicators**: See the current status of each repository
- **Error Handling**: Get notified of any sync issues

## Features

### Repository Management
- Add multiple plugin repositories
- Configure different branches for each repository
- Test repository connections
- Remove repositories when no longer needed

### Sync Operations
- Automatic background syncing
- Manual sync triggers
- Conflict detection and resolution
- Rollback capabilities

### Logging and Monitoring
- Detailed sync logs with timestamps
- Success/failure status tracking
- Error message logging
- Historical sync data

### Security
- Secure token storage
- Nonce verification for all operations
- Capability checks for admin functions
- Input sanitization and validation

## Technical Details

### File Structure
```
auto-sync-git/
├── auto-sync-git.php          # Main plugin file
├── assets/
│   ├── admin-style.css        # Admin interface styles
│   └── admin-script.js        # Admin functionality
└── README.md                  # This file
```

### Database
- Settings stored in `wp_options` table
- Sync logs stored in `wp_options` table
- No additional database tables required

### Cron Jobs
- Uses WordPress cron for scheduled syncing
- Configurable sync frequency
- Automatic cleanup of old logs

## Security Considerations

### Token Security
- GitHub tokens are stored securely in WordPress options
- Tokens are not displayed in plain text in the admin
- Use tokens with minimal required permissions

### Repository Access
- Only repositories accessible with the provided token will be synced
- Private repositories require appropriate token permissions
- Public repositories can be synced without authentication

### Update Safety
- Backups are created before applying updates
- Conflict detection prevents data loss
- Rollback capabilities for failed updates

## Troubleshooting

### Connection Issues
- Verify GitHub token is valid and has correct permissions
- Check repository URL format (should be `owner/repo`)
- Ensure repository is accessible with the provided token

### Sync Failures
- Check sync logs for specific error messages
- Verify repository has recent commits
- Ensure WordPress has write permissions for plugin files

### Performance Issues
- Reduce sync frequency if experiencing performance issues
- Consider using webhooks for real-time updates
- Monitor server resources during sync operations

## Requirements

- WordPress 5.0 or higher
- PHP 7.0 or higher
- cURL extension enabled
- GitHub account with repository access
- Personal access token for private repositories

## Browser Support

- Chrome 60+
- Firefox 55+
- Safari 12+
- Edge 79+

## API Integration

### GitHub API
- Uses GitHub REST API v3
- Supports both public and private repositories
- Rate limiting handled automatically

### WordPress Hooks
- `asg_before_sync` - Fired before sync operation
- `asg_after_sync` - Fired after sync operation
- `asg_sync_error` - Fired when sync fails

## Customization

### Hooks and Filters
```php
// Modify sync behavior
add_filter('asg_sync_repository', function($result, $repo) {
    // Custom sync logic
    return $result;
}, 10, 2);

// Add custom logging
add_action('asg_after_sync', function($repo, $result) {
    // Custom logging logic
}, 10, 2);
```

### Styling
The plugin includes CSS classes for customization:
- `.asg-settings` - Main settings container
- `.plugin-repo-row` - Repository configuration rows
- `.asg-log-entry` - Log entries
- `.asg-status-indicator` - Status indicators

## Support

For issues or feature requests, please check the plugin documentation or contact support.

## Changelog

### Version 1.0.0
- Initial release
- GitHub repository integration
- Automatic and manual syncing
- Conflict handling and backups
- Detailed logging system
- Admin interface for configuration
