# WordPress "Wish-There-Was" Plugins Collection

A curated collection of 11 WordPress plugins inspired by real "wish-there-was" requests from Reddit. The goal is to build small, focused, well-documented plugins that solve specific pains without bloat, each committed in atomic steps for transparency and a healthy contribution history.

## Overview & Goals

- Build practical, lightweight plugins that do a few things well
- Keep structure consistent: main PHP file, assets, admin UI, README
- Ship accessible, performant, and secure defaults (nonces, sanitization, escaping)
- Maintain high commit granularity for clear history and easy review

## Plugin List

### 1. Site Change Log Plugin
**Reddit Request:** "I wish there was a plugin that let one keep a record of site changes, etc. Like a record of why a plugin was installed, what it's used for..."

What it does:
- Tracks site-level changes, plugin/theme install/activate/deactivate events
- Lets admins record "why" a plugin was added and what it's used for
- Provides an admin log with filtering, export, and notes

Why it matters:
- Creates institutional memory for agencies/teams
- Reduces time spent rediscovering context during maintenance

### 2. Media Cleanup Plugin
**Reddit Request:** "I would like a plugin that helps me identify and delete unused images in the media library in Elementor."

What it does:
- Scans posts, pages, custom fields, and common builders for media references
- Flags orphaned or unused images with a safe review queue
- Offers bulk actions with a two-step trash process for safety

Why it matters:
- Reclaims storage and speeds up backups and deploys
- Safer than manual deletion; minimizes content breakage

### 3. Media Sync Plugin
**Reddit Request:** "Something to synchronize media between sites (ie staging → prod). Not just copy the uploads folder but synchronize media ID references."

What it does:
- Maps media between environments and rewrites IDs/URLs in content
- Handles attachment metadata and common builder references
- Dry-run mode shows what would change before applying

Why it matters:
- Prevents broken images after staging → production deploys
- Saves hours of manual relinking and QA

### 4. Simple Cache Plugin
**Reddit Request:** "A simple page cache plugin that does 1-2 things well would be awesome."

What it does:
- Generates static HTML for public pages with smart invalidation
- Simple on/off controls and per-page bypass
- Works well with most themes and minimal configuration

Why it matters:
- Faster TTFB and improved Core Web Vitals without bloat
- Fewer moving parts than heavy cache stacks

### 5. Fractional WooCommerce Plugin
**Reddit Request:** "Like woo composite products but be able to totally control order quantity, i.e. let someone order 1.5 of an item within composite products!"

What it does:
- Enables decimal quantities in WooCommerce product types
- Validates step sizes (e.g., 0.25, 0.5) and stock math
- Frontend UI adapted for fractional quantity inputs

Why it matters:
- Supports shops that sell by weight/volume/length
- Reduces friction for composite and bundle use-cases

### 6. Debug Tracker Plugin
**Reddit Request:** "The one that tells me what the user actually did to cause whatever problem they want me to fix vs having to Dr. House my way through troubleshooting."

What it does:
- Logs key user actions and environment info (consent-aware)
- Captures recent events to help reproduce issues
- Admin viewer with filtering and export

Why it matters:
- Speeds up troubleshooting; fewer guesswork cycles
- Better context for support teams and audits

### 7. Frontend Filters Plugin
**Reddit Request:** "I would really like a feature that creates content filtering of posts in a query block … Preferably without having to refresh the page."

What it does:
- AJAX-powered filtering of posts by taxonomy, date, search, sort
- Shortcode and block-friendly integration, accessible controls
- Optional pagination and animation for smooth UX

Why it matters:
- Faster exploration of content without full page reloads
- Minimal footprint compared to bloated filtering suites

### 8. Zelle Payment Plugin
**Reddit Request:** "A Zelle payment processor for WordPress would be a huge hit."

What it does:
- Adds a WooCommerce gateway for paying via Zelle
- Clear payment instructions and optional verification flow
- Admin settings for email/name, order notes, and instructions

Why it matters:
- Offers a simple payment alternative where Zelle is preferred
- Reduces overhead vs. heavy gateways when simplicity is the goal

### 9. CSS Animations Plugin
**Reddit Request:** "... allow me to instantly apply site-wide CSS animation … and it'll apply to every page and every post."

What it does:
- Global toggles for hover/scroll/form/image/text animations
- Duration, delay, timing, reduced-motion, and mobile controls
- Admin preview and custom CSS injection

Why it matters:
- Adds tasteful motion without code edits on every page
- Respects accessibility and performance preferences

### 10. Plugin Usage Detector
**Reddit Request:** "The plugin that's detects what plugin is not in use. Not like active or anything. Like if you ever build any section with it, so you don't mess up your site by deleting it."

What it does:
- Scans DB, options, transients, widgets, menus, files, and themes for references
- Flags potential usage locations with risk levels and recommendations
- Exportable report for cleanup planning

Why it matters:
- Helps safely identify truly unused plugins
- Reduces plugin sprawl and maintenance risk

### 11. Client Control Plugin
**Reddit Request:** "The one that makes clients pay on time and not change scope halfway through the project." (Tongue-in-cheek)

What it does:
- Client/project tracker with payment reminders and scope change logging
- Invoice generation, deadline alerts, and communication log
- Optional client-facing portal with status snapshots

Why it matters:
- Addresses real agency pain around scope creep and late payments
- Encourages process discipline with clear records

## Development Structure

Each plugin follows WordPress standards:
- Main plugin file with proper headers
- Admin interface for settings
- Frontend functionality
- Proper documentation
- Git commits for each feature

Repository layout:
```
WordPress-Plugins/
├── site-change-log/
├── media-cleanup/
├── media-sync/
├── simple-cache/
├── fractional-woocommerce/
├── debug-tracker/
├── frontend-filters/
├── zelle-payment/
├── css-animations/
├── plugin-detector/
├── client-control/
└── README.md
```

## Installation

Each plugin can be installed individually by copying the plugin folder to `/wp-content/plugins/` and activating through the WordPress admin.

Quick steps:
1. Download this repo or the specific plugin folder
2. Place the chosen plugin directory into `wp-content/plugins/`
3. In WP Admin → Plugins, activate the plugin
4. Visit the plugin's Settings page (if applicable) to configure

Notes:
- WooCommerce is required for the Zelle Payment plugin
- Some features (e.g., AJAX filtering) may require permalinks enabled
- For best performance, avoid overlapping functionality with other plugins

## Contributing

This project aims to address real user pain points identified from Reddit discussions. Each plugin is developed with:
- Clean, documented code
- WordPress coding standards
- User-friendly interfaces
- Proper error handling
- Regular Git commits for transparency

Guidelines:
- Use small, focused commits with clear messages
- Match existing structure for new plugins (main file, assets, README)
- Ensure security: sanitize input, escape output, verify nonces
- Test in a vanilla WP install and with common themes/plugins
- Add or update README sections for any notable changes

## Changelog & Credits

### v1.0.0
- Initial release of 11 plugins based on Reddit requests
- Documentation added for each plugin with what/why
- Installation, structure, contributing, and roadmap sections

Credits:
- Community ideas sourced from Reddit "wish-there-was" threads
- Built by Noah and collaborators interested in pragmatic WP tooling
## Roadmap

- Add unit/integration tests for critical paths
- Add GitHub Actions for linting and basic CI builds
- Provide sample import/export data where relevant (e.g., filters)
- Add REST endpoints for selected plugins (e.g., detector reports)
- Create a demo site with all plugins pre-installed
- Add i18n `.pot` files and more translations
