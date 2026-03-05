<?php
/**
 * Template: Single Store (image + details, map, Google reviews, FAQ)
 */

if ( ! defined( 'ABSPATH' ) ) exit;

$store_slug = get_query_var( 'cbdas_sl_store' );
$state_slug = get_query_var( 'cbdas_sl_state' );
$city_slug  = get_query_var( 'cbdas_sl_city' );
$state_name = CBDAS_SL_Frontend::slug_to_name( $state_slug );
$city_name  = CBDAS_SL_Frontend::slug_to_name( $city_slug );

$store_posts = get_posts( array(
    'post_type'   => 'store_location',
    'name'        => sanitize_title( $store_slug ),
    'numberposts' => 1,
    'post_status' => 'publish',
) );

if ( empty( $store_posts ) ) {
    global $wp_query;
    $wp_query->set_404();
    status_header( 404 );
    get_template_part( '404' );
    return;
}

$store    = $store_posts[0];
$address  = get_post_meta( $store->ID, '_cbdas_sl_address', true );
$city     = get_post_meta( $store->ID, '_cbdas_sl_city', true );
$state    = get_post_meta( $store->ID, '_cbdas_sl_state', true );
$zip      = get_post_meta( $store->ID, '_cbdas_sl_zip', true );
$phone    = get_post_meta( $store->ID, '_cbdas_sl_phone', true );
$lat      = get_post_meta( $store->ID, '_cbdas_sl_lat', true );
$lng      = get_post_meta( $store->ID, '_cbdas_sl_lng', true );
$place_id = get_post_meta( $store->ID, '_cbdas_sl_place_id', true );
$image_id = get_post_meta( $store->ID, '_cbdas_sl_store_image_id', true );
$faqs     = cbdas_sl_get_faqs();

$image_url = '';
if ( $image_id ) {
    $image_url = wp_get_attachment_image_url( $image_id, 'large' );
}
if ( ! $image_url && has_post_thumbnail( $store->ID ) ) {
    $image_url = get_the_post_thumbnail_url( $store->ID, 'large' );
}

// Fetch reviews server-side for initial render
$reviews_data = null;
if ( $place_id ) {
    $google_api   = new CBDAS_SL_Google_API();
    $reviews_data = $google_api->get_place_reviews( $place_id );
}

get_header(); ?>

<div class="cbdas-sl-wrap">

    <nav class="cbdas-sl-breadcrumb">
        <a href="<?php echo esc_url( home_url( '/store-locator/' ) ); ?>">Store Locator</a>
        <span class="cbdas-sl-breadcrumb-sep">/</span>
        <a href="<?php echo esc_url( cbdas_sl_get_state_url( $state_slug ) ); ?>"><?php echo esc_html( $state_name ); ?></a>
        <span class="cbdas-sl-breadcrumb-sep">/</span>
        <a href="<?php echo esc_url( cbdas_sl_get_city_url( $state_slug, $city_slug ) ); ?>"><?php echo esc_html( $city_name ); ?></a>
        <span class="cbdas-sl-breadcrumb-sep">/</span>
        <span><?php echo esc_html( get_the_title( $store->ID ) ); ?></span>
    </nav>

    <div class="cbdas-sl-store-header">
        <?php if ( $image_url ) : ?>
            <div class="cbdas-sl-store-image">
                <img src="<?php echo esc_url( $image_url ); ?>" alt="<?php echo esc_attr( get_the_title( $store->ID ) ); ?>" />
            </div>
        <?php endif; ?>

        <div class="cbdas-sl-store-details">
            <h1 class="cbdas-sl-store-title"><?php echo esc_html( get_the_title( $store->ID ) ); ?></h1>

            <?php if ( $address ) : ?>
                <p class="cbdas-sl-store-address">
                    <?php echo esc_html( $address ); ?><br>
                    <?php echo esc_html( "$city, $state $zip" ); ?>
                </p>
            <?php endif; ?>

            <?php if ( $phone ) : ?>
                <p class="cbdas-sl-store-phone">
                    <a href="tel:<?php echo esc_attr( $phone ); ?>"><?php echo esc_html( $phone ); ?></a>
                </p>
            <?php endif; ?>

            <?php
            $opening_hours = $reviews_data && ! empty( $reviews_data['opening_hours'] ) ? $reviews_data['opening_hours'] : null;
            if ( $opening_hours && ! empty( $opening_hours['weekday_text'] ) ) : ?>
                <div class="cbdas-sl-store-hours">
                    <h3>Store Hours</h3>
                    <?php if ( isset( $opening_hours['open_now'] ) ) : ?>
                        <p class="cbdas-sl-open-status <?php echo $opening_hours['open_now'] ? 'cbdas-sl-open' : 'cbdas-sl-closed'; ?>">
                            <?php echo $opening_hours['open_now'] ? 'Open Now' : 'Closed Now'; ?>
                        </p>
                    <?php endif; ?>
                    <table class="cbdas-sl-hours-table">
                        <?php foreach ( $opening_hours['weekday_text'] as $day_text ) :
                            $parts = explode( ': ', $day_text, 2 );
                            $day_name = isset( $parts[0] ) ? $parts[0] : '';
                            $day_time = isset( $parts[1] ) ? $parts[1] : '';
                        ?>
                            <tr>
                                <td class="cbdas-sl-hours-day"><?php echo esc_html( $day_name ); ?></td>
                                <td class="cbdas-sl-hours-time"><?php echo esc_html( $day_time ); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php
    $map_query = get_the_title( $store->ID );
    if ( $address ) $map_query .= ', ' . $address;
    if ( $city )    $map_query .= ', ' . $city;
    if ( $state )   $map_query .= ', ' . $state;
    if ( $zip )     $map_query .= ' ' . $zip;
    $map_embed_url = 'https://maps.google.com/maps?' . http_build_query( array(
        'q'      => $map_query,
        'hl'     => 'en',
        'z'      => 15,
        'output' => 'embed',
    ) );
    ?>
    <div class="cbdas-sl-map-section">
        <iframe class="cbdas-sl-map cbdas-sl-map-single" src="<?php echo esc_url( $map_embed_url ); ?>" frameborder="0" allowfullscreen loading="lazy"></iframe>
    </div>

    <?php if ( $reviews_data && ! empty( $reviews_data['reviews'] ) ) : ?>
        <div class="cbdas-sl-reviews-section">
            <h2 class="cbdas-sl-section-title">Google Reviews</h2>

            <div class="cbdas-sl-reviews-summary">
                <div class="cbdas-sl-rating-big">
                    <span class="cbdas-sl-rating-number"><?php echo esc_html( number_format( $reviews_data['rating'], 1 ) ); ?></span>
                    <div class="cbdas-sl-rating-stars">
                        <?php echo cbdas_sl_render_stars( $reviews_data['rating'] ); ?>
                    </div>
                    <span class="cbdas-sl-rating-count"><?php echo esc_html( $reviews_data['user_ratings_total'] ); ?> reviews</span>
                </div>
            </div>

            <div class="cbdas-sl-reviews-list">
                <?php foreach ( $reviews_data['reviews'] as $review ) : ?>
                    <div class="cbdas-sl-review-card">
                        <div class="cbdas-sl-review-header">
                            <?php if ( ! empty( $review['profile_photo_url'] ) ) : ?>
                                <img src="<?php echo esc_url( $review['profile_photo_url'] ); ?>" alt="" class="cbdas-sl-review-avatar" />
                            <?php endif; ?>
                            <div>
                                <strong class="cbdas-sl-review-author"><?php echo esc_html( $review['author_name'] ); ?></strong>
                                <div class="cbdas-sl-review-meta">
                                    <?php echo cbdas_sl_render_stars( $review['rating'] ); ?>
                                    <span class="cbdas-sl-review-time"><?php echo esc_html( $review['relative_time_description'] ); ?></span>
                                </div>
                            </div>
                        </div>
                        <?php if ( ! empty( $review['text'] ) ) : ?>
                            <p class="cbdas-sl-review-text"><?php echo esc_html( $review['text'] ); ?></p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if ( ! empty( $faqs ) ) : ?>
        <div class="cbdas-sl-faq-section">
            <h2 class="cbdas-sl-section-title">Frequently Asked Questions</h2>
            <div class="cbdas-sl-faq-list">
                <?php foreach ( $faqs as $faq ) : ?>
                    <div class="cbdas-sl-faq-item">
                        <button class="cbdas-sl-faq-question" aria-expanded="false">
                            <span><?php echo esc_html( $faq['question'] ); ?></span>
                            <svg class="cbdas-sl-faq-icon" width="20" height="20" viewBox="0 0 20 20" fill="none">
                                <path d="M5 7.5L10 12.5L15 7.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </button>
                        <div class="cbdas-sl-faq-answer">
                            <?php echo wp_kses_post( wpautop( $faq['answer'] ) ); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

</div>

<?php get_footer(); ?>

<?php
/**
 * Render star rating HTML
 */
function cbdas_sl_render_stars( $rating ) {
    $rating = (float) $rating;
    $html   = '<span class="cbdas-sl-stars">';
    for ( $i = 1; $i <= 5; $i++ ) {
        if ( $rating >= $i ) {
            $html .= '<span class="cbdas-sl-star cbdas-sl-star-full">&#9733;</span>';
        } elseif ( $rating >= $i - 0.5 ) {
            $html .= '<span class="cbdas-sl-star cbdas-sl-star-half">&#9733;</span>';
        } else {
            $html .= '<span class="cbdas-sl-star cbdas-sl-star-empty">&#9734;</span>';
        }
    }
    $html .= '</span>';
    return $html;
}
