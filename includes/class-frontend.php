<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CBDAS_SL_Frontend {

    public function __construct() {
        add_action( 'init', array( $this, 'add_rewrite_rules' ), 5 );
        add_filter( 'query_vars', array( $this, 'register_query_vars' ) );
        add_filter( 'template_include', array( $this, 'load_template' ), 99 );
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
        add_filter( 'document_title_parts', array( $this, 'custom_title' ) );
        add_filter( 'term_link', array( $this, 'filter_term_link' ), 10, 3 );
        add_filter( 'post_type_link', array( $this, 'filter_post_link' ), 10, 2 );
        add_action( 'admin_bar_menu', array( $this, 'add_edit_link' ), 80 );
        add_action( 'wp_ajax_cbdas_sl_search', array( $this, 'ajax_search' ) );
        add_action( 'wp_ajax_nopriv_cbdas_sl_search', array( $this, 'ajax_search' ) );
    }

    public function ajax_search() {
        $q = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';

        if ( strlen( $q ) < 2 ) {
            wp_send_json( array() );
        }

        $results = array();

        // Search state terms (parent = 0)
        $states = get_terms( array(
            'taxonomy'   => 'store_area',
            'parent'     => 0,
            'hide_empty' => true,
            'search'     => $q,
            'number'     => 10,
        ) );

        if ( ! is_wp_error( $states ) ) {
            foreach ( $states as $state ) {
                $results[] = array(
                    'label' => $state->name,
                    'url'   => cbdas_sl_get_state_url( $state->slug ),
                    'type'  => 'state',
                );
            }
        }

        // Search city terms (parent != 0)
        $cities = get_terms( array(
            'taxonomy'   => 'store_area',
            'hide_empty' => true,
            'search'     => $q,
            'number'     => 10,
            'childless'  => false,
        ) );

        if ( ! is_wp_error( $cities ) ) {
            foreach ( $cities as $city ) {
                if ( ! $city->parent ) {
                    continue; // skip states, already handled
                }
                $parent = get_term( $city->parent, 'store_area' );
                if ( ! $parent || is_wp_error( $parent ) ) {
                    continue;
                }
                $results[] = array(
                    'label' => $city->name . ', ' . $parent->name,
                    'url'   => cbdas_sl_get_city_url( $parent->slug, $city->slug ),
                    'type'  => 'city',
                );
            }
        }

        // Sort: states first, then cities
        usort( $results, function( $a, $b ) {
            if ( $a['type'] === $b['type'] ) {
                return strcmp( $a['label'], $b['label'] );
            }
            return $a['type'] === 'state' ? -1 : 1;
        } );

        // Limit to 10 results total
        $results = array_slice( $results, 0, 10 );

        wp_send_json( $results );
    }

    public function add_edit_link( $wp_admin_bar ) {
        if ( ! current_user_can( 'edit_posts' ) ) return;

        $store_slug = get_query_var( 'cbdas_sl_store' );
        $city_slug  = get_query_var( 'cbdas_sl_city' );
        $state_slug = get_query_var( 'cbdas_sl_state' );

        // Single store page
        if ( $store_slug ) {
            $posts = get_posts( array(
                'post_type'   => 'store_location',
                'name'        => sanitize_title( $store_slug ),
                'numberposts' => 1,
                'post_status' => 'publish',
            ) );
            if ( ! empty( $posts ) ) {
                $wp_admin_bar->add_node( array(
                    'id'    => 'edit',
                    'title' => 'Edit Store',
                    'href'  => get_edit_post_link( $posts[0]->ID, '' ),
                ) );
            }
            return;
        }

        // City page
        if ( $city_slug && $state_slug ) {
            $city_term = get_term_by( 'slug', sanitize_title( $city_slug ), 'store_area' );
            if ( $city_term ) {
                $wp_admin_bar->add_node( array(
                    'id'    => 'edit',
                    'title' => 'Edit City',
                    'href'  => get_edit_term_link( $city_term->term_id, 'store_area' ),
                ) );
            }
            return;
        }

        // State page
        if ( $state_slug ) {
            $state_term = get_term_by( 'slug', sanitize_title( $state_slug ), 'store_area' );
            if ( $state_term ) {
                $wp_admin_bar->add_node( array(
                    'id'    => 'edit',
                    'title' => 'Edit State',
                    'href'  => get_edit_term_link( $state_term->term_id, 'store_area' ),
                ) );
            }
        }
    }

    public function filter_post_link( $url, $post ) {
        if ( $post->post_type !== 'store_location' ) return $url;

        $state = get_post_meta( $post->ID, '_cbdas_sl_state', true );
        $city  = get_post_meta( $post->ID, '_cbdas_sl_city', true );

        if ( $state && $city ) {
            return home_url( '/cbd-store-locator/' . sanitize_title( $state ) . '/' . sanitize_title( $city ) . '/' . $post->post_name . '/' );
        }

        return $url;
    }

    public function filter_term_link( $url, $term, $taxonomy ) {
        if ( $taxonomy !== 'store_area' ) return $url;

        if ( $term->parent ) {
            $parent = get_term( $term->parent, 'store_area' );
            if ( $parent && ! is_wp_error( $parent ) ) {
                return home_url( '/store-locator/' . $parent->slug . '/' . $term->slug . '/' );
            }
        }

        return home_url( '/store-locator/' . $term->slug . '/' );
    }

    public function add_rewrite_rules() {
        // 3 segments: /cbd-store-locator/state/city/store
        add_rewrite_rule(
            '^cbd-store-locator/([^/]+)/([^/]+)/([^/]+)/?$',
            'index.php?cbdas_sl_state=$matches[1]&cbdas_sl_city=$matches[2]&cbdas_sl_store=$matches[3]',
            'top'
        );

        // 2 segments: /store-locator/state/city
        add_rewrite_rule(
            '^store-locator/([^/]+)/([^/]+)/?$',
            'index.php?cbdas_sl_state=$matches[1]&cbdas_sl_city=$matches[2]',
            'top'
        );

        // 1 segment: /store-locator/state
        add_rewrite_rule(
            '^store-locator/([^/]+)/?$',
            'index.php?cbdas_sl_state=$matches[1]',
            'top'
        );

        // Archive: /store-locator/
        add_rewrite_rule(
            '^store-locator/?$',
            'index.php?cbdas_sl_archive=1',
            'top'
        );
    }

    public function register_query_vars( $vars ) {
        $vars[] = 'cbdas_sl_archive';
        $vars[] = 'cbdas_sl_state';
        $vars[] = 'cbdas_sl_city';
        $vars[] = 'cbdas_sl_store';
        return $vars;
    }

    public function load_template( $template ) {
        if ( get_query_var( 'cbdas_sl_store' ) ) {
            $state_slug = get_query_var( 'cbdas_sl_state' );
            $city_slug  = get_query_var( 'cbdas_sl_city' );
            $store_slug = get_query_var( 'cbdas_sl_store' );

            // Validate state exists
            $state_term = get_term_by( 'slug', sanitize_title( $state_slug ), 'store_area' );
            if ( ! $state_term || $state_term->parent != 0 ) {
                wp_safe_redirect( home_url( '/store-locator/' ), 301 );
                exit;
            }

            // Validate city exists under this state
            $city_term = get_term_by( 'slug', sanitize_title( $city_slug ), 'store_area' );
            if ( ! $city_term || (int) $city_term->parent !== (int) $state_term->term_id ) {
                wp_safe_redirect( cbdas_sl_get_state_url( $state_slug ), 301 );
                exit;
            }

            // Validate store exists
            $store = $this->get_store_by_slug( $store_slug );
            if ( ! $store ) {
                wp_safe_redirect( cbdas_sl_get_city_url( $state_slug, $city_slug ), 301 );
                exit;
            }

            return CBDAS_SL_PATH . 'templates/single-store.php';
        }

        if ( get_query_var( 'cbdas_sl_city' ) ) {
            $state_slug = get_query_var( 'cbdas_sl_state' );
            $city_slug  = get_query_var( 'cbdas_sl_city' );

            // Validate state exists
            $state_term = get_term_by( 'slug', sanitize_title( $state_slug ), 'store_area' );
            if ( ! $state_term || $state_term->parent != 0 ) {
                wp_safe_redirect( home_url( '/store-locator/' ), 301 );
                exit;
            }

            // Validate city exists under this state
            $city_term = get_term_by( 'slug', sanitize_title( $city_slug ), 'store_area' );
            if ( ! $city_term || (int) $city_term->parent !== (int) $state_term->term_id ) {
                wp_safe_redirect( cbdas_sl_get_state_url( $state_slug ), 301 );
                exit;
            }

            return CBDAS_SL_PATH . 'templates/archive-city.php';
        }

        if ( get_query_var( 'cbdas_sl_state' ) ) {
            $state_slug = get_query_var( 'cbdas_sl_state' );

            // Validate state exists
            $state_term = get_term_by( 'slug', sanitize_title( $state_slug ), 'store_area' );
            if ( ! $state_term || $state_term->parent != 0 ) {
                wp_safe_redirect( home_url( '/store-locator/' ), 301 );
                exit;
            }

            return CBDAS_SL_PATH . 'templates/archive-state.php';
        }

        if ( get_query_var( 'cbdas_sl_archive' ) ) {
            return CBDAS_SL_PATH . 'templates/archive-store-locator.php';
        }

        return $template;
    }

    public function enqueue_assets() {
        if ( ! $this->is_store_locator_page() ) return;

        $browser_key = $this->get_browser_api_key();

        wp_enqueue_style(
            'cbdas-sl-styles',
            CBDAS_SL_URL . 'assets/css/store-locator.css',
            array(),
            CBDAS_SL_VERSION
        );

        if ( $browser_key ) {
            wp_enqueue_script(
                'google-maps-api',
                'https://maps.googleapis.com/maps/api/js?key=' . urlencode( $browser_key ) . '&libraries=places',
                array(),
                null,
                true
            );
        }

        wp_enqueue_script(
            'cbdas-sl-script',
            CBDAS_SL_URL . 'assets/js/store-locator.js',
            $browser_key ? array( 'google-maps-api' ) : array(),
            CBDAS_SL_VERSION,
            true
        );

        wp_localize_script( 'cbdas-sl-script', 'cbdasSL', $this->get_localize_data() );
    }

    public function custom_title( $title ) {
        if ( ! $this->is_store_locator_page() ) return $title;

        $store_slug = get_query_var( 'cbdas_sl_store' );
        $city_slug  = get_query_var( 'cbdas_sl_city' );
        $state_slug = get_query_var( 'cbdas_sl_state' );

        if ( $store_slug ) {
            $store = $this->get_store_by_slug( $store_slug );
            if ( $store ) {
                $title['title'] = get_the_title( $store->ID ) . ' - CBD American Shaman Store';
            }
        } elseif ( $city_slug && $state_slug ) {
            $title['title'] = 'CBD American Shaman Stores in ' . $this->slug_to_name( $city_slug ) . ', ' . $this->slug_to_name( $state_slug );
        } elseif ( $state_slug ) {
            $title['title'] = 'CBD American Shaman Stores in ' . $this->slug_to_name( $state_slug );
        } else {
            $title['title'] = 'CBD American Shaman Store Locator';
        }

        return $title;
    }

    private function is_store_locator_page() {
        return get_query_var( 'cbdas_sl_archive' ) ||
               get_query_var( 'cbdas_sl_state' ) ||
               get_query_var( 'cbdas_sl_city' ) ||
               get_query_var( 'cbdas_sl_store' );
    }

    private function get_browser_api_key() {
        $key = get_option( 'cbdas_sl_google_browser_key', '' );
        if ( empty( $key ) ) {
            $wpsl = get_option( 'wpsl_settings', array() );
            $key  = ! empty( $wpsl['api_browser_key'] ) ? $wpsl['api_browser_key'] : '';
        }
        return $key;
    }

    private function get_localize_data() {
        $data = array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'cbdas_sl_nonce' ),
            'stores'  => array(),
            'center'  => array( 'lat' => 39.8283, 'lng' => -98.5795 ), // Center of US
            'zoom'    => 4,
        );

        $store_slug = get_query_var( 'cbdas_sl_store' );
        $city_slug  = get_query_var( 'cbdas_sl_city' );
        $state_slug = get_query_var( 'cbdas_sl_state' );

        $stores = array();

        if ( $store_slug ) {
            $store = $this->get_store_by_slug( $store_slug );
            if ( $store ) {
                $stores = array( $store );
                $data['zoom'] = 15;
            }
        } elseif ( $city_slug && $state_slug ) {
            $stores = $this->get_stores_by_area( $state_slug, $city_slug );
            $data['zoom'] = 11;
        } elseif ( $state_slug ) {
            $stores = $this->get_stores_by_area( $state_slug );
            $data['zoom'] = 7;
        }

        foreach ( $stores as $store ) {
            $lat = get_post_meta( $store->ID, '_cbdas_sl_lat', true );
            $lng = get_post_meta( $store->ID, '_cbdas_sl_lng', true );
            if ( $lat && $lng ) {
                $data['stores'][] = array(
                    'id'      => $store->ID,
                    'title'   => get_the_title( $store->ID ),
                    'lat'     => (float) $lat,
                    'lng'     => (float) $lng,
                    'address' => get_post_meta( $store->ID, '_cbdas_sl_address', true ),
                    'city'    => get_post_meta( $store->ID, '_cbdas_sl_city', true ),
                    'state'   => get_post_meta( $store->ID, '_cbdas_sl_state', true ),
                    'phone'   => get_post_meta( $store->ID, '_cbdas_sl_phone', true ),
                    'url'     => cbdas_sl_get_store_url( $store->ID ),
                );
            }
        }

        if ( count( $data['stores'] ) === 1 ) {
            $data['center'] = array(
                'lat' => $data['stores'][0]['lat'],
                'lng' => $data['stores'][0]['lng'],
            );
        } elseif ( count( $data['stores'] ) > 1 ) {
            $data['fitBounds'] = true;
        }

        return $data;
    }

    private function get_store_by_slug( $slug ) {
        $posts = get_posts( array(
            'post_type'   => 'store_location',
            'name'        => sanitize_title( $slug ),
            'numberposts' => 1,
            'post_status' => 'publish',
        ) );
        return ! empty( $posts ) ? $posts[0] : null;
    }

    private function get_stores_by_area( $state_slug, $city_slug = '' ) {
        $tax_query = array();

        if ( ! empty( $city_slug ) ) {
            $city_term = get_term_by( 'slug', sanitize_title( $city_slug ), 'store_area' );
            if ( $city_term ) {
                $tax_query[] = array(
                    'taxonomy' => 'store_area',
                    'field'    => 'term_id',
                    'terms'    => $city_term->term_id,
                );
            }
        } else {
            $state_term = get_term_by( 'slug', sanitize_title( $state_slug ), 'store_area' );
            if ( $state_term ) {
                $tax_query[] = array(
                    'taxonomy' => 'store_area',
                    'field'    => 'term_id',
                    'terms'    => $state_term->term_id,
                );
            }
        }

        return get_posts( array(
            'post_type'   => 'store_location',
            'numberposts' => -1,
            'post_status' => 'publish',
            'tax_query'   => $tax_query,
        ) );
    }

    public static function slug_to_name( $slug ) {
        return ucwords( str_replace( '-', ' ', sanitize_title( $slug ) ) );
    }
}

/**
 * Helper: get store URL
 */
function cbdas_sl_get_store_url( $store_id ) {
    $state = get_post_meta( $store_id, '_cbdas_sl_state', true );
    $city  = get_post_meta( $store_id, '_cbdas_sl_city', true );
    $post  = get_post( $store_id );

    if ( ! $post || ! $state || ! $city ) return home_url( '/store-locator/' );

    return home_url( '/cbd-store-locator/' . sanitize_title( $state ) . '/' . sanitize_title( $city ) . '/' . $post->post_name . '/' );
}

/**
 * Helper: get city URL
 */
function cbdas_sl_get_city_url( $state_slug, $city_slug ) {
    return home_url( '/store-locator/' . sanitize_title( $state_slug ) . '/' . sanitize_title( $city_slug ) . '/' );
}

/**
 * Helper: get state URL
 */
function cbdas_sl_get_state_url( $state_slug ) {
    return home_url( '/store-locator/' . sanitize_title( $state_slug ) . '/' );
}

/**
 * Helper: get all states with store counts
 */
function cbdas_sl_get_all_states() {
    return get_terms( array(
        'taxonomy'   => 'store_area',
        'parent'     => 0,
        'hide_empty' => true,
    ) );
}

/**
 * Helper: get cities in a state
 */
function cbdas_sl_get_cities_in_state( $state_slug ) {
    $state_term = get_term_by( 'slug', sanitize_title( $state_slug ), 'store_area' );
    if ( ! $state_term ) return array();

    return get_terms( array(
        'taxonomy'   => 'store_area',
        'parent'     => $state_term->term_id,
        'hide_empty' => true,
    ) );
}

/**
 * Helper: get top stores for a state or city
 */
function cbdas_sl_get_top_stores( $state_slug, $city_slug = '', $limit = 3 ) {
    $tax_query = array();

    if ( ! empty( $city_slug ) ) {
        $term = get_term_by( 'slug', sanitize_title( $city_slug ), 'store_area' );
    } else {
        $term = get_term_by( 'slug', sanitize_title( $state_slug ), 'store_area' );
    }

    if ( $term ) {
        $tax_query[] = array(
            'taxonomy' => 'store_area',
            'field'    => 'term_id',
            'terms'    => $term->term_id,
        );
    }

    return get_posts( array(
        'post_type'   => 'store_location',
        'numberposts' => $limit,
        'post_status' => 'publish',
        'tax_query'   => $tax_query,
    ) );
}

/**
 * Helper: get store count for a term
 */
function cbdas_sl_get_store_count( $term_id ) {
    $term = get_term( $term_id, 'store_area' );
    if ( ! $term || is_wp_error( $term ) ) return 0;

    // Query unique posts assigned to this term or its children
    $posts = get_posts( array(
        'post_type'   => 'store_location',
        'numberposts' => -1,
        'post_status' => 'publish',
        'fields'      => 'ids',
        'tax_query'   => array(
            array(
                'taxonomy'         => 'store_area',
                'field'            => 'term_id',
                'terms'            => $term_id,
                'include_children' => true,
            ),
        ),
    ) );

    return count( $posts );
}

/**
 * Helper: get FAQs
 */
function cbdas_sl_get_faqs() {
    $faqs = get_option( 'cbdas_sl_faqs', array() );
    return is_array( $faqs ) ? $faqs : array();
}
