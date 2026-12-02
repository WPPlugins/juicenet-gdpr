<?php if ( ! defined( 'ABSPATH' ) ) { exit; }

/* BANNER DEI COOKIE: vanilla-cookieconsent 3.3.0 (MIT, vendor/vanilla-cookieconsent)
   Consenso per categoria e per singolo servizio. Il blocco dei servizi è di include/blocker.php e js/consent-blocker.js:
   la libreria gestisce banner, pannello delle preferenze, validità e revisione del consenso, la riattivazione degli
   script della pagina (manageScriptTags: il server li marca con data-category/data-service) e la cancellazione dei
   cookie dei servizi rifiutati (autoClear, eraseCookies). Al plugin restano: il riconoscimento dei servizi, gli iframe
   e gli script aggiunti dopo l'avvio da altri script (la libreria raccoglie gli script una sola volta). */

define( 'JUICENET_GDPR_CONSENT_COOKIE', 'cc_cookie' );

/* CATEGORIE DEL BANNER (oltre ai cookie tecnici, sempre attivi) */
function juicenet_gdpr_consent_categories() {
	return array(
		'analytics' => array(
			'title'       => __( 'Statistics', 'juicenet-gdpr' ),
			'description' => __( 'They measure how the site is used, to improve it.', 'juicenet-gdpr' ),
		),
		'marketing' => array(
			'title'       => __( 'Marketing', 'juicenet-gdpr' ),
			'description' => __( 'They measure the results of advertising campaigns and can be used to show you ads related to your interests.', 'juicenet-gdpr' ),
		),
		'media'     => array(
			'title'       => __( 'Embedded content', 'juicenet-gdpr' ),
			'description' => __( 'Videos, maps and other content from other sites, which can save their own cookies.', 'juicenet-gdpr' ),
		),
	);
}

/* SERVIZI DA ACCETTARE, per categoria: categoria => array( id servizio => etichetta ).
   Servizi spuntati che richiedono consenso (escluso reCAPTCHA, mai bloccato), Google Analytics e l'opzione iframe esterni. */
function juicenet_gdpr_consent_services_by_category() {
	$out = array();
	if ( '' !== (string) get_option( 'juicenet_gdpr_google_analytics_code' ) ) {
		$out['analytics']['google_analytics'] = 'Google Analytics';
	}
	$selected = get_option( 'juicenet_gdpr_cookies' );
	if ( is_array( $selected ) ) {
		foreach ( juicenet_gdpr_cookie_catalog() as $id => $c ) {
			// solo servizi con consenso e con una categoria del banner (reCAPTCHA è tecnico: non compare)
			if ( empty( $c['consent'] ) || 'technical' === $c['cat'] || ! in_array( $id, $selected, true ) ) { continue; }
			$out[ $c['cat'] ][ $id ] = $c['label'];
		}
	}
	if ( juicenet_gdpr_block_all_iframes() ) {
		$out['media']['external'] = __( 'Other embedded content', 'juicenet-gdpr' );
	}
	// stesso ordine delle categorie
	$sorted = array();
	foreach ( array_keys( juicenet_gdpr_consent_categories() ) as $cat ) {
		if ( ! empty( $out[ $cat ] ) ) { $sorted[ $cat ] = $out[ $cat ]; }
	}
	return $sorted;
}

/* CATEGORIA DI OGNI SERVIZIO: id servizio => categoria */
function juicenet_gdpr_service_categories() {
	$map = array();
	foreach ( juicenet_gdpr_consent_services_by_category() as $cat => $services ) {
		foreach ( array_keys( $services ) as $id ) { $map[ $id ] = $cat; }
	}
	return $map;
}

/* REVISIONE DEL CONSENSO: cambia quando cambiano i servizi da accettare, e il banner richiede il consenso */
function juicenet_gdpr_consent_revision() {
	$rev = crc32( (string) wp_json_encode( juicenet_gdpr_service_categories() ) ) & 0x7fffffff;
	return $rev ? $rev : 1;
}

/* COLORI: testo bianco o quasi nero, quello con più contrasto sullo sfondo (WCAG) */
function juicenet_gdpr_luminance( $hex ) {
	$hex = ltrim( (string) $hex, '#' );
	if ( 3 === strlen( $hex ) ) { $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2]; }
	if ( ! preg_match( '/^[0-9a-f]{6}$/i', $hex ) ) { return 1.0; }
	$l = array();
	foreach ( str_split( $hex, 2 ) as $c ) {
		$v   = hexdec( $c ) / 255;
		$l[] = $v <= 0.03928 ? $v / 12.92 : pow( ( $v + 0.055 ) / 1.055, 2.4 );
	}
	return 0.2126 * $l[0] + 0.7152 * $l[1] + 0.0722 * $l[2];
}
function juicenet_gdpr_text_color( $hex ) {
	$lum = juicenet_gdpr_luminance( $hex );
	return ( 1.05 / ( $lum + 0.05 ) ) >= ( ( $lum + 0.05 ) / ( 0.0052 + 0.05 ) ) ? '#ffffff' : '#111111';
}

/* CONFIGURAZIONE DELLA LIBRERIA (categorie e testi) */
function juicenet_gdpr_banner_config() {
	$cats       = juicenet_gdpr_consent_categories();
	$by_cat     = juicenet_gdpr_consent_services_by_category();
	$categories = array( 'necessary' => array( 'enabled' => true, 'readOnly' => true ) );
	$sections   = array(
		array( 'description' => esc_html__( 'Choose which cookies to allow. You can change your choice at any time with the cookie preferences button at the bottom of the page.', 'juicenet-gdpr' ) ),
		array(
			'title'          => esc_html__( 'Technical cookies', 'juicenet-gdpr' ),
			'description'    => esc_html__( 'Needed for the site to work and to remember your choices. They cannot be disabled.', 'juicenet-gdpr' ),
			'linkedCategory' => 'necessary',
		),
	);
	// Cookie del sito da cancellare quando un servizio o una categoria vengono rifiutati: lo fa la libreria (autoClear)
	$cookie_names = juicenet_gdpr_service_cookie_names();
	foreach ( $by_cat as $cat => $services ) {
		$list    = array();
		$all_cat = array();
		foreach ( $services as $id => $label ) {
			$names        = isset( $cookie_names[ $id ] ) ? $cookie_names[ $id ] : array();
			$all_cat      = array_merge( $all_cat, $names );
			$list[ $id ]  = array( 'label' => esc_html( $label ), 'cookies' => $names );
		}
		$categories[ $cat ] = array( 'enabled' => false, 'services' => $list, 'autoClear' => array( 'cookies' => array_values( array_unique( $all_cat ) ) ) );
		$sections[] = array( 'title' => esc_html( $cats[ $cat ]['title'] ), 'description' => esc_html( $cats[ $cat ]['description'] ), 'linkedCategory' => $cat );
	}
	$policy = juicenet_gdpr_page_url( 'cookie_page' );
	$target = 'on' === get_option( 'juicenet_gdpr_link_blank' ) ? ' target="_blank" rel="noopener"' : '';
	$link   = '' !== $policy ? ' <a href="' . esc_url( $policy ) . '"' . $target . '>' . esc_html( juicenet_gdpr_option( 'testo_link' ) ) . '</a>' : '';
	if ( '' !== $link ) {
		$sections[] = array( 'title' => esc_html__( 'More information', 'juicenet-gdpr' ), 'description' => esc_html__( 'All the details are in the cookie policy:', 'juicenet-gdpr' ) . $link );
	}
	return array(
		'revision'   => juicenet_gdpr_consent_revision(),
		'cookieName' => JUICENET_GDPR_CONSENT_COOKIE,
		'lang'       => strtolower( substr( get_locale(), 0, 2 ) ),
		'gui'        => juicenet_gdpr_banner_gui(),
		'preview'    => juicenet_gdpr_is_preview(),
		'categories' => $categories,
		'texts'      => array(
			'consentModal'     => array(
				'title'              => esc_html__( 'Cookies used on the website!', 'juicenet-gdpr' ),
				'description'        => '{{revisionMessage}}' . wp_kses_post( juicenet_gdpr_option( 'testo_banner' ) ) . $link,
				'acceptAllBtn'       => esc_html( juicenet_gdpr_option( 'testo_allow' ) ),
				'acceptNecessaryBtn' => esc_html( juicenet_gdpr_option( 'testo_deny' ) ),
				'showPreferencesBtn' => esc_html__( 'Manage preferences', 'juicenet-gdpr' ),
				'closeIconLabel'     => esc_html__( 'Decline all and close', 'juicenet-gdpr' ),
				'revisionMessage'    => '<span class="jg-revision">' . esc_html__( 'The services used by the site have changed since your last choice: please choose again.', 'juicenet-gdpr' ) . '</span> ',
			),
			'preferencesModal' => array(
				'title'               => esc_html__( 'Cookie preferences', 'juicenet-gdpr' ),
				'acceptAllBtn'        => esc_html( juicenet_gdpr_option( 'testo_allow' ) ),
				'acceptNecessaryBtn'  => esc_html( juicenet_gdpr_option( 'testo_deny' ) ),
				'savePreferencesBtn'  => esc_html__( 'Save preferences', 'juicenet-gdpr' ),
				'closeIconLabel'      => esc_html__( 'Close', 'juicenet-gdpr' ),
				'serviceCounterLabel' => esc_html__( 'Service|Services', 'juicenet-gdpr' ),
				'sections'            => $sections,
			),
		),
	);
}

/* ASPETTO SCELTO NELL'ADMIN: layout e posizione del banner, lato del pulsante preferenze, font */
function juicenet_gdpr_banner_layouts() {
	return array(
		'box'       => __( 'Box', 'juicenet-gdpr' ),
		'box wide'  => __( 'Wide box', 'juicenet-gdpr' ),
		'cloud'     => __( 'Cloud (wide, centred buttons)', 'juicenet-gdpr' ),
		'bar'       => __( 'Bar across the page', 'juicenet-gdpr' ),
	);
}
function juicenet_gdpr_banner_positions() {
	return array(
		'bottom left'   => __( 'Bottom left', 'juicenet-gdpr' ),
		'bottom center' => __( 'Bottom centre', 'juicenet-gdpr' ),
		'bottom right'  => __( 'Bottom right', 'juicenet-gdpr' ),
		'middle center' => __( 'Centre of the page', 'juicenet-gdpr' ),
		'top center'    => __( 'Top centre', 'juicenet-gdpr' ),
	);
}
function juicenet_gdpr_banner_style( $key ) {
	$value   = (string) get_option( 'juicenet_gdpr_banner_' . $key );
	$allowed = array(
		'layout'   => array_keys( juicenet_gdpr_banner_layouts() ),
		'position' => array_keys( juicenet_gdpr_banner_positions() ),
		'side'     => array( 'left', 'right' ),
		'font'     => array( 'theme', 'system' ),
	);
	return in_array( $value, $allowed[ $key ], true ) ? $value : $allowed[ $key ][0];
}
/* Opzioni grafiche della libreria; la barra va solo in alto o in basso */
function juicenet_gdpr_banner_gui() {
	$layout   = juicenet_gdpr_banner_style( 'layout' );
	$position = juicenet_gdpr_banner_style( 'position' );
	if ( 'bar' === $layout ) {
		$position = 0 === strpos( $position, 'top' ) ? 'top' : 'bottom';
	}
	$gui = array(
		'consentModal'     => array( 'layout' => $layout, 'position' => $position, 'equalWeightButtons' => true ),
		'preferencesModal' => array( 'layout' => 'box', 'equalWeightButtons' => true ),
	);
	return apply_filters( 'juicenet_gdpr_banner_gui', $gui );
}

/* CSS: quello della libreria e quello del plugin (css/juicenet-gdpr.css, con le variabili --jg-* per i designer).
   I colori dell'admin vengono aggiunti come variabili --jg-* su :where(:root): il CSS del tema li può sostituire. */
add_action( 'wp_enqueue_scripts', 'juicenet_gdpr_banner_styles' );
function juicenet_gdpr_banner_styles() {
	if ( 'on' !== get_option( 'juicenet_gdpr_show_banner' ) ) { return; }
	wp_enqueue_style( 'juicenet-gdpr-cookieconsent', JUICENET_GDPR_PLUGIN_URL . 'vendor/vanilla-cookieconsent/cookieconsent.css', array(), '3.3.0' );
	wp_enqueue_style( 'juicenet-gdpr', JUICENET_GDPR_PLUGIN_URL . 'css/juicenet-gdpr.css', array( 'juicenet-gdpr-cookieconsent' ), JUICENET_GDPR_VERSION );
	$colors = juicenet_gdpr_banner_colors();
	$vars   = '';
	foreach ( $colors as $name => $value ) { $vars .= '--jg-' . $name . ':' . $value . ';'; }
	wp_add_inline_style( 'juicenet-gdpr', ':where(:root){' . $vars . '}' );
	juicenet_gdpr_banner_scripts();
}

/* Colori dell'admin come variabili: il testo (bianco o quasi nero) è scelto per contrasto con lo sfondo.
   I colori del testo delle descrizioni, del testo dei pulsanti e dei pulsanti in hover (sfondo e testo) sono facoltativi: se vuoti restano automatici. */
function juicenet_gdpr_banner_colors() {
	$bg  = sanitize_hex_color( juicenet_gdpr_option( 'popup_color' ) );
	$btn = sanitize_hex_color( juicenet_gdpr_option( 'button_color' ) );
	$bg  = $bg ? $bg : '#252e39';
	$btn = $btn ? $btn : '#14a7d0';
	$btn_text = sanitize_hex_color( (string) get_option( 'juicenet_gdpr_button_text_color' ) );
	$colors   = array(
		'bg'       => $bg,
		'text'     => juicenet_gdpr_text_color( $bg ),
		'btn-bg'   => $btn,
		'btn-text' => $btn_text ? $btn_text : juicenet_gdpr_text_color( $btn ),
	);
	$optional = array(
		'text-soft'      => 'description_color',
		'btn-hover-bg'   => 'button_hover_color',
		'btn-hover-text' => 'button_hover_text_color',
	);
	foreach ( $optional as $name => $key ) {
		$value = sanitize_hex_color( (string) get_option( 'juicenet_gdpr_' . $key ) );
		if ( $value ) { $colors[ $name ] = $value; }
	}
	return $colors;
}

/* CLASSI SU <html> per lo schema scuro della libreria, il font e il lato del pulsante preferenze (codice JS inline) */
function juicenet_gdpr_html_classes_js() {
	$colors  = juicenet_gdpr_banner_colors();
	$classes = array();
	if ( '#ffffff' === $colors['text'] ) { $classes[] = 'cc--darkmode'; }
	if ( 'theme' === juicenet_gdpr_banner_style( 'font' ) ) { $classes[] = 'jg-font-theme'; }
	if ( 'right' === juicenet_gdpr_banner_style( 'side' ) ) { $classes[] = 'jg-prefs-right'; }
	$classes = array_filter( array_map( 'sanitize_html_class', (array) apply_filters( 'juicenet_gdpr_html_classes', $classes ) ) );
	return $classes ? 'document.documentElement.classList.add(' . implode( ',', array_map( 'juicenet_gdpr_js', $classes ) ) . ");\n" : '';
}

/* ANTEPRIMA per gli amministratori: ?jg_preview=1 mostra il banner anche a chi ha già scelto (le scelte non vanno nel registro) */
function juicenet_gdpr_is_preview() {
	return isset( $_GET['jg_preview'] ) && is_user_logged_in() && current_user_can( 'manage_options' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
}

/* FOOTER: pulsante "Preferenze cookie" (solo HTML; va prima degli script, che lo collegano al pannello) */
add_action( 'wp_footer', 'juicenet_gdpr_banner_footer', 5 );
function juicenet_gdpr_banner_footer() {
	if ( 'on' !== get_option( 'juicenet_gdpr_show_banner' ) ) { return; }
	?>
<button type="button" class="jg-prefs-btn" data-cc="show-preferencesModal" aria-label="<?php esc_attr_e( 'Cookie preferences', 'juicenet-gdpr' ); ?>" title="<?php esc_attr_e( 'Cookie preferences', 'juicenet-gdpr' ); ?>"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M21.6 11.3a3 3 0 0 1-3.4-3.1 3 3 0 0 1-3.6-3.6A3 3 0 0 1 12.7 2 10 10 0 1 0 22 12c0-.2 0-.5-.4-.7ZM8 9.5A1.5 1.5 0 1 1 8 12.5 1.5 1.5 0 0 1 8 9.5Zm1 6a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3Zm6 .5a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3Zm-3-4a1 1 0 1 1 0 2 1 1 0 0 1 0-2Z"/></svg></button>
	<?php
}

/* SCRIPT DEL BANNER nel footer: libreria, configurazione (inline) e avvio (js/banner.js) */
function juicenet_gdpr_banner_scripts() {
	wp_enqueue_script( 'juicenet-gdpr-cookieconsent', JUICENET_GDPR_PLUGIN_URL . 'vendor/vanilla-cookieconsent/cookieconsent.umd.js', array( 'juicenet-gdpr-consent' ), '3.3.0', true );
	wp_enqueue_script( 'juicenet-gdpr-banner', JUICENET_GDPR_PLUGIN_URL . 'js/banner.js', array( 'juicenet-gdpr-cookieconsent' ), JUICENET_GDPR_VERSION, true );
	wp_add_inline_script( 'juicenet-gdpr-banner', JUICENET_GDPR_KEEP . "\nwindow.juicenetGdprBannerConfig = " . wp_json_encode( juicenet_gdpr_banner_config(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';', 'before' );
}
