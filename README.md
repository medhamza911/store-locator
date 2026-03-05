# CBDAS Store Locator

A WordPress plugin that provides a store locator with SEO-friendly URLs, Google Maps integration, and Google Places reviews for CBD American Shaman.

## Features

- **Custom Post Type** - `store_location` with full admin UI for managing stores
- **Hierarchical Taxonomy** - `store_area` with State > City hierarchy, auto-assigned on save
- **SEO-Friendly URLs**
  - `/store-locator/` - Main archive listing all states
  - `/store-locator/{state}/` - State page with cities grid and map
  - `/store-locator/{state}/{city}/` - City page with store listings and map
  - `/cbd-store-locator/{state}/{city}/{store}/` - Individual store page
- **Google Maps** - Interactive maps with markers on state, city, and store pages
- **Google Places Reviews** - Server-side fetched reviews with star ratings, cached for 24 hours
- **Store Hours** - Pulled from Google Places API and displayed on single store pages
- **AJAX Search** - Autocomplete search for states and cities with keyboard navigation
- **FAQ Accordion** - Configurable FAQ section displayed across all store locator pages
- **Breadcrumb Navigation** - Full breadcrumb trail on state, city, and store pages
- **Admin Bar Integration** - Quick edit links for stores, cities, and states on the frontend
- **Responsive Design** - Mobile-friendly layouts with grid-based responsive breakpoints
- **Bulk Delete** - Admin danger zone to delete all stores and/or area terms

## Requirements

- WordPress 5.0+
- PHP 7.0+
- Google Maps JavaScript API key (Browser key)
- Google Places API key (Server key)

## Installation

1. Upload the `cbdas-store-locator` folder to `/wp-content/plugins/`
2. Activate the plugin through the **Plugins** menu in WordPress
3. Go to **Store Locator > Settings** and enter your Google API keys
4. Visit **Settings > Permalinks** and click **Save Changes** to flush rewrite rules

## Configuration

Navigate to **Store Locator > Settings** in the WordPress admin:

| Setting | Description |
|---------|-------------|
| Google Maps Browser API Key | Used for frontend map rendering (requires Maps JavaScript API + Places API) |
| Google Server API Key | Used for server-side Places API calls (reviews, hours) |
| FAQ Section | Add/remove FAQ items that appear on all store locator pages |

The plugin can also fall back to API keys from the **WP Store Locator** plugin (`wpsl_settings`) if no keys are configured.

## Adding a Store

1. Go to **Store Locator > Add New**
2. Fill in the store details:
   - **Title** - Store name
   - **Street Address**, **City**, **State**, **ZIP Code**
   - **Phone Number**
   - **Latitude** and **Longitude**
   - **Google Place ID** - Required for reviews and hours
   - **Store Image** - Optional image via the media uploader
3. Publish the store. The state/city taxonomy terms are auto-created and assigned.

## File Structure

```
cbdas-store-locator/
├── cbdas-store-locator.php      # Main plugin file, bootstraps all classes
├── assets/
│   ├── css/
│   │   └── store-locator.css    # Frontend styles (brand color: #411a31)
│   └── js/
│       └── store-locator.js     # Google Maps, FAQ accordion, AJAX search
├── includes/
│   ├── class-cpt.php            # Custom post type and taxonomy registration
│   ├── class-admin.php          # Meta boxes, settings page, bulk delete
│   ├── class-frontend.php       # Rewrite rules, templates, URL helpers, AJAX search
│   └── class-google-api.php     # Google Places API integration with transient caching
└── templates/
    ├── archive-store-locator.php # Main archive - states grid
    ├── archive-state.php         # State page - cities grid + map + top stores
    ├── archive-city.php          # City page - store listings + map
    └── single-store.php          # Single store - image, details, map, reviews, FAQ
```

## URL Routing

The plugin registers custom rewrite rules (no default WordPress permalinks for the CPT):

| Pattern | Template | Query Vars |
|---------|----------|------------|
| `store-locator/` | `archive-store-locator.php` | `cbdas_sl_archive=1` |
| `store-locator/{state}/` | `archive-state.php` | `cbdas_sl_state` |
| `store-locator/{state}/{city}/` | `archive-city.php` | `cbdas_sl_state`, `cbdas_sl_city` |
| `cbd-store-locator/{state}/{city}/{store}/` | `single-store.php` | `cbdas_sl_state`, `cbdas_sl_city`, `cbdas_sl_store` |

Invalid slugs are handled with 301 redirects to the nearest valid parent page.

## Helper Functions

| Function | Description |
|----------|-------------|
| `cbdas_sl_get_store_url( $store_id )` | Get the SEO-friendly URL for a store |
| `cbdas_sl_get_city_url( $state_slug, $city_slug )` | Get the URL for a city page |
| `cbdas_sl_get_state_url( $state_slug )` | Get the URL for a state page |
| `cbdas_sl_get_all_states()` | Get all state terms with stores |
| `cbdas_sl_get_cities_in_state( $state_slug )` | Get city terms within a state |
| `cbdas_sl_get_top_stores( $state_slug, $city_slug, $limit )` | Get featured stores for an area |
| `cbdas_sl_get_store_count( $term_id )` | Get total store count for a term (including children) |
| `cbdas_sl_get_faqs()` | Get configured FAQ items |

## License

Proprietary - CBD American Shaman
