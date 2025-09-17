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

function adoption_notices_enqueue_styles() {
    // Notfellchen style including bulma
    wp_enqueue_style(
            'notfellchen-general-main',
            plugins_url( '/css/notfellchen.css', __FILE__ )
    );

    // Plugin main style
    wp_enqueue_style(
            'notfellchen-plugin-main',
            plugins_url( '/css/main.css', __FILE__ )
    );

    // Photoswipe
    wp_enqueue_style(
            'notfellchen-photoswipe',
            plugins_url( '/css/photoswipe.css', __FILE__ )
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

// Define allowed HTML tags for markdown
function notfellchen_allowed_html() {
    return array(
            'a'          => array( 'href' => true, 'title' => true, 'target' => true, 'rel' => true ),
            'p'          => array(),
            'br'         => array(),
            'strong'     => array(),
            'em'         => array(),
            'ul'         => array(),
            'ol'         => array(),
            'li'         => array(),
            'img'        => array( 'src' => true, 'alt' => true, 'title' => true, 'width' => true, 'height' => true ),
            'blockquote' => array(),
            'code'       => array(),
            'pre'        => array(),
            'h1'         => array(),
            'h2'         => array(),
            'h3'         => array(),
            'h4'         => array(),
    );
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

    $allowed_html = notfellchen_allowed_html();

    foreach ( $data as $key => $adoption_notice ) {
        $name = isset( $adoption_notice['name'] ) ? $adoption_notice['name'] : '';
        $url = $adoption_notice['url'] ?? '';
        $description_raw = isset( $adoption_notice['description'] ) ? $adoption_notice['description'] : '';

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
                    <?php
                    if ( $url ) : ?>
                        <a href="<?php echo esc_url( $url ); ?>" target="_blank"
                           rel="noopener noreferrer"><?php echo esc_html__( 'Mehr Informationen', 'notfellchen' ); ?></a>
                    <?php endif; ?>
                </footer>
            </div>
        </div>

        <?php if ( isset( $adoption_notice['description'] ) ) : ?>
            <div id="modal-adoption-notice<?php echo esc_attr( $key ); ?>" class="modal">
                <div class="modal-background"></div>
                <div class="modal-card">
                    <header class="modal-card-head">
                        <p class="modal-card-title"><?php echo esc_html__( 'Beschreibung', 'notfellchen' ); ?></p>
                        <button class="delete"
                                aria-label="<?php echo esc_attr__( 'Schließen', 'notfellchen' ); ?>"></button>
                    </header>
                    <section class="modal-card-body">
                        <div class="content">
                            <?php
                            $description_html = $Parsedown->text( $adoption_notice['description'] );
                            echo wp_kses( $description_html, $allowed_html );
                            ?>
                        </div>
                    </section>
                    <footer class="modal-card-foot">
                        <?php if ( ! empty( $url ) ) : ?>
                            <a href="<?php echo esc_url( $url ); ?>" class="button is-primary is-fullwidth"
                               rel="noopener noreferrer"><?php echo esc_html__( 'Mehr erfahren', 'notfellchen' ); ?></a>
                        <?php endif; ?>
                    </footer>
                </div>
            </div>
        <?php endif; ?>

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
