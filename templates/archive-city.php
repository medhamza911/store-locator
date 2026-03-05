<?php
/**
 * Template: City Archive (top stores + map, cities in state, all states, FAQ)
 */

if ( ! defined( 'ABSPATH' ) ) exit;

$state_slug = get_query_var( 'cbdas_sl_state' );
$city_slug  = get_query_var( 'cbdas_sl_city' );
$state_name = CBDAS_SL_Frontend::slug_to_name( $state_slug );
$city_name  = CBDAS_SL_Frontend::slug_to_name( $city_slug );
$top_stores = cbdas_sl_get_top_stores( $state_slug, $city_slug, 3 );
$cities     = cbdas_sl_get_cities_in_state( $state_slug );
$states     = cbdas_sl_get_all_states();
$faqs       = cbdas_sl_get_faqs();

get_header(); ?>

<div class="cbdas-sl-wrap">

    <nav class="cbdas-sl-breadcrumb">
        <a href="<?php echo esc_url( home_url( '/store-locator/' ) ); ?>">Store Locator</a>
        <span class="cbdas-sl-breadcrumb-sep">/</span>
        <a href="<?php echo esc_url( cbdas_sl_get_state_url( $state_slug ) ); ?>"><?php echo esc_html( $state_name ); ?></a>
        <span class="cbdas-sl-breadcrumb-sep">/</span>
        <span><?php echo esc_html( $city_name ); ?></span>
    </nav>

    <h1 class="cbdas-sl-page-title">CBD American Shaman Stores in <?php echo esc_html( $city_name ); ?>, <?php echo esc_html( $state_name ); ?></h1>

    <div class="cbdas-sl-search-wrap">
        <input type="text" class="cbdas-sl-search-input" placeholder="Search for a state or city..." autocomplete="off" aria-label="Search locations">
        <div class="cbdas-sl-search-results" role="listbox" aria-label="Search results"></div>
    </div>

    <?php if ( ! empty( $top_stores ) ) : ?>
        <div class="cbdas-sl-top-section">
            <div class="cbdas-sl-map-col">
                <div id="cbdas-sl-map" class="cbdas-sl-map"></div>
            </div>
            <div class="cbdas-sl-stores-col">
                <h2 class="cbdas-sl-section-title">Top Stores in <?php echo esc_html( $city_name ); ?></h2>
                <?php foreach ( $top_stores as $store ) :
                    $address = get_post_meta( $store->ID, '_cbdas_sl_address', true );
                    $city    = get_post_meta( $store->ID, '_cbdas_sl_city', true );
                    $st      = get_post_meta( $store->ID, '_cbdas_sl_state', true );
                    $zip     = get_post_meta( $store->ID, '_cbdas_sl_zip', true );
                    $phone   = get_post_meta( $store->ID, '_cbdas_sl_phone', true );
                ?>
                    <div class="cbdas-sl-store-card">
                        <h3 class="cbdas-sl-store-name">
                            <a href="<?php echo esc_url( cbdas_sl_get_store_url( $store->ID ) ); ?>">
                                <?php echo esc_html( get_the_title( $store->ID ) ); ?>
                            </a>
                        </h3>
                        <?php if ( $address ) : ?>
                            <p class="cbdas-sl-store-address"><?php echo esc_html( $address ); ?>, <?php echo esc_html( "$city, $st $zip" ); ?></p>
                        <?php endif; ?>
                        <?php if ( $phone ) : ?>
                            <p class="cbdas-sl-store-phone"><a href="tel:<?php echo esc_attr( $phone ); ?>"><?php echo esc_html( $phone ); ?></a></p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php else : ?>
        <p class="cbdas-sl-no-results">No stores found in <?php echo esc_html( $city_name ); ?>, <?php echo esc_html( $state_name ); ?>.</p>
    <?php endif; ?>

    <?php if ( ! empty( $cities ) && ! is_wp_error( $cities ) ) : ?>
        <div class="cbdas-sl-cities-section">
            <h2 class="cbdas-sl-section-title">Other Cities in <?php echo esc_html( $state_name ); ?></h2>
            <div class="cbdas-sl-cities-grid">
                <?php foreach ( $cities as $city_term ) :
                    $count = $city_term->count;
                ?>
                    <a href="<?php echo esc_url( cbdas_sl_get_city_url( $state_slug, $city_term->slug ) ); ?>" class="cbdas-sl-city-card<?php echo $city_term->slug === $city_slug ? ' cbdas-sl-current' : ''; ?>">
                        <span class="cbdas-sl-city-name"><?php echo esc_html( $city_term->name ); ?></span>
                        <span class="cbdas-sl-store-count"><?php echo esc_html( $count ); ?> Store<?php echo $count !== 1 ? 's' : ''; ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if ( ! empty( $states ) && ! is_wp_error( $states ) ) : ?>
        <div class="cbdas-sl-all-states-section">
            <h2 class="cbdas-sl-section-title">All States</h2>
            <div class="cbdas-sl-states-grid">
                <?php foreach ( $states as $state ) :
                    $count = cbdas_sl_get_store_count( $state->term_id );
                ?>
                    <a href="<?php echo esc_url( cbdas_sl_get_state_url( $state->slug ) ); ?>" class="cbdas-sl-state-card<?php echo $state->slug === $state_slug ? ' cbdas-sl-current' : ''; ?>">
                        <h3 class="cbdas-sl-state-name"><?php echo esc_html( $state->name ); ?></h3>
                        <span class="cbdas-sl-store-count"><?php echo esc_html( $count ); ?> Store<?php echo $count !== 1 ? 's' : ''; ?></span>
                    </a>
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
