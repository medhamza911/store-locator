<?php
/**
 * Plugin Name: CBDAS Store Locator
 * Description: Store locator with SEO-friendly URLs, Google Maps, and Google Places reviews for CBD American Shaman.
 * Version: 1.0.0
 * Author: CBD American Shaman
 * Text Domain: cbdas-store-locator
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'CBDAS_SL_VERSION', '1.0.0' );
define( 'CBDAS_SL_PATH', plugin_dir_path( __FILE__ ) );
define( 'CBDAS_SL_URL', plugin_dir_url( __FILE__ ) );

require_once CBDAS_SL_PATH . 'includes/class-cpt.php';
require_once CBDAS_SL_PATH . 'includes/class-admin.php';
require_once CBDAS_SL_PATH . 'includes/class-frontend.php';
require_once CBDAS_SL_PATH . 'includes/class-google-api.php';

function cbdas_sl_init() {
    new CBDAS_SL_CPT();
    new CBDAS_SL_Admin();
    new CBDAS_SL_Frontend();
    new CBDAS_SL_Google_API();
}
add_action( 'plugins_loaded', 'cbdas_sl_init' );

function cbdas_sl_activate() {
    $cpt = new CBDAS_SL_CPT();
    $cpt->register_post_type();
    $cpt->register_taxonomy();

    $frontend = new CBDAS_SL_Frontend();
    $frontend->add_rewrite_rules();

    flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'cbdas_sl_activate' );

function cbdas_sl_deactivate() {
    flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'cbdas_sl_deactivate' );
