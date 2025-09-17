<?php
/*
Plugin Name:  Notfellchen
Plugin URI:   https://notfellchen.org
Description:  A plugin to display data from Notfellchen.org in your WordPress site
Version:      0.1
Author:       Julian-Samuel Gebühr
Author URI:   https://hyteck.de
License:      AGPL-3.0
License URI:  https://www.gnu.org/licenses/agpl-3.0.txt
Domain Path:  /languages
*/


if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

// Load translations
function notfellchen_load_textdomain() {
    load_plugin_textdomain( 'notfellchen', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}

add_action( 'plugins_loaded', 'notfellchen_load_textdomain' );

if ( ! class_exists( 'Parsedown' ) ) {
    require_once __DIR__ . '/parsedown/Parsedown.php';
}


/**
 * Enqueue external stylesheet
 */
function adoption_notices_enqueue_styles() {
    wp_enqueue_style(
            'adoption-notices-main',
            'https://notfellchen.org/static/fellchensammlung/css/main.css',
            array(),
            null
    );

    wp_enqueue_style(
            'photoswipe',
            'https://notfellchen.org/static/fellchensammlung/css/photoswipe.css',
    );
    wp_enqueue_style(
            'notfellchen-plugin-main',
            plugins_url( '/css/main.css', __FILE__ ),
    );
}

add_action( 'wp_enqueue_scripts', 'adoption_notices_enqueue_styles' );

wp_enqueue_script_module( 'photoswipe', plugins_url( '/js/photoswipe.js', __FILE__ ) );
wp_enqueue_script_module( 'modal-trigger', plugins_url( '/js/modal-trigger.js', __FILE__ ) );


function notfellchen_add_read_more( $text, $key ) {
    $replacement = '… <a class="js-modal-trigger" data-target="modal-adoption-notice' . esc_attr( $key ) . '">'
                   . esc_html__( 'weiterlesen', 'notfellchen' ) . '</a></p>';
    // Replace the last closing </p>
    $result = preg_replace('/<\/p>$/', $replacement, $text);

    return $result === null ? $text : $result;
}



/**
 * Fetch adoption notices from API
 */
function adoption_notices_fetch( $organization_id, $api_token ) {
    $headers  = array( "Authorization" => "Token " . $api_token );
    $response = wp_remote_get( "https://notfellchen.org/api/organizations/" . intval( $organization_id ) . "/adoption-notices?status=active&in_hierarchy=true", array( "headers" => $headers ) );

    if ( is_wp_error( $response ) ) {
        return '<p>Technischer Fehler beim Abruf der Vermittlungen.</p>';
    }

    $body = wp_remote_retrieve_body( $response );
    $data = json_decode( $body, true );

    if ( empty( $data ) || ! is_array( $data ) ) {
        return '<p>Keine Vermittlungen gefunden.</p>';
    }

    ob_start();


    $Parsedown = new Parsedown();
    $Parsedown->setSafeMode( true );

    echo '<div class="">';

    foreach ( $data as $key => $adoption_notice ) {
        $name = isset( $adoption_notice['name'] ) ? $adoption_notice['name'] : '';

        ?>
        <div class="card an-card">
            <div class="card-header">
                <h3 class="card-header-title"><?php echo esc_html( $name ); ?></h3>
            </div>
            <div class="card-content">
                <?php if ( ! empty( $adoption_notice['photos'] ) && is_array( $adoption_notice['photos'] ) ): ?>
                    <div class="photo-gallery gallery block">
                        <?php foreach ( $adoption_notice['photos'] as $photo ):
                            if ( ! is_array( $photo ) ) {
                                continue;
                            }

                            $img_url = isset( $photo['image'] ) ? esc_url( $photo['image'] ) : '';
                            $img_alt = isset( $photo['alt_text'] ) ? $photo['alt_text'] : '';
                            $width   = isset( $photo['width'] ) ? intval( $photo['width'] ) : '';
                            $height  = isset( $photo['height'] ) ? intval( $photo['height'] ) : '';
                            ?>
                            <div class="gallery-photo">
                                <a href="<?php echo $img_url; ?>"
                                   data-pswp-width="<?php echo esc_attr( $width ); ?>"
                                   data-pswp-height="<?php echo esc_attr( $height ); ?>"
                                   target="_blank" rel="noopener noreferrer"><img src="<?php echo $img_url; ?>"
                                                                                  alt="<?php echo esc_attr( $img_alt ); ?>">
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <hr>
                <?php endif; ?>

                <div class="content block">
                    <?php if ( ! empty( $adoption_notice['location_details'] ) ): ?>
                        <p><strong>Standort:</strong> <?php echo esc_html( $adoption_notice['location_details'] ); ?>
                        </p>
                    <?php endif; ?>
                    <?php
                    if (mb_strlen($adoption_notice['description']) > 150) { //use mb_strlen for utf-8
                        $description = $Parsedown->text(substr($adoption_notice['description'], 0, 150));

                        echo addReadMore($description, $key);
                        
                    } else {
                        $description = $Parsedown->text( $adoption_notice['description'] );

                        echo $description;
                    }
                    ?>
                </div>
            </div>
            <div class="card-footer">

                <footer class="card-footer-item">
                    <a href="<?php echo esc_attr($adoption_notice['url']);?>" target="_blank">Mehr Informationen</a>
                </footer>
            </div>
        </div>

        <div id="modal-adoption-notice<?php echo $key ?>" class="modal">
            <div class="modal-background"></div>
            <div class="modal-card">
                <header class="modal-card-head">
                    <p class="modal-card-title">Beschreibung</p>
                    <button class="delete" aria-label="Schließen"></button>
                </header>
                <section class="modal-card-body">
                    <div class="content">
                        <?php
                        $description = $Parsedown->text( $adoption_notice['description'] );

                        echo $description;
                        ?>
                    </div>
                </section>
                <footer class="modal-card-foot">
                    <a href="<?php echo esc_attr( $adoption_notice['url'] ); ?>"
                       class="button is-primary is-fullwidth">
                        Mehr erfahren
                    </a>
                </footer>
            </div>
        </div>
        <?php

    }

    echo '</div>';

    return ob_get_clean();
}

/**
 * Shortcode handler
 * Usage: [adoption_notices id="123" api_toke="VERY_SECRET"]
 */
function adoption_notices_shortcode( $atts ) {
    $atts = shortcode_atts(
            array( 'id' => 0, 'api_token' => '' ),
            $atts,
            'adoption_notices'
    );

    if ( ! $atts['id'] ) {
        return '<p>Please provide a valid organization ID.</p>';
    }

    return adoption_notices_fetch( $atts['id'], $atts['api_token'] );
}

add_shortcode( 'adoption_notices', 'adoption_notices_shortcode' );
