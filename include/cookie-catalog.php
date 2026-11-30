<?php if ( ! defined( 'ABSPATH' ) ) { exit; }

/* CATALOGO DEI COOKIE COMUNI, selezionabili nella pagina di amministrazione.
   Le durate sono indicative: vanno verificate sul sito reale prima della pubblicazione.
   'cat': categoria, la stessa del banner (technical = cookie tecnici, sempre attivi; analytics, marketing, media
     = categorie che il visitatore accetta o rifiuta, include/banner.php)
   'policy': informativa privacy del fornitore, elencata nella cookie policy
   'block' (solo servizi con consenso): regole per bloccare il servizio prima del consenso (include/blocker.php)
     - scripts / iframes: host[/inizio del percorso] dell'URL in src (es. 'google.com/maps' vale anche per www.google.com/maps)
     - files: nome del file dello script o dell'iframe (es. matomo.js, afr.php di Revive), su qualsiasi host
     - inline: testo che riconosce uno script inline
     - after: testo che riconosce uno script inline che usa lo script del servizio appena lo trova (es. 'google.maps.'
       in una mappa scritta a mano): viene eseguito solo quando lo script del servizio è pronto (js/consent-blocker.js, REINIT)
     - containers: selettori CSS dei moduli dei temi disegnati da uno script del servizio (non da un iframe):
       prima del consenso vi compare sopra il riquadro del contenuto bloccato (js/consent-blocker.js)
   reCAPTCHA è tecnico e non viene bloccato: serve a proteggere i moduli (legittimo interesse del titolare). */
function juicenet_gdpr_cookie_categories() {
	return array(
		'technical' => __( 'Technical', 'juicenet-gdpr' ),
		'analytics' => __( 'Statistics', 'juicenet-gdpr' ),
		'marketing' => __( 'Marketing', 'juicenet-gdpr' ),
		'media'     => __( 'Embedded content', 'juicenet-gdpr' ),
	);
}

/* INFORMATIVE PRIVACY DEI FORNITORI */
function juicenet_gdpr_provider_policies() {
	// Link alle informative mostrati nella cookie policy: il plugin non carica nulla da questi indirizzi.
	// phpcs:disable PluginCheck.CodeAnalysis.Offloading.OffloadedContent
	return array(
		'google'     => 'https://policies.google.com/privacy',
		'microsoft'  => 'https://www.microsoft.com/privacy/privacystatement',
		'hotjar'     => 'https://www.hotjar.com/legal/policies/privacy/',
		'meta'       => 'https://www.facebook.com/privacy/policy/',
		'vimeo'      => 'https://vimeo.com/legal/privacy/policy',
		'cloudflare' => 'https://www.cloudflare.com/privacypolicy/',
	);
	// phpcs:enable PluginCheck.CodeAnalysis.Offloading.OffloadedContent
}

function juicenet_gdpr_cookie_catalog() {
	$site = __( 'This site', 'juicenet-gdpr' );
	return array(
		'wp_login'   => array( 'cat' => 'technical', 'label' => __( 'WordPress login and admin preferences', 'juicenet-gdpr' ), 'names' => array( 'wordpress_logged_in_*', 'wordpress_sec_*', 'wp-settings-*', 'wordpress_test_cookie' ), 'provider' => $site, 'purpose' => __( 'Login and preferences of users with an account', 'juicenet-gdpr' ), 'duration' => __( 'Session to 1 year', 'juicenet-gdpr' ), 'consent' => false ),
		'wp_comments' => array( 'cat' => 'technical', 'label' => __( 'Comments', 'juicenet-gdpr' ), 'names' => array( 'comment_author_*' ), 'provider' => $site, 'purpose' => __( 'Remember name, email and website of who writes a comment', 'juicenet-gdpr' ), 'duration' => __( '1 year', 'juicenet-gdpr' ), 'consent' => false ),
		'wp_postpass' => array( 'cat' => 'technical', 'label' => __( 'Password-protected content', 'juicenet-gdpr' ), 'names' => array( 'wp-postpass_*' ), 'provider' => $site, 'purpose' => __( 'Access to password-protected content', 'juicenet-gdpr' ), 'duration' => __( '10 days', 'juicenet-gdpr' ), 'consent' => false ),
		'woocommerce' => array( 'cat' => 'technical', 'label' => __( 'WooCommerce shop', 'juicenet-gdpr' ), 'names' => array( 'wp_woocommerce_session_*', 'woocommerce_cart_hash', 'woocommerce_items_in_cart' ), 'provider' => $site, 'purpose' => __( 'Shopping cart and checkout', 'juicenet-gdpr' ), 'duration' => __( 'Session to 2 days', 'juicenet-gdpr' ), 'consent' => false ),
		'language'   => array( 'cat' => 'technical', 'label' => __( 'Language selection (Polylang, WPML)', 'juicenet-gdpr' ), 'names' => array( 'pll_language', '_icl_current_language' ), 'provider' => $site, 'purpose' => __( 'Remember the language chosen', 'juicenet-gdpr' ), 'duration' => __( 'Up to 1 year', 'juicenet-gdpr' ), 'consent' => false ),
		'phpsessid'  => array( 'cat' => 'technical', 'label' => __( 'PHP session', 'juicenet-gdpr' ), 'names' => array( 'PHPSESSID' ), 'provider' => $site, 'purpose' => __( 'Session management', 'juicenet-gdpr' ), 'duration' => __( 'Session', 'juicenet-gdpr' ), 'consent' => false ),
		'cloudflare' => array( 'cat' => 'technical', 'label' => __( 'Cloudflare', 'juicenet-gdpr' ), 'names' => array( '__cf_bm' ), 'provider' => 'Cloudflare', 'policy' => 'cloudflare', 'purpose' => __( 'Protection from automated traffic', 'juicenet-gdpr' ), 'duration' => __( '30 minutes', 'juicenet-gdpr' ), 'consent' => false ),
		'matomo'     => array( 'cat' => 'analytics', 'label' => 'Matomo', 'names' => array( '_pk_id.*', '_pk_ses.*' ), 'provider' => 'Matomo', 'purpose' => __( 'Statistics on the use of the site', 'juicenet-gdpr' ), 'duration' => __( '30 minutes to 13 months', 'juicenet-gdpr' ), 'consent' => true, 'block' => array( 'scripts' => array(), 'files' => array( 'matomo.js', 'piwik.js' ), 'inline' => array( '_paq' ), 'iframes' => array() ) ),
		'hotjar'     => array( 'cat' => 'analytics', 'label' => 'Hotjar', 'names' => array( '_hjSessionUser_*', '_hjSession_*' ), 'provider' => 'Hotjar', 'policy' => 'hotjar', 'purpose' => __( 'Statistics on the use of the site, heatmaps and recordings of visits', 'juicenet-gdpr' ), 'duration' => __( '30 minutes to 1 year', 'juicenet-gdpr' ), 'consent' => true, 'block' => array( 'scripts' => array( 'static.hotjar.com', 'script.hotjar.com' ), 'inline' => array( '_hjSettings', 'static.hotjar.com' ), 'iframes' => array() ) ),
		'clarity'    => array( 'cat' => 'analytics', 'label' => 'Microsoft Clarity', 'names' => array( '_clck', '_clsk' ), 'provider' => 'Microsoft', 'policy' => 'microsoft', 'purpose' => __( 'Statistics on the use of the site, heatmaps and recordings of visits', 'juicenet-gdpr' ), 'duration' => __( '1 day to 1 year', 'juicenet-gdpr' ), 'consent' => true, 'block' => array( 'scripts' => array( 'clarity.ms' ), 'inline' => array( 'clarity.ms' ), 'iframes' => array() ) ),
		'google_ads' => array( 'cat' => 'marketing', 'label' => 'Google Ads', 'names' => array( '_gcl_au', 'IDE' ), 'provider' => 'Google', 'policy' => 'google', 'purpose' => __( 'Measurement of advertising campaigns and ads based on interests', 'juicenet-gdpr' ), 'duration' => __( '90 days to 13 months', 'juicenet-gdpr' ), 'consent' => true, 'block' => array( 'scripts' => array( 'googleadservices.com', 'googletagmanager.com/gtag/js?id=AW-' ), 'inline' => array( "'AW-", '"AW-', 'googleadservices.com' ), 'iframes' => array() ) ),
		'revive'     => array( 'cat' => 'marketing', 'label' => 'Revive Adserver', 'names' => array( 'OAID' ), 'provider' => 'Revive Adserver', 'purpose' => __( 'Advertising banners and limit on how many times they are shown to the same visitor', 'juicenet-gdpr' ), 'duration' => __( '1 year', 'juicenet-gdpr' ), 'consent' => true, 'block' => array( 'scripts' => array(), 'files' => array( 'asyncjs.php', 'ajs.php', 'spcjs.php', 'afr.php' ), 'inline' => array(), 'iframes' => array(), 'containers' => array( 'ins[data-revive-zoneid]' ) ) ),
		'meta_pixel' => array( 'cat' => 'marketing', 'label' => 'Meta Pixel', 'names' => array( '_fbp', '_fbc' ), 'provider' => 'Meta', 'policy' => 'meta', 'purpose' => __( 'Measurement of advertising campaigns and ads based on interests', 'juicenet-gdpr' ), 'duration' => __( '90 days', 'juicenet-gdpr' ), 'consent' => true, 'block' => array( 'scripts' => array( 'connect.facebook.net' ), 'inline' => array( 'fbq(', 'connect.facebook.net' ), 'iframes' => array() ) ),
		'youtube'    => array( 'cat' => 'media', 'label' => __( 'YouTube videos', 'juicenet-gdpr' ), 'names' => array( 'YSC', 'VISITOR_INFO1_LIVE' ), 'provider' => 'Google (YouTube)', 'policy' => 'google', 'purpose' => __( 'Embedded videos', 'juicenet-gdpr' ), 'duration' => __( 'Session to 6 months', 'juicenet-gdpr' ), 'consent' => true, 'block' => array( 'scripts' => array( 'youtube.com/iframe_api', 'youtube.com/player_api' ), 'inline' => array(), 'iframes' => array( 'youtube.com/embed', 'youtube-nocookie.com' ) ) ),
		'vimeo'      => array( 'cat' => 'media', 'label' => __( 'Vimeo videos', 'juicenet-gdpr' ), 'names' => array( 'vuid' ), 'provider' => 'Vimeo', 'policy' => 'vimeo', 'purpose' => __( 'Embedded videos', 'juicenet-gdpr' ), 'duration' => __( '2 years', 'juicenet-gdpr' ), 'consent' => true, 'block' => array( 'scripts' => array( 'player.vimeo.com/api' ), 'inline' => array(), 'iframes' => array( 'player.vimeo.com' ) ) ),
		'gmaps'      => array( 'cat' => 'media', 'label' => __( 'Google Maps', 'juicenet-gdpr' ), 'names' => array( 'NID' ), 'provider' => 'Google', 'policy' => 'google', 'purpose' => __( 'Embedded maps', 'juicenet-gdpr' ), 'duration' => __( 'Up to 6 months', 'juicenet-gdpr' ), 'consent' => true, 'block' => array( 'scripts' => array( 'maps.googleapis.com/maps/api/js' ), 'inline' => array(), 'iframes' => array( 'google.com/maps', 'maps.google.com' ), 'after' => array( 'google.maps.' ), 'containers' => array( '.et_pb_map_container', '#map_canvas' ) ) ),
		'recaptcha'  => array( 'cat' => 'technical', 'label' => 'Google reCAPTCHA', 'names' => array( '_GRECAPTCHA' ), 'provider' => 'Google', 'policy' => 'google', 'purpose' => __( 'Protection of forms from spam and abuse', 'juicenet-gdpr' ), 'duration' => __( '6 months', 'juicenet-gdpr' ), 'consent' => false ),
	);
}

/* SANITIZZAZIONE: solo identificativi presenti nel catalogo */
function juicenet_gdpr_sanitize_cookies( $value ) {
	if ( ! is_array( $value ) ) { return array(); }
	return array_values( array_intersect( array_keys( juicenet_gdpr_cookie_catalog() ), array_map( 'strval', $value ) ) );
}

/* GOOGLE ANALYTICS come voce del catalogo, solo se il codice è impostato nell'admin */
function juicenet_gdpr_ga_entry() {
	if ( '' === (string) get_option( 'juicenet_gdpr_google_analytics_code' ) ) { return array(); }
	return array( 'cat' => 'analytics', 'label' => 'Google Analytics', 'names' => array( '_ga', '_ga_*', '_gid', '_gat*' ), 'provider' => 'Google', 'policy' => 'google', 'purpose' => __( 'Statistics on the use of the site', 'juicenet-gdpr' ), 'duration' => __( '1 minute to 2 years', 'juicenet-gdpr' ), 'consent' => true );
}

/* VOCI IN USO SUL SITO: Google Analytics (se configurato) e servizi spuntati nell'admin */
function juicenet_gdpr_cookies_in_use() {
	$out = array();
	$ga  = juicenet_gdpr_ga_entry();
	if ( $ga ) { $out['google_analytics'] = $ga; }
	$selected = get_option( 'juicenet_gdpr_cookies' );
	if ( is_array( $selected ) ) {
		foreach ( juicenet_gdpr_cookie_catalog() as $id => $c ) {
			if ( in_array( $id, $selected, true ) ) { $out[ $id ] = $c; }
		}
	}
	return $out;
}

/* RIGHE <tr> AGGIUNTIVE DELLA TABELLA COOKIE */
function juicenet_gdpr_cookie_rows() {
	$cats = juicenet_gdpr_cookie_categories();
	$rows = '';
	foreach ( juicenet_gdpr_cookies_in_use() as $c ) {
		$names = '<code>' . implode( '</code>, <code>', array_map( 'esc_html', $c['names'] ) ) . '</code>';
		$rows .= '<tr><td>' . $names . '</td><td>' . esc_html( $c['provider'] ) . '</td><td>' . esc_html( $c['purpose'] ) . '</td><td>' . esc_html( $c['duration'] ) . '</td><td>' . esc_html( $cats[ $c['cat'] ] ) . '</td><td>' . esc_html( $c['consent'] ? __( 'Required', 'juicenet-gdpr' ) : __( 'Not required', 'juicenet-gdpr' ) ) . '</td></tr>';
	}
	return $rows;
}

/* ELENCO DEI FORNITORI TERZI con il link alla loro informativa (sezione "Cookie di terze parti" della cookie policy) */
function juicenet_gdpr_cookie_providers() {
	$policies = juicenet_gdpr_provider_policies();
	$items    = array();
	foreach ( juicenet_gdpr_cookies_in_use() as $id => $c ) {
		if ( 'matomo' === $id ) {
			$host = (string) wp_parse_url( (string) get_option( 'juicenet_gdpr_matomo_url' ), PHP_URL_HOST );
			$items['matomo'] = '<li>Matomo' . ( '' !== $host ? ' (' . esc_html( $host ) . ')' : '' ) . ': ' . esc_html__( 'statistics tool managed by the data controller', 'juicenet-gdpr' ) . '</li>';
			continue;
		}
		if ( empty( $c['policy'] ) || ! isset( $policies[ $c['policy'] ] ) || isset( $items[ $c['policy'] ] ) ) { continue; }
		$url = $policies[ $c['policy'] ];
		$items[ $c['policy'] ] = '<li>' . esc_html( preg_replace( '/\s*\(.*\)$/', '', $c['provider'] ) ) . ': <a href="' . esc_url( $url ) . '">' . esc_html( preg_replace( '#^https?://(www\.)?#', '', untrailingslashit( $url ) ) ) . '</a></li>';
	}
	if ( ! $items ) {
		return '<p>' . esc_html__( 'This website does not use third-party services that save cookies.', 'juicenet-gdpr' ) . '</p>';
	}
	return '<ul>' . implode( '', $items ) . '</ul>';
}

/* TESTO LIBERO DELL'AMMINISTRATORE sui cookie non previsti dal catalogo */
function juicenet_gdpr_cookie_custom() {
	$text = trim( (string) get_option( 'juicenet_gdpr_cookies_custom' ) );
	if ( '' === $text ) { return ''; }
	return '<div class="jg-custom-cookies">' . wpautop( wp_kses_post( $text ) ) . '</div>';
}
