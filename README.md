# Lottery Results

![Version](https://img.shields.io/badge/version-1.0.0-blue.svg)
![WordPress](https://img.shields.io/badge/WordPress-5.0%2B-blue.svg)
![PHP](https://img.shields.io/badge/PHP-7.4%2B-purple.svg)
![License](https://img.shields.io/badge/license-GPL%20v2%2B-green.svg)

A professional, secure, and modern WordPress plugin for managing multiple lottery games with customizable results display. Create unlimited lottery types, each with unique visual styling, dedicated shortcodes, and full administrative control.

Built using Cursor + Claude.

## 🎯 Features

### Multi-Lottery Management
- **Unlimited Lottery Types**: Create as many lottery games as needed (Loto, SuperKino, Powerball, etc.)
- **Configurable Ball Count**: Each lottery can have 1-99 balls
- **Unique Slugs**: Auto-generated URL-friendly identifiers for shortcodes
- **Full CRUD Operations**: Create, edit, and delete lottery types with ease

### Visual Customization (Per Lottery)
- **Ball Colors**: Filled ball color, empty ball color, text color
- **Ball Dimensions**: Size (20-100px), border width, border radius
- **Spacing & Layout**: Gap between balls, shadow effects
- **Animations**: Optional fade-in animations on load
- **Table Styling**: Header colors, row striping, hover effects
- **Themes**: Light and dark theme support
- **Live Preview**: See changes in real-time while editing

### Frontend Features
- **Dynamic Shortcodes**: Auto-generated shortcodes per lottery type
- **Latest Results Display**: Beautiful balls showing current results
- **Results Archive Tables**: Paginated tables with search functionality
- **Combined Results View**: Single table showing all lottery types with filtering
- **Responsive Design**: Mobile-first approach with adaptive layouts
- **Accessibility**: ARIA labels and keyboard navigation support

### Admin Features
- **Organized Menu Structure**:
  - **Lotteries**: Manage lottery types and their settings
  - **All Results**: View and manage results across all lotteries
  - **Settings**: Global configuration and API management
- **Per-Lottery Results Management**: Easy update interface per lottery type
- **Bulk Actions**: Delete multiple results at once
- **CSV Export**: Export results per lottery or all combined
- **Date Format Options**: DD-MM-YYYY, MM-DD-YYYY, or YYYY-MM-DD

### API Features
- **REST API Endpoints**: Full CRUD operations via API
- **Multi-Lottery Support**: Endpoints for lottery types and results
- **API Key Authentication**: Secure API key-based authentication
- **Rate Limiting**: Protection against abuse (60 requests/hour per IP)
- **Public Endpoints**: Retrieve results without authentication

### Security Features
- ✅ SQL Injection Protection (prepared statements)
- ✅ XSS Protection (output escaping)
- ✅ CSRF Protection (nonces)
- ✅ Authorization Checks (capability verification)
- ✅ Input Sanitization & Validation
- ✅ Rate Limiting
- ✅ Security Event Logging
- ✅ Directory Protection (index.php files)

## 📦 Installation

### Via WordPress Admin
1. Go to **Plugins > Add New**
2. Click **Upload Plugin**
3. Choose the plugin zip file
4. Click **Install Now** and then **Activate**

### Manual Installation
1. Download the plugin
2. Extract files to `/wp-content/plugins/lottery-results/`
3. Activate the plugin through the **Plugins** menu in WordPress
4. Navigate to **Lottery Results** in the admin menu to configure

## 🚀 Quick Start

### 1. Create a Lottery Type
Go to **Lottery Results > Lotteries** and click **Add New Lottery**:
- Enter a name (e.g., "Super Loto")
- Set the number of balls (e.g., 5)
- Customize visual settings (colors, sizes, etc.)
- Save the lottery type

### 2. Add Results
After creating a lottery type, you can add results:
- Go to **Lottery Results > All Results**
- Select the lottery type
- Enter the date and winning numbers
- Save the result

### 3. Display on Frontend
Use the auto-generated shortcodes to display results:

```php
// Display latest results for a specific lottery
[lottery_balls lottery="super-loto"]

// Display results table for a specific lottery
[lottery_table lottery="super-loto"]

// Display combined results from all lotteries
[lottery_all_results]
```

## 📖 Shortcode Reference

### Lottery Balls Shortcode

**Basic Usage:**
```
[lottery_balls lottery="super-loto"]
```

**With Options:**
```
[lottery_balls lottery="super-loto" theme="dark"]
[lottery_balls id="1" show_title="true"]
```

**Attributes:**
| Attribute | Description | Default |
|-----------|-------------|---------|
| `lottery` | Lottery slug | Required* |
| `id` | Lottery type ID | Required* |
| `theme` | Color theme (`light` or `dark`) | `light` |
| `show_title` | Show lottery name | `true` |
| `show_date` | Show result date | `true` |

*Either `lottery` (slug) or `id` is required.

### Lottery Table Shortcode

**Basic Usage:**
```
[lottery_table lottery="super-loto"]
```

**With Options:**
```
[lottery_table lottery="super-loto" per_page="20" show_search="true"]
```

**Attributes:**
| Attribute | Description | Default |
|-----------|-------------|---------|
| `lottery` | Lottery slug | Required* |
| `id` | Lottery type ID | Required* |
| `per_page` | Results per page | `10` |
| `show_search` | Enable search | `true` |

### All Results Shortcode

**Basic Usage:**
```
[lottery_all_results]
```

**With Options:**
```
[lottery_all_results per_page="25" show_filter="true"]
```

**Attributes:**
| Attribute | Description | Default |
|-----------|-------------|---------|
| `per_page` | Results per page | `10` |
| `show_filter` | Show lottery type filter dropdown | `true` |
| `show_search` | Enable search | `true` |

## 🔌 REST API

### Lottery Types

#### Get All Lottery Types
```
GET /wp-json/lottery/v1/lottery-types
```

#### Get Single Lottery Type
```
GET /wp-json/lottery/v1/lottery-types/{id}
```

#### Create Lottery Type (Authenticated)
```
POST /wp-json/lottery/v1/lottery-types
Headers: X-API-Key: your-api-key

{
  "name": "Super Loto",
  "ball_count": 5,
  "settings": {
    "ball_color": "#ff6b6b",
    "ball_size": 60
  }
}
```

### Results

#### Get Results
```
GET /wp-json/lottery/v1/results?lottery_type_id=1&per_page=20&page=1
```

#### Add Result (Authenticated)
```
POST /wp-json/lottery/v1/results
Headers: X-API-Key: your-api-key
Content-Type: application/json

{
  "lottery_type_id": 1,
  "draw_date": "2025-01-15",
  "numbers": [12, 34, 45, 67, 89]
}
```

**Response:**
```json
{
  "success": true,
  "message": "Result added successfully",
  "data": {
    "id": 1,
    "lottery_type_id": 1,
    "draw_date": "2025-01-15",
    "numbers": "12,34,45,67,89",
    "action": "created"
  }
}
```

#### Update Result (Authenticated)
```
PUT /wp-json/lottery/v1/results/{id}
Headers: X-API-Key: your-api-key
```

#### Delete Result (Authenticated)
```
DELETE /wp-json/lottery/v1/results/{id}
Headers: X-API-Key: your-api-key
```

### Legacy API Support

For backwards compatibility, the v1.x endpoints still work:
```
POST /wp-json/lottery/v1/add-result
GET /wp-json/lottery/v1/get-results
```

## ⚙️ Configuration

### Lottery Type Settings

Each lottery type has comprehensive visual customization:

#### Ball Styling
- **Filled Color**: Background color for balls with numbers
- **Empty Color**: Background color for empty balls
- **Text Color**: Number text color
- **Size**: Ball diameter (20-100px)
- **Border Width**: Border thickness (0-10px)
- **Border Color**: Border color
- **Border Radius**: Roundness (0-50%)
- **Gap**: Space between balls (0-30px)
- **Shadow**: Enable/disable drop shadow
- **Animation**: Enable/disable fade-in effect

#### Table Styling
- **Header Background**: Table header color
- **Header Text**: Header text color
- **Row Striping**: Alternate row colors
- **Hover Effect**: Row highlight on hover

### Global Settings

Navigate to **Lottery Results > Settings**:

- **Results per page**: Default pagination
- **Default sort order**: Newest/Oldest first
- **Enable search**: Toggle search functionality
- **Date format**: Display format preference
- **API Key**: View, copy, or regenerate

## 🔒 Security

This plugin follows WordPress security best practices:

- **SQL Injection Protection**: All queries use prepared statements
- **XSS Protection**: All outputs are properly escaped
- **CSRF Protection**: Nonces on all forms
- **Authorization**: Capability checks for all admin functions
- **Input Validation**: Comprehensive validation and sanitization
- **Rate Limiting**: API rate limiting (60 requests/hour per IP)
- **Security Logging**: Logs security events when WP_DEBUG is enabled
- **Directory Protection**: index.php files prevent directory listing

## 🎨 Customization

### Custom CSS

Override styles using your theme's CSS:

```css
/* Customize ball appearance */
.lr-ball {
  /* Your custom styles */
}

/* Customize specific lottery */
.lr-lottery-super-loto .lr-ball {
  /* Lottery-specific styles */
}

/* Customize results table */
.lr-results-table {
  /* Table styles */
}
```

### Filters

**Adjust API Rate Limit:**
```php
add_filter('lr_api_rate_limit', function() {
    return 100; // Increase to 100 requests per hour
});
```

**Customize Rate Limit Window:**
```php
add_filter('lr_api_rate_limit_window', function() {
    return 30 * MINUTE_IN_SECONDS; // Change to 30 minutes
});
```

**Hook into Security Events:**
```php
add_action('lr_security_event', function($event_type, $data) {
    // Log to external service
    error_log("Security event: $event_type");
}, 10, 2);
```

## 🌐 Internationalization

The plugin is fully translatable:
- **Primary Language**: English
- **Included**: Spanish translation ready
- **Translation Ready**: POT file included for additional languages

To add translations, use the `.pot` file in the `languages/` folder.

## 📋 Requirements

- **WordPress**: 5.0 or higher
- **PHP**: 7.4 or higher
- **MySQL**: 5.6 or higher

## 🌐 Browser Support

- Chrome (latest)
- Firefox (latest)
- Safari (latest)
- Edge (latest)
- Mobile browsers (iOS Safari, Chrome Mobile)

## 📝 Changelog

### 1.0.0 - Initial Release
**Features:**
- Multi-lottery support - create unlimited lottery types
- Configurable ball count per lottery (1-99)
- Full visual customization per lottery type
- Dynamic shortcode generation per lottery
- Combined "All Results" view with filtering
- Live preview when editing lottery settings
- Clean admin menu structure (Lotteries, All Results, Settings)
- REST API endpoints for lottery types
- Internationalization support (POT file)
- CSV export functionality
- Rate-limited API with key authentication
- Responsive design with mobile support
- SQL injection, XSS, and CSRF protection
- Directory protection with index.php files

## 📄 License

This plugin is licensed under the GPL v2 or later.

```
Copyright (C) 2025 Ivan Vison

This program is free software; you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation; either version 2 of the License, or
(at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU General Public License for more details.
```
