<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CBDAS_SL_CPT {

    public function __construct() {
        add_action( 'init', array( $this, 'register_post_type' ), 5 );
        add_action( 'init', array( $this, 'register_taxonomy' ), 5 );
    }

    public function register_post_type() {
        $labels = array(
            'name'               => 'Store Locations',
            'singular_name'      => 'Store Location',
            'menu_name'          => 'Store Locator',
            'add_new'            => 'Add New',
            'add_new_item'       => 'Add New Store',
            'edit_item'          => 'Edit Store',
            'new_item'           => 'New Store',
            'view_item'          => 'View Store',
            'search_items'       => 'Search Stores',
            'not_found'          => 'No stores found',
            'not_found_in_trash' => 'No stores found in trash',
        );

        $args = array(
            'labels'       => $labels,
            'public'       => true,
            'show_ui'      => true,
            'show_in_menu' => true,
            'menu_icon'    => 'dashicons-location',
            'supports'     => array( 'title', 'thumbnail' ),
            'has_archive'  => false,
            'rewrite'      => false,
        );

        register_post_type( 'store_location', $args );
    }

    public function register_taxonomy() {
        $labels = array(
            'name'              => 'Store Areas',
            'singular_name'     => 'Store Area',
            'search_items'      => 'Search Store Areas',
            'all_items'         => 'All Store Areas',
            'parent_item'       => 'Parent Area (State)',
            'parent_item_colon' => 'Parent Area (State):',
            'edit_item'         => 'Edit Store Area',
            'update_item'       => 'Update Store Area',
            'add_new_item'      => 'Add New Store Area',
            'new_item_name'     => 'New Store Area Name',
            'menu_name'         => 'Store Areas',
        );

        $args = array(
            'hierarchical' => true,
            'labels'       => $labels,
            'show_ui'      => true,
            'show_in_menu' => true,
            'rewrite'      => false,
        );

        register_taxonomy( 'store_area', 'store_location', $args );
    }
}
