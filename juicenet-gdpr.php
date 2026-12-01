<?php
	
/**
 * @package JuiceNet GDPR
 */
/*
Plugin Name: JuiceNet GDPR
Plugin URI: https://www.juicenet.it/contatti/
Description: Cookie consent banner by category and service, blocking of non-essential services until consent, consent log and ready-made privacy and cookie policy pages.
Author: Fabiano Capobianchi
Version: 1.2.5
Requires at least: 5.0
Requires PHP: 7.4
Author URI: https://www.juicenet.it/
License: GPLv2 or later
Text Domain: juicenet-gdpr
Domain Path: /languages
*/

/*
This program is free software; you can redistribute it and/or
modify it under the terms of the GNU General Public License
as published by the Free Software Foundation; either version 2
of the License, or (at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
GNU General Public License for more details.

You should have received a copy of the GNU General Public License
along with this program; if not, write to the Free Software
Foundation, Inc., 51 Franklin Street, Fifth Floor, Boston, MA  02110-1301, USA.

Copyright 2005-2026 Fabiano Capobianchi.
*/



if ( ! defined( 'ABSPATH' ) ) { exit; }

/* DEFINISCO URL E PATH */
define( 'JUICENET_GDPR_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'JUICENET_GDPR_PLUGIN_URL', plugins_url( '/', __FILE__ ) );
define( 'JUICENET_GDPR_VERSION', '1.2.5' );
/* DATA DEI TESTI DELLE POLICY (cartella /texts, Y-m-d): da aggiornare ogni volta che cambiano i testi o le voci del catalogo */
define( 'JUICENET_GDPR_TEXTS_DATE', '2026-11-30' );

/* INCLUDO TUTTI I FILE */
include_once(JUICENET_GDPR_PLUGIN_DIR.'/include/cookie-catalog.php');
include_once(JUICENET_GDPR_PLUGIN_DIR.'/include/blocker.php');
include_once(JUICENET_GDPR_PLUGIN_DIR.'/include/consent-log.php');
include_once(JUICENET_GDPR_PLUGIN_DIR.'/include/banner.php');
include_once(JUICENET_GDPR_PLUGIN_DIR.'/include/design-page.php');

/* ATTIVAZIONE: crea la tabella del registro dei consensi. DISATTIVAZIONE: ferma la pulizia giornaliera (i dati restano) */
register_activation_hook( __FILE__, 'juicenet_gdpr_consent_log_install' );
register_deactivation_hook( __FILE__, 'juicenet_gdpr_deactivate' );
function juicenet_gdpr_deactivate() {
	wp_clear_scheduled_hook( 'juicenet_gdpr_consent_log_purge' );
}
include_once(JUICENET_GDPR_PLUGIN_DIR.'/include/adminpage.php');
include_once(JUICENET_GDPR_PLUGIN_DIR.'/include/shortcode.php');
include_once(JUICENET_GDPR_PLUGIN_DIR.'/include/widgets.php');

/* CARICA LE TRADUZIONI DEL PLUGIN (cartella /languages) */
add_action( 'init', 'juicenet_gdpr_load_textdomain' );
function juicenet_gdpr_load_textdomain() {
	// traduzione italiana inclusa nel plugin (/languages), usata anche dove non c'è il pacchetto di translate.wordpress.org
	load_plugin_textdomain( 'juicenet-gdpr', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}

/* VERO SE LA LINGUA DEL SITO È L'ITALIANO (it_IT, it_CH, ...) */
function juicenet_gdpr_is_italian() {
	return 0 === strpos( get_locale(), 'it_' );
}

/* CSS DELLE PAGINE POLICY: solo nelle pagine che le mostrano (pagine scelte nelle impostazioni o con lo shortcode) */
add_action( 'wp_enqueue_scripts', 'juicenet_gdpr_script' );
function juicenet_gdpr_script() {
	if ( ! juicenet_gdpr_is_policy_page() ) { return; }
	wp_enqueue_style( 'juicenet-gdpr-policy-theme', JUICENET_GDPR_PLUGIN_URL.'css/policy-theme.css', array(), JUICENET_GDPR_VERSION );
}

/* VERO SE LA PAGINA CORRENTE MOSTRA LA PRIVACY O LA COOKIE POLICY */
function juicenet_gdpr_is_policy_page() {
	if ( ! is_singular() ) { return false; }
	$post_id = get_queried_object_id();
	if ( ! $post_id ) { return false; }
	if ( juicenet_gdpr_page_id( 'privacy_page' ) === (int) $post_id || juicenet_gdpr_page_id( 'cookie_page' ) === (int) $post_id ) {
		return true;
	}
	$content = get_post_field( 'post_content', $post_id );
	return has_shortcode( $content, 'JGDPR_PRIVACY_POLICY' ) || has_shortcode( $content, 'JGDPR_COOKIE_POLICY' );
}


/* VALORI PREDEFINITI DELLE OPZIONI DEL BANNER (usati se l'opzione non è ancora stata salvata) */
function juicenet_gdpr_option( $key ) {
	$defaults = array(
		'testo_banner' => __( 'This website or the third-party tools it uses rely on cookies that are necessary for its operation and useful for the purposes described in the cookie policy. If you want to know more or deny consent to all or some cookies, see the:', 'juicenet-gdpr' ),
		'testo_allow'  => __( 'Accept', 'juicenet-gdpr' ),
		'testo_deny'   => __( 'Decline', 'juicenet-gdpr' ),
		'testo_link'   => __( 'Read more', 'juicenet-gdpr' ),
		'popup_color'  => '#252e39',
		'button_color' => '#14a7d0',
	);
	$value = get_option( 'juicenet_gdpr_' . $key );
	if ( isset( $defaults[ $key ] ) && ( '' === (string) $value || juicenet_gdpr_is_default_text( $key, $value ) ) ) {
		return $defaults[ $key ];
	}
	return $value;
}

/* TESTI DEL BANNER NON PERSONALIZZATI: la pagina di amministrazione propone i testi predefiniti nella lingua di chi la usa,
   e salvandola finivano nel database come testi fissi (es. "Accetta" anche sul sito in inglese).
   Un testo uguale a quello predefinito, in inglese o in una delle traduzioni del plugin, segue la lingua del sito.
   Gli originali inglesi devono restare uguali a quelli di juicenet_gdpr_option(). */
function juicenet_gdpr_is_default_text( $key, $value ) {
	static $mos = null;
	$msgids = array(
		'testo_banner' => 'This website or the third-party tools it uses rely on cookies that are necessary for its operation and useful for the purposes described in the cookie policy. If you want to know more or deny consent to all or some cookies, see the:',
		'testo_allow'  => 'Accept',
		'testo_deny'   => 'Decline',
		'testo_link'   => 'Read more',
	);
	// Testi predefiniti delle versioni precedenti, salvati così da quei siti
	$legacy = array(
		'testo_banner' => array( 'Questo sito o gli strumenti terzi da questo utilizzati si avvalgono di cookie necessari al funzionamento ed utili alle finalità illustrate nella cookie policy. Se vuoi saperne di più o negare il consenso a tutti o ad alcuni cookie, consulta la' ),
	);
	if ( ! isset( $msgids[ $key ] ) ) { return false; }
	if ( null === $mos ) {
		$mos = array();
		$files = array_merge(
			(array) glob( JUICENET_GDPR_PLUGIN_DIR . 'languages/juicenet-gdpr-*.mo' ),
			(array) glob( WP_LANG_DIR . '/plugins/juicenet-gdpr-*.mo' )
		);
		foreach ( array_filter( $files ) as $file ) {
			if ( ! class_exists( 'MO' ) ) { break; }
			$mo = new MO();
			if ( $mo->import_from_file( $file ) ) { $mos[] = $mo; }
		}
	}
	$variants = array_merge( array( $msgids[ $key ] ), isset( $legacy[ $key ] ) ? $legacy[ $key ] : array() );
	foreach ( $mos as $mo ) { $variants[] = $mo->translate( $msgids[ $key ] ); }
	$norm = function ( $s ) {
		return rtrim( trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( (string) $s ), ENT_QUOTES, 'UTF-8' ) ) ), ':' );
	};
	return in_array( $norm( $value ), array_map( $norm, $variants ), true );
}

/* PAGINE PRIVACY E COOKIE POLICY: l'opzione contiene l'ID della pagina scelta
   (compatibile con le versioni precedenti, dove era salvato lo slug come testo) */
function juicenet_gdpr_page_id( $key ) {
	$value = (string) get_option( 'juicenet_gdpr_' . $key );
	if ( '' === $value ) { return 0; }
	if ( ctype_digit( $value ) ) { return (int) $value; }
	$page = get_page_by_path( $value ); // vecchio formato: slug
	return $page ? (int) $page->ID : 0;
}
function juicenet_gdpr_page_url( $key ) {
	$id = juicenet_gdpr_page_id( $key );
	if ( $id ) {
		$url = get_permalink( $id );
		if ( $url ) { return $url; }
	}
	$legacy = (string) get_option( 'juicenet_gdpr_' . $key );
	if ( '' !== $legacy && ! ctype_digit( $legacy ) ) {
		return get_site_url() . '/' . $legacy; // vecchio formato: slug non risolvibile
	}
	return '';
}

/* CODIFICA UN VALORE PER L'USO SICURO DENTRO UN BLOCCO <script> */
function juicenet_gdpr_js( $value ) {
	return wp_json_encode( (string) $value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
}

/* SCRIPT DEL PLUGIN: registrati con wp_enqueue_script, dati e codice di configurazione con wp_add_inline_script.
   js/consent-blocker.js (blocco dei servizi lato browser) va nel <head> prima degli altri script, per fermare anche
   quelli aggiunti dinamicamente (es. Google Tag Manager): viene stampato subito con wp_print_scripts() a wp_head 2.
   Gli script inline del plugin iniziano con JUICENET_GDPR_KEEP, così il blocco lato server non li tocca anche se
   contengono i nomi dei servizi (include/blocker.php). Il banner è in include/banner.php. */
define( 'JUICENET_GDPR_KEEP', '/* jg-keep */' );

add_action( 'wp_enqueue_scripts', 'juicenet_gdpr_consent_script', 5 );
function juicenet_gdpr_consent_script() {
	if ( 'on' !== get_option( 'juicenet_gdpr_show_banner' ) ) { return; }
	wp_register_script( 'juicenet-gdpr-consent', JUICENET_GDPR_PLUGIN_URL . 'js/consent-blocker.js', array(), JUICENET_GDPR_VERSION, false );
	$before  = JUICENET_GDPR_KEEP . "\n";
	$before .= 'window.juicenetGdprBlockerConfig = ' . wp_json_encode( juicenet_gdpr_blocker_config(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ";\n";
	$before .= juicenet_gdpr_html_classes_js();
	$before .= juicenet_gdpr_google_analytics_js();
	wp_add_inline_script( 'juicenet-gdpr-consent', $before, 'before' );
	wp_enqueue_script( 'juicenet-gdpr-consent' );
}

add_action( 'wp_head', 'juicenet_gdpr_print_consent_script', 2 );
function juicenet_gdpr_print_consent_script() {
	if ( wp_script_is( 'juicenet-gdpr-consent', 'enqueued' ) ) { wp_print_scripts( 'juicenet-gdpr-consent' ); }
}

/* GOOGLE ANALYTICS: gtag.js viene caricato solo dopo il consenso (js/consent-blocker.js chiama juicenetGdprLoadGA) */
function juicenet_gdpr_google_analytics_js() {
	$ga = (string) get_option( 'juicenet_gdpr_google_analytics_code' );
	if ( '' === $ga ) { return ''; }
	$id = juicenet_gdpr_js( $ga );
	return "window.dataLayer = window.dataLayer || [];\n"
		. "function gtag(){dataLayer.push(arguments);}\n"
		. "window['ga-disable-' + " . $id . "] = true;\n"
		. "window.juicenetGdprLoadGA = function () {\n"
		. "\tvar id = " . $id . ";\n"
		. "\twindow['ga-disable-' + id] = false;\n"
		. "\tif (window.juicenetGdprGALoaded) { return; }\n"
		. "\twindow.juicenetGdprGALoaded = true;\n"
		. "\tvar s = document.createElement('script');\n"
		. "\ts.async = true;\n"
		. "\ts.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(id);\n"
		. "\tdocument.head.appendChild(s);\n"
		. "\tgtag('js', new Date());\n"
		. "\tgtag('config', id);\n"
		. "};\n";
}
