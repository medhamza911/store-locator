<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CBDAS_SL_Admin {

    public function __construct() {
        add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
        add_action( 'save_post_store_location', array( $this, 'save_meta' ) );
        add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );
        add_action( 'admin_post_cbdas_sl_delete_all', array( $this, 'handle_delete_all' ) );
    }

    public function add_meta_boxes() {
        add_meta_box(
            'cbdas_sl_store_details',
            'Store Details',
            array( $this, 'render_store_details_meta_box' ),
            'store_location',
            'normal',
            'high'
        );

        add_meta_box(
            'cbdas_sl_store_image',
            'Store Image',
            array( $this, 'render_store_image_meta_box' ),
            'store_location',
            'side',
            'default'
        );
    }

    public function render_store_details_meta_box( $post ) {
        wp_nonce_field( 'cbdas_sl_store_nonce', 'cbdas_sl_store_nonce_field' );

        $fields = array(
            '_cbdas_sl_address'  => array( 'label' => 'Street Address', 'type' => 'text' ),
            '_cbdas_sl_city'     => array( 'label' => 'City', 'type' => 'text' ),
            '_cbdas_sl_state'    => array( 'label' => 'State', 'type' => 'text' ),
            '_cbdas_sl_zip'      => array( 'label' => 'ZIP Code', 'type' => 'text' ),
            '_cbdas_sl_phone'    => array( 'label' => 'Phone Number', 'type' => 'text' ),
            '_cbdas_sl_lat'      => array( 'label' => 'Latitude', 'type' => 'text' ),
            '_cbdas_sl_lng'      => array( 'label' => 'Longitude', 'type' => 'text' ),
            '_cbdas_sl_place_id' => array( 'label' => 'Google Place ID', 'type' => 'text' ),
        );

        echo '<table class="form-table">';
        foreach ( $fields as $key => $field ) {
            $value = get_post_meta( $post->ID, $key, true );
            echo '<tr>';
            echo '<th><label for="' . esc_attr( $key ) . '">' . esc_html( $field['label'] ) . '</label></th>';
            echo '<td><input type="' . esc_attr( $field['type'] ) . '" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '" class="regular-text" /></td>';
            echo '</tr>';
        }
        echo '</table>';
    }

    public function render_store_image_meta_box( $post ) {
        $image_id  = get_post_meta( $post->ID, '_cbdas_sl_store_image_id', true );
        $image_url = $image_id ? wp_get_attachment_image_url( $image_id, 'medium' ) : '';

        echo '<div id="cbdas-sl-image-preview">';
        if ( $image_url ) {
            echo '<img src="' . esc_url( $image_url ) . '" style="max-width:100%;height:auto;" />';
        }
        echo '</div>';
        echo '<input type="hidden" id="cbdas_sl_store_image_id" name="_cbdas_sl_store_image_id" value="' . esc_attr( $image_id ) . '" />';
        echo '<p>';
        echo '<button type="button" class="button" id="cbdas-sl-upload-image">Select Image</button> ';
        echo '<button type="button" class="button" id="cbdas-sl-remove-image" ' . ( $image_id ? '' : 'style="display:none;"' ) . '>Remove Image</button>';
        echo '</p>';
    }

    public function save_meta( $post_id ) {
        if ( ! isset( $_POST['cbdas_sl_store_nonce_field'] ) ||
             ! wp_verify_nonce( $_POST['cbdas_sl_store_nonce_field'], 'cbdas_sl_store_nonce' ) ) {
            return;
        }
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
        if ( ! current_user_can( 'edit_post', $post_id ) ) return;

        $text_fields = array(
            '_cbdas_sl_address',
            '_cbdas_sl_city',
            '_cbdas_sl_state',
            '_cbdas_sl_zip',
            '_cbdas_sl_phone',
            '_cbdas_sl_lat',
            '_cbdas_sl_lng',
            '_cbdas_sl_place_id',
        );

        foreach ( $text_fields as $field ) {
            if ( isset( $_POST[ $field ] ) ) {
                update_post_meta( $post_id, $field, sanitize_text_field( $_POST[ $field ] ) );
            }
        }

        if ( isset( $_POST['_cbdas_sl_store_image_id'] ) ) {
            update_post_meta( $post_id, '_cbdas_sl_store_image_id', absint( $_POST['_cbdas_sl_store_image_id'] ) );
        }

        // Auto-assign taxonomy terms
        $city  = get_post_meta( $post_id, '_cbdas_sl_city', true );
        $state = get_post_meta( $post_id, '_cbdas_sl_state', true );

        if ( ! empty( $state ) ) {
            $state_term = term_exists( $state, 'store_area', 0 );
            if ( ! $state_term ) {
                $state_term = wp_insert_term( $state, 'store_area', array( 'parent' => 0 ) );
            }

            if ( ! is_wp_error( $state_term ) ) {
                $state_term_id = is_array( $state_term ) ? $state_term['term_id'] : $state_term;
                $terms_to_set  = array( (int) $state_term_id );

                if ( ! empty( $city ) ) {
                    $city_term = term_exists( $city, 'store_area', $state_term_id );
                    if ( ! $city_term ) {
                        $city_term = wp_insert_term( $city, 'store_area', array( 'parent' => (int) $state_term_id ) );
                    }
                    if ( ! is_wp_error( $city_term ) ) {
                        $city_term_id = is_array( $city_term ) ? $city_term['term_id'] : $city_term;
                        $terms_to_set[] = (int) $city_term_id;
                    }
                }

                wp_set_object_terms( $post_id, $terms_to_set, 'store_area' );
            }
        }
    }

    public function add_settings_page() {
        add_submenu_page(
            'edit.php?post_type=store_location',
            'Store Locator Settings',
            'Settings',
            'manage_options',
            'cbdas-sl-settings',
            array( $this, 'render_settings_page' )
        );
    }

    public function register_settings() {
        register_setting( 'cbdas_sl_settings', 'cbdas_sl_google_browser_key', 'sanitize_text_field' );
        register_setting( 'cbdas_sl_settings', 'cbdas_sl_google_server_key', 'sanitize_text_field' );
        register_setting( 'cbdas_sl_settings', 'cbdas_sl_faqs', array( $this, 'sanitize_faqs' ) );
    }

    public function sanitize_faqs( $input ) {
        if ( ! is_array( $input ) ) return array();

        $clean = array();
        foreach ( $input as $faq ) {
            if ( ! empty( trim( $faq['question'] ) ) && ! empty( trim( $faq['answer'] ) ) ) {
                $clean[] = array(
                    'question' => sanitize_text_field( $faq['question'] ),
                    'answer'   => wp_kses_post( $faq['answer'] ),
                );
            }
        }
        return $clean;
    }

    public function render_settings_page() {
        if ( ! empty( $_GET['cbdas_sl_msg'] ) ) {
            echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $_GET['cbdas_sl_msg'] ) . '</p></div>';
        }
        $browser_key = get_option( 'cbdas_sl_google_browser_key', '' );
        $server_key  = get_option( 'cbdas_sl_google_server_key', '' );
        $faqs        = get_option( 'cbdas_sl_faqs', array() );
        if ( ! is_array( $faqs ) ) $faqs = array();

        // Show fallback info
        $wpsl_settings = get_option( 'wpsl_settings', array() );
        $fallback_browser = ! empty( $wpsl_settings['api_browser_key'] ) ? $wpsl_settings['api_browser_key'] : '';
        $fallback_server  = ! empty( $wpsl_settings['api_server_key'] ) ? $wpsl_settings['api_server_key'] : '';
        ?>
        <div class="wrap">
            <h1>Store Locator Settings</h1>
            <form method="post" action="options.php">
                <?php settings_fields( 'cbdas_sl_settings' ); ?>

                <h2>Google API Keys</h2>
                <table class="form-table">
                    <tr>
                        <th><label for="cbdas_sl_google_browser_key">Google Maps Browser API Key</label></th>
                        <td>
                            <input type="text" id="cbdas_sl_google_browser_key" name="cbdas_sl_google_browser_key" value="<?php echo esc_attr( $browser_key ); ?>" class="regular-text" />
                            <?php if ( $fallback_browser && empty( $browser_key ) ) : ?>
                                <p class="description">Using WP Store Locator key: <?php echo esc_html( substr( $fallback_browser, 0, 10 ) . '...' ); ?></p>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="cbdas_sl_google_server_key">Google Server API Key</label></th>
                        <td>
                            <input type="text" id="cbdas_sl_google_server_key" name="cbdas_sl_google_server_key" value="<?php echo esc_attr( $server_key ); ?>" class="regular-text" />
                            <?php if ( $fallback_server && empty( $server_key ) ) : ?>
                                <p class="description">Using WP Store Locator key: <?php echo esc_html( substr( $fallback_server, 0, 10 ) . '...' ); ?></p>
                            <?php endif; ?>
                        </td>
                    </tr>
                </table>

                <h2>FAQ Section</h2>
                <p class="description">These FAQs appear on all store locator pages.</p>
                <div id="cbdas-sl-faqs-wrap">
                    <?php foreach ( $faqs as $i => $faq ) : ?>
                        <div class="cbdas-sl-faq-item" style="background:#f9f9f9;padding:15px;margin:10px 0;border:1px solid #ddd;">
                            <p>
                                <label><strong>Question:</strong></label><br>
                                <input type="text" name="cbdas_sl_faqs[<?php echo $i; ?>][question]" value="<?php echo esc_attr( $faq['question'] ); ?>" class="large-text" />
                            </p>
                            <p>
                                <label><strong>Answer:</strong></label><br>
                                <textarea name="cbdas_sl_faqs[<?php echo $i; ?>][answer]" rows="3" class="large-text"><?php echo esc_textarea( $faq['answer'] ); ?></textarea>
                            </p>
                            <button type="button" class="button cbdas-sl-remove-faq">Remove</button>
                        </div>
                    <?php endforeach; ?>
                </div>
                <button type="button" class="button" id="cbdas-sl-add-faq">Add FAQ</button>

                <?php submit_button(); ?>
            </form>

            <hr />

            <h2 style="color:#a00;">Danger Zone</h2>
            <p>Delete all store locations and store area taxonomy terms. This cannot be undone.</p>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('Are you sure? This will permanently delete ALL stores and areas.');">
                <input type="hidden" name="action" value="cbdas_sl_delete_all" />
                <?php wp_nonce_field( 'cbdas_sl_delete_all_nonce' ); ?>
                <p>
                    <label><input type="checkbox" name="delete_stores" value="1" /> Delete all stores</label><br>
                    <label><input type="checkbox" name="delete_areas" value="1" /> Delete all store areas</label>
                </p>
                <?php submit_button( 'Delete Selected', 'delete', 'submit-delete', false ); ?>
            </form>
        </div>

        <script>
        (function() {
            var wrap = document.getElementById('cbdas-sl-faqs-wrap');
            var addBtn = document.getElementById('cbdas-sl-add-faq');
            var index = <?php echo count( $faqs ); ?>;

            addBtn.addEventListener('click', function() {
                var item = document.createElement('div');
                item.className = 'cbdas-sl-faq-item';
                item.style.cssText = 'background:#f9f9f9;padding:15px;margin:10px 0;border:1px solid #ddd;';
                item.innerHTML = '<p><label><strong>Question:</strong></label><br>' +
                    '<input type="text" name="cbdas_sl_faqs[' + index + '][question]" class="large-text" /></p>' +
                    '<p><label><strong>Answer:</strong></label><br>' +
                    '<textarea name="cbdas_sl_faqs[' + index + '][answer]" rows="3" class="large-text"></textarea></p>' +
                    '<button type="button" class="button cbdas-sl-remove-faq">Remove</button>';
                wrap.appendChild(item);
                index++;
            });

            wrap.addEventListener('click', function(e) {
                if (e.target.classList.contains('cbdas-sl-remove-faq')) {
                    e.target.closest('.cbdas-sl-faq-item').remove();
                }
            });
        })();
        </script>
        <?php
    }

    public function handle_delete_all() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized' );
        }
        check_admin_referer( 'cbdas_sl_delete_all_nonce' );

        $deleted_stores = 0;
        $deleted_areas  = 0;

        if ( ! empty( $_POST['delete_stores'] ) ) {
            $stores = get_posts( array(
                'post_type'   => 'store_location',
                'numberposts' => -1,
                'post_status' => 'any',
                'fields'      => 'ids',
            ) );
            foreach ( $stores as $id ) {
                wp_delete_post( $id, true );
                $deleted_stores++;
            }
        }

        if ( ! empty( $_POST['delete_areas'] ) ) {
            $terms = get_terms( array(
                'taxonomy'   => 'store_area',
                'hide_empty' => false,
                'fields'     => 'ids',
            ) );
            if ( ! is_wp_error( $terms ) ) {
                foreach ( $terms as $term_id ) {
                    wp_delete_term( $term_id, 'store_area' );
                    $deleted_areas++;
                }
            }
        }

        $message = urlencode( "Deleted {$deleted_stores} stores and {$deleted_areas} areas." );
        wp_redirect( admin_url( 'edit.php?post_type=store_location&page=cbdas-sl-settings&cbdas_sl_msg=' . $message ) );
        exit;
    }

    public function enqueue_admin_scripts( $hook ) {
        global $post_type;

        if ( $post_type !== 'store_location' ) return;

        if ( $hook === 'post.php' || $hook === 'post-new.php' ) {
            wp_enqueue_media();
            wp_add_inline_script( 'jquery-core', '
                jQuery(document).ready(function($) {
                    var frame;
                    $("#cbdas-sl-upload-image").on("click", function(e) {
                        e.preventDefault();
                        if (frame) { frame.open(); return; }
                        frame = wp.media({
                            title: "Select Store Image",
                            button: { text: "Use this image" },
                            multiple: false
                        });
                        frame.on("select", function() {
                            var attachment = frame.state().get("selection").first().toJSON();
                            $("#cbdas_sl_store_image_id").val(attachment.id);
                            $("#cbdas-sl-image-preview").html("<img src=\'" + attachment.sizes.medium.url + "\' style=\'max-width:100%;height:auto;\' />");
                            $("#cbdas-sl-remove-image").show();
                        });
                        frame.open();
                    });
                    $("#cbdas-sl-remove-image").on("click", function(e) {
                        e.preventDefault();
                        $("#cbdas_sl_store_image_id").val("");
                        $("#cbdas-sl-image-preview").html("");
                        $(this).hide();
                    });
                });
            ' );
        }
    }
}
