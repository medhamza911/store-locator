<?php
/**
 * Template: Store Locator Archive (main page listing all states)
 */

if ( ! defined( 'ABSPATH' ) ) exit;

get_header(); ?>

<div class="cbdas-sl-wrap">
    <div class="cbdas-sl-header">
        <h1 class="cbdas-sl-page-title">CBD American Shaman Store Locator</h1>
        <p class="cbdas-sl-subtitle">Find a CBD American Shaman location near you. Browse by state to find stores in your area.</p>
        <div class="cbdas-sl-search-wrap">
            <input type="text" class="cbdas-sl-search-input" placeholder="Search for a state or city..." autocomplete="off" aria-label="Search locations">
            <div class="cbdas-sl-search-results" role="listbox" aria-label="Search results"></div>
        </div>
    </div>

    <?php
    $states = cbdas_sl_get_all_states();
    if ( ! empty( $states ) && ! is_wp_error( $states ) ) : ?>
        <div class="cbdas-sl-states-grid">
            <?php foreach ( $states as $state ) :
                $count = cbdas_sl_get_store_count( $state->term_id );
            ?>
                <a href="<?php echo esc_url( cbdas_sl_get_state_url( $state->slug ) ); ?>" class="cbdas-sl-state-card">
                    <h3 class="cbdas-sl-state-name"><?php echo esc_html( $state->name ); ?></h3>
                    <span class="cbdas-sl-store-count"><?php echo esc_html( $count ); ?> Store<?php echo $count !== 1 ? 's' : ''; ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php else : ?>
        <p class="cbdas-sl-no-results">No store locations found yet.</p>
    <?php endif; ?>

    <?php
    $faqs = cbdas_sl_get_faqs();
    if ( ! empty( $faqs ) ) : ?>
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
