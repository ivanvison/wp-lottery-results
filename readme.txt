=== Lottery Results ===
Contributors: ivanvison
Tags: lottery, results, gaming, api, shortcode, responsive, customizable
Requires at least: 5.0
Tested up to: 6.7
Stable tag: 1.0.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A professional, fully customizable WordPress plugin for displaying lottery results with multiple lottery types. Create unlimited lotteries with custom ball counts and visual styling.

== Description ==

Lottery Results is a comprehensive WordPress plugin designed to display and manage lottery results with support for multiple lottery types. Perfect for lottery websites, gaming platforms, or any site that needs to display lottery results in a professional and secure manner.

= Key Features =

* **Multiple Lottery Types**: Create unlimited lottery types, each with custom ball counts (1-99 balls)
* **Full Visual Customization**: Customize ball colors, sizes, borders, spacing, shadows, and animations per lottery
* **Dynamic Shortcodes**: Auto-generated shortcodes for each lottery type
* **REST API**: Full API support for programmatic access and external integrations
* **CSV Export**: Export results for individual lotteries or all results combined
* **Responsive Design**: Mobile-first approach with adaptive layouts
* **Admin Dashboard**: Easy-to-use interface for managing lotteries and results
* **Search & Filter**: Search results by date or numbers
* **Pagination**: Configurable results per page
* **Theme Support**: Light and dark themes available

= Shortcodes =

**Display Latest Results (Balls)**
`[lottery_balls lottery="your-lottery-slug"]`

**Results Table for Specific Lottery**
`[lottery_table lottery="your-lottery-slug"]`

**Combined All Results Table**
`[lottery_all_results]`

= REST API =

* **GET /wp-json/lottery/v1/types** - List all lottery types
* **GET /wp-json/lottery/v1/results** - Get results with optional filters
* **POST /wp-json/lottery/v1/results** - Add new result (requires API key)

= Security Features =

* SQL Injection Protection (prepared statements)
* XSS Protection (output escaping)
* CSRF Protection (nonces)
* Authorization Checks (capability verification)
* Input Sanitization & Validation
* Rate Limiting (60 requests/hour per IP)
* API Key Authentication

== Installation ==

= Automatic Installation =

1. Log in to your WordPress admin panel
2. Navigate to **Plugins > Add New**
3. Search for "Lottery Results"
4. Click **Install Now**
5. Click **Activate**

= Manual Installation =

1. Download the plugin zip file
2. Extract the files to `/wp-content/plugins/lottery-results/`
3. Activate the plugin through the **Plugins** menu in WordPress
4. Navigate to **Lottery Results** in the admin menu to get started

= First Steps =

1. Go to **Lottery Results > Lotteries**
2. Create your first lottery type (name, ball count, visual settings)
3. Copy the generated shortcode
4. Add results in **Lottery Results > All Results**
5. Paste the shortcode on any page or post

== Frequently Asked Questions ==

= How do I create a lottery type? =

Navigate to **Lottery Results > Lotteries**. Fill in the name, number of balls, and customize the visual appearance. Click "Create Lottery Type" and your shortcodes will be automatically generated.

= Can I customize the appearance of each lottery? =

Yes! Each lottery type has its own visual settings including:
- Ball size, color, text color
- Empty ball appearance
- Border radius, width, and color
- Spacing between balls
- Shadow and animation effects
- Table header and row colors
- Number display font and color

= How do I add results? =

Go to **Lottery Results > All Results**. Select the lottery type, enter the date, and input the winning numbers. Click "Add Result" to save.

= Can I import results from external systems? =

Yes, use the REST API to programmatically add results. Get your API key from **Lottery Results > Settings > API Configuration**.

= Is the plugin translation-ready? =

Yes, the plugin is fully internationalized and includes a POT file for translations. Currently supports English with Spanish coming soon.

= Does it work on mobile devices? =

Yes, the plugin is fully responsive. Tables convert to card layouts on mobile, and all interactive elements are touch-friendly.

== Screenshots ==

1. Lottery types management with visual customization
2. All results table with filtering and export
3. Settings page with API configuration
4. Frontend ball display with custom styling
5. Frontend results table with pagination
6. Mobile responsive card layout

== Changelog ==

= 1.0.0 =
* **Initial Release**: Complete plugin
* NEW: Multiple lottery types support - create unlimited lotteries
* NEW: Custom ball counts per lottery (1-99 balls)
* NEW: Full visual customization per lottery type
* NEW: Dynamic shortcodes for each lottery
* NEW: All Results table with lottery filter dropdown
* NEW: Combined CSV export (all or per lottery)
* NEW: Improved REST API with multi-lottery support
* NEW: Live preview in lottery type editor
* IMPROVED: Cleaner admin interface
* IMPROVED: Better responsive design
* IMPROVED: Enhanced security measures
* REMOVED: Fixed 12:30 PM / 6:00 PM time slots (now supports any number of draws)

== Upgrade Notice ==

= 1.0.0 =
Initial release of Lottery Results plugin.

== Configuration ==

Navigate to **Lottery Results** in the WordPress admin menu:

= Lotteries Tab =
* Create, edit, and delete lottery types
* Configure ball count and visual appearance
* View auto-generated shortcodes

= All Results Tab =
* Add new results for any lottery type
* Edit or delete existing results
* Filter by lottery type or search by date/numbers
* Export to CSV

= Settings Tab =
* Configure results per page
* Set default sort order
* Enable/disable search functionality
* Choose date format
* Manage API key

== API Documentation ==

= Authentication =
Include the API key in the `X-API-Key` header for authenticated requests.

= Add Result =
`POST /wp-json/lottery/v1/results`

Request body:
`{
  "lottery_slug": "loto",
  "draw_date": "2024-01-15",
  "numbers": "12,34,56,78,90"
}`

= Get Results =
`GET /wp-json/lottery/v1/results?lottery=loto&per_page=10&page=1`

== Browser Support ==

* Chrome (latest)
* Firefox (latest)
* Safari (latest)
* Edge (latest)
* Mobile browsers (iOS Safari, Chrome Mobile)

== Support ==

For support, feature requests, or bug reports, please visit our GitHub repository or contact the plugin author.

== Credits ==

Built following WordPress Coding Standards and best practices.

== License ==

This plugin is licensed under the GPL v2 or later.

Copyright (C) 2024 Ivan Vison

This program is free software; you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation; either version 2 of the License, or (at your option) any later version.
