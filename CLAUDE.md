# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

This is a WordPress-based booking system for **Breakpoint Surf School** in Cagliari, Italy. The site uses the Hello Elementor theme with custom booking functionality that integrates with an external booking API at `https://booking.breakpointsurfschool.com/api/`.

## Architecture

### WordPress Structure

This is a WordPress `wp-content` only repository (not a full WordPress installation). The codebase contains:

- **Active Theme**: `wp-content/themes/hello-elementor/` - Customized Hello Elementor theme
- **Plugins**: Located in `wp-content/plugins/` including:
  - Elementor & Elementor Pro (page builder)
  - Advanced Custom Fields
  - Wordfence (security)
  - Yoast SEO
  - WP Super Cache
  - Google Site Kit
  - Cookie Law Info

### Custom Booking System

The booking system is implemented through **custom shortcodes** in the Hello Elementor theme:

#### Shortcodes (defined in `functions.php:18-37`)

1. **`[booking]`** - Displays booking form for a specific experience slot
   - File: `wp-content/themes/hello-elementor/custom-sections/booking.php`
   - Shows experience details, available slots, and booking form
   - Accepts `?exp=` (experience ID) and `?sl=` (slot ID) URL parameters

2. **`[bookingFlow]`** - Multi-step experience selection interface
   - File: `wp-content/themes/hello-elementor/custom-sections/bookingFlow.php`
   - Hierarchical navigation: Activity type → Level → Specific experience
   - Accepts `?pid=` URL parameter for navigation state

3. **`[confirmBooking]`** - Booking confirmation display
   - File: `wp-content/themes/hello-elementor/custom-sections/confirmBooking.php`

#### API Integration

Custom PHP functions communicate with the external booking API:

- **`getSlot($experience_id)`** (`functions.php:39-46`) - Fetches available slots for an experience
- **`getExperiences()`** (`bookingFlow.php:2-9`) - Fetches all experiences
- **`storeBooking($fields)`** (`submitBooking.php:2-9`) - Submits a new booking

API Endpoints:
- `GET https://booking.breakpointsurfschool.com/api/getSlot/{id}`
- `GET https://booking.breakpointsurfschool.com/api/getExperiences`
- `POST https://booking.breakpointsurfschool.com/api/storeBooking`

#### Booking Flow Configuration

The booking flow uses a hierarchical navigation structure defined in `bookingFlow.php:14-129`:

```
default (Activity selection)
├── surf
│   ├── surf-junior (ages/levels)
│   │   ├── Experience ID 11 (Surf Junior - Single Lesson)
│   │   └── Experience ID 12 (Surf Junior - Package)
│   ├── surf-senior-principiante
│   │   ├── Experience ID 20
│   │   └── Experience ID 22
│   └── surf-senior-intermedio
│       ├── Experience ID 30
│       └── Experience ID 31
└── sup
    ├── sup-junior
    │   ├── Experience ID 41
    │   └── Experience ID 42
    ├── sup-senior
    │   ├── Experience ID 50
    │   └── Experience ID 51
    └── Experience ID 60 (direct SUP experience)
```

Each configuration entry includes:
- `name`: Display text
- `href`: Next navigation step (for categories)
- `experience_id`: API experience ID (for bookable items)
- `imgurl`: Background image URL

## Development Guidelines

### WordPress Development

- This site uses **WordPress without git** in the parent directory (typical WordPress hosting setup)
- Only the `wp-content` directory is in this repository
- Full WordPress core files exist in the parent directory but are not version controlled

### File Paths

Custom sections use **absolute server paths** via `$_SERVER['DOCUMENT_ROOT']`:
```php
include($_SERVER['DOCUMENT_ROOT'].'/wp-content/themes/hello-elementor/custom-sections/booking.php');
```

When working with includes, maintain this pattern.

### Styling

Custom booking sections include **inline styles** within the PHP files:
- `bookingFlow.php:172-197` contains CSS for the grid layout (`.bf-container`, `.bf-box-50`, `.bf-box-100`)
- Forms use Elementor's default styling classes (e.g., `elementor-heading-title`)

### Security Considerations

Current implementation notes:
- Forms use `POST` method with basic required field validation
- No CSRF protection on booking forms
- Direct curl calls without WordPress HTTP API
- Uses `$_GET` parameters without sanitization in several places
- Form submission redirects to success/error pages

### Language

The site is in **Italian**. All user-facing text, form labels, error messages, and content are in Italian.

## Common Development Tasks

### Modifying Booking Flow Navigation

Edit the `$config` array in `bookingFlow.php:14-129`. Each level can have:
- Category links (with `href` to navigate deeper)
- Direct experience links (with `experience_id` to show booking)

### Adding New Experience Types

1. Add API call to fetch experience details in `bookingFlow.php`
2. Add new category to `$config` array
3. Map experience IDs to navigation structure
4. Add corresponding images to WordPress media library

### Debugging API Calls

All API functions use basic curl:
```php
$curlHandle = curl_init('https://booking.breakpointsurfschool.com/api/...');
curl_setopt($curlHandle, CURLOPT_POSTFIELDS, $fields);
curl_setopt($curlHandle, CURLOPT_RETURNTRANSFER, true);
$data = json_decode(curl_exec($curlHandle));
curl_close($curlHandle);
```

Add error handling by checking `curl_error()` and `json_last_error()`.

### Testing Locally

This appears to be a production WordPress site. There's no local development setup configured. To test:

1. Changes to theme files affect live site immediately
2. Test on staging server if available
3. Use WordPress debug mode: define `WP_DEBUG` in `wp-config.php` (located in parent directory)

## File Organization

```
wp-content/
├── themes/
│   └── hello-elementor/          # Active theme
│       ├── functions.php         # Theme functions & shortcode registration
│       └── custom-sections/      # Custom booking system
│           ├── booking.php       # Single booking form
│           ├── bookingFlow.php   # Experience selection flow
│           └── submitBooking.php # Form submission handler
├── plugins/                       # WordPress plugins
├── uploads/                       # Media library files
└── cache/                         # WP Super Cache files
```