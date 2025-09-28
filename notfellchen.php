<?php
/*
Plugin Name:  Notfellchen
Plugin URI:   https://notfellchen.org
Description:  A plugin to display data from Notfellchen.org in your WordPress site
Version:      0.1.0
Author:       Julian-Samuel Gebühr
Author URI:   https://hyteck.de
License:      AGPL-3.0
License URI:  https://www.gnu.org/licenses/agpl-3.0.txt
Domain Path:  /languages
*/

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

if ( ! class_exists( 'Parsedown' ) ) {
    require_once __DIR__ . '/parsedown/Parsedown.php';
}

// --- Settings ---
const NOTFELLCHEN_OPTION = 'notfellchen_settings';

function notfellchen_get_settings() {
    $defaults = array(
            'api_token' => '',
    );

    $opts = get_option( NOTFELLCHEN_OPTION, array() );

    return wp_parse_args( $opts, $defaults );
}

function notfellchen_register_settings() {
    register_setting( 'notfellchen_options_group', NOTFELLCHEN_OPTION, 'notfellchen_sanitize_settings' );

    add_settings_section(
            'notfellchen_main_section',
            __( 'Notfellchen Einstellungen', 'notfellchen' ),
            function () {
                echo '<p>' . esc_html__( 'Konfiguration für das Notfellchen-Plugin.', 'notfellchen' ) . '</p>';
            },
            'notfellchen'
    );

    add_settings_field(
            'api_token',
            __( 'API Token', 'notfellchen' ),
            'notfellchen_field_api_token',
            'notfellchen',
            'notfellchen_main_section'
    );
}

add_action( 'admin_init', 'notfellchen_register_settings' );

function notfellchen_sanitize_settings( $input ) {
    $sanitized = array();

    if ( isset( $input['api_token'] ) ) {
        // store token as string, trim whitespace
        $sanitized['api_token'] = sanitize_text_field( $input['api_token'] );
    }

    return $sanitized;
}

function notfellchen_field_api_token() {
    $opts = notfellchen_get_settings();
    printf(
            '<input type="password" name="%1$s[api_token]" value="%2$s" class="regular-text" />',
            esc_attr( NOTFELLCHEN_OPTION ),
            esc_attr( $opts['api_token'] )
    );
}

function notfellchen_options_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    ?>
    <div class="wrap">
        <h1><?php esc_html_e( 'Notfellchen Einstellungen', 'notfellchen' ); ?></h1>
        <form method="post" action="options.php">
            <?php
            settings_fields( 'notfellchen_options_group' );
            do_settings_sections( 'notfellchen' );
            submit_button();
            ?>
        </form>
    </div>
    <?php
}

function notfellchen_add_admin_menu() {
    add_options_page(
            __( 'Notfellchen', 'notfellchen' ),
            __( 'Notfellchen', 'notfellchen' ),
            'manage_options',
            'notfellchen',
            'notfellchen_options_page'
    );
}

add_action( 'admin_menu', 'notfellchen_add_admin_menu' );

function notfellchen_adoption_notices_enqueue_styles() {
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

add_action( 'wp_enqueue_scripts', 'notfellchen_adoption_notices_enqueue_styles' );

wp_enqueue_script_module( 'photoswipe', plugins_url( '/js/photoswipe.js', __FILE__ ) );
wp_enqueue_script_module( 'modal-trigger', plugins_url( '/js/modal-trigger.js', __FILE__ ) );


function notfellchen_add_read_more( $text, $key ) {
    $replacement = '… <a class="js-modal-trigger" data-target="notfellchen-modal-adoption-notice-' . esc_attr( $key ) . '">'
                   . __( 'weiterlesen', 'notfellchen' ) . '</a></p>';
    // Replace the last closing </p>
    $result = preg_replace( '/<\/p>$/', $replacement, $text );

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
function notfellchen_adoption_notices_fetch( $organization_id, $api_token ) {
    $organization_id = intval( $organization_id );

    if ( ! $organization_id ) {
        return '<p>' . esc_html__( 'Ungültige Organisations-ID.', 'notfellchen' ) . '</p>';
    }

    if ( empty( $api_token ) ) {
        return '<p>' . esc_html__( 'API-Token nicht konfiguriert.', 'notfellchen' ) . '</p>';
    }

    $headers = array( 'Authorization' => 'Token ' . $api_token );

    $url = esc_url_raw( "https://notfellchen.org/api/organizations/{$organization_id}/adoption-notices?status=active&in_hierarchy=true" );

    $response    = wp_remote_get( $url, array( 'headers' => $headers, 'timeout' => 10 ) );
    $status_code = wp_remote_retrieve_response_code( $response );
    $body        = wp_remote_retrieve_body( $response );
    $data        = json_decode( $body, true );

    ob_start();

    if ( $status_code != 200 ) { ?>
        <div class="message is-warning">
            <div class="message-header">
                Fehler beim Datenabruf
            </div>
            <div class="message-body content">
                <?php
                echo "<p>Status Code: " . esc_html( $status_code ) . "</p>"; ?>
                <p>
                    <?php
                    if ( empty( $data ) ) {
                        ?>Keine Daten in der Antwort des Servers<?php
                    } else {
                        echo esc_html( wp_remote_retrieve_body( $response ) );
                    }
                    ?>
                </p>
            </div>
        </div>
        <?php return ob_get_clean();
    }

    if ( is_wp_error( $response ) ) {
        return '<p>' . esc_html__( 'Technischer Fehler beim Abruf der Vermittlungen.', 'notfellchen' ) . '</p>';
    }

    $body = wp_remote_retrieve_body( $response );
    $data = json_decode( $body, true );

    if ( empty( $data ) || ! is_array( $data ) ) {
        ?>
        <div class="message is-warning">
            <div class="message-header">
                <?php esc_html__( 'Keine Vermittlungen gefunden.', 'notfellchen' ) ?>
            </div>
            <div class="message-body content">
                Es konnten keine aktuellen Vermittlungen gefunden werden. Schau zu einem späteren Zeitpunkt noch einmal
                oder nutze die <a href="https://notfellchen.org/suchen/">Umkreissuche</a>.
            </div>
        </div>
        <?php return ob_get_clean();
    }

    $Parsedown = new Parsedown();
    $Parsedown->setSafeMode( true );

    echo '<div class="">';

    $allowed_html = notfellchen_allowed_html();

    foreach ( $data as $key => $adoption_notice ) {
        $name            = isset( $adoption_notice['name'] ) ? $adoption_notice['name'] : '';
        $url             = $adoption_notice['url'] ?? '';
        $description_raw = isset( $adoption_notice['description'] ) ? $adoption_notice['description'] : '';

        ?>
        <div class="notfellchen-card">
            <div class="notfellchen-card-header">
                <h3 class="notfellchen-card-header-title"><?php echo esc_html( $name ); ?></h3>
            </div>
            <div class="notfellchen-card-content">
                <?php if ( ! empty( $adoption_notice['photos'] ) && is_array( $adoption_notice['photos'] ) ): ?>
                    <div class="notfellchen-photo-gallery notfellchen-gallery notfellchen-block">
                        <?php foreach ( $adoption_notice['photos'] as $photo ):
                            if ( ! is_array( $photo ) ) {
                                continue;
                            }

                            $img_url = isset( $photo['image'] ) ? $photo['image'] : '';
                            $img_alt = isset( $photo['alt_text'] ) ? $photo['alt_text'] : '';
                            $width   = isset( $photo['width'] ) ? intval( $photo['width'] ) : '';
                            $height  = isset( $photo['height'] ) ? intval( $photo['height'] ) : '';
                            ?>
                            <div class="notfellchen-gallery-photo">
                                <a href="<?php echo esc_url( $img_url ); ?>"
                                   data-pswp-width="<?php echo esc_attr( $width ); ?>"
                                   data-pswp-height="<?php echo esc_attr( $height ); ?>"
                                   target="_blank" rel="noopener noreferrer"><img
                                            src="<?php echo esc_url( $img_url ); ?>"
                                            alt="<?php echo esc_attr( $img_alt ); ?>">
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <hr>
                <?php endif; ?>

                <div class="notfellchen-block">
                    <?php if ( ! empty( $adoption_notice['location_details'] ) ): ?>
                        <p>
                            <strong><?php echo esc_html__( 'Standort:', 'notfellchen' ); ?></strong> <?php echo esc_html( $adoption_notice['location_details'] ); ?>
                        </p>
                    <?php endif; ?>

                    <?php

                    // If long, shorten and add modal trigger
                    if ( mb_strlen( $description_raw ) > 150 ) {
                        $excerpt_raw = mb_substr( $description_raw, 0, 150 );

                        $description_html = $Parsedown->text( $excerpt_raw );

                        // apply kses with explicit whitelist, then add read more link
                        $description_safe = wp_kses( $description_html, $allowed_html );

                        // ensure it ends with </p> so read-more replacement works
                        if ( substr( $description_safe, - 4 ) !== '</p>' ) {
                            $description_safe .= '</p>';
                        }

                        echo notfellchen_add_read_more( $description_safe, $key );

                    } else {
                        $description_html = $Parsedown->text( $description_raw );
                        echo wp_kses( $description_html, $allowed_html );
                    }
                    ?>
                </div>
            </div>
            <div class="notfellchen-card-footer">

                <footer class="notfellchen-card-footer-item">
                    <?php
                    if ( $url ) : ?>
                        <a href="<?php echo esc_url( $url ); ?>" target="_blank"
                           rel="noopener noreferrer"><?php echo esc_html__( 'Mehr Informationen', 'notfellchen' ); ?></a>
                    <?php endif; ?>
                </footer>
            </div>
        </div>

        <?php if ( isset( $adoption_notice['description'] ) ) : ?>
            <dialog id="notfellchen-modal-adoption-notice-<?php echo esc_attr( $key ); ?>"
                    class="notfellchen-modal notfellchen-card" closedby="any">
                <header class="notfellchen-card-header">
                    <h2 class="notfellchen-card-header-title"><?php echo esc_html__( 'Beschreibung', 'notfellchen' ); ?></h2>
                    <button class="notfellchen-delete"
                            aria-label="<?php echo esc_attr__( 'Schließen', 'notfellchen' ); ?>">x
                    </button>
                </header>
                <section class="notfellchen-card-content">
                    <div class="">
                        <?php
                        $description_html = $Parsedown->text( $adoption_notice['description'] );
                        echo wp_kses( $description_html, $allowed_html );
                        ?>
                    </div>
                </section>
                <footer class="notfellchen-card-footer">
                    <div class="notfellchen-card-footer-item">
                        <?php if ( ! empty( $url ) ) : ?>
                            <a href="<?php echo esc_url( $url ); ?>" class="button is-primary is-fullwidth"
                               rel="noopener noreferrer"><?php echo esc_html__( 'Mehr erfahren', 'notfellchen' ); ?></a>
                        <?php endif; ?>
                    </div>
                </footer>
            </dialog>
        <?php endif; ?>

        <?php
    }

    echo '</div>';

    return ob_get_clean();
}

/**
 * Shortcode handler
 * Usage: [adoption_notices org_id="123"]
 */
function notfellchen_adoption_notices_shortcode( $atts ) {
    $opts = notfellchen_get_settings();

    $atts = shortcode_atts( array( 'org_id' => 0 ), $atts, 'adoption_notices' );

    if ( ! $atts['org_id'] ) {
        return '<p>Please provide a valid organization ID.</p>';
    } else {
        $organization_id = $atts['org_id'];
    }

    $api_token = isset( $opts['api_token'] ) ? $opts['api_token'] : '';

    return notfellchen_adoption_notices_fetch( $organization_id, $api_token );
}

add_shortcode( 'notfellchen_adoption_notices', 'notfellchen_adoption_notices_shortcode' );

