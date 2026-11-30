<?php if ( ! defined( 'ABSPATH' ) ) { exit; }

/* BLOCCO PRIMA DEL CONSENSO DEI SERVIZI SPUNTATI NELL'ADMIN (catalogo in cookie-catalog.php)
   L'HTML della pagina viene riscritto con l'output buffering, per tutti i visitatori (anche per chi ha già accettato:
   così le pagine salvate dai plugin di cache sono sempre bloccate e js/consent-blocker.js le riattiva):
   - script: nel formato della libreria del banner (type="text/plain" data-category data-service data-src), che li riattiva
   - iframe: src (e data-src / data-lazy-src dei plugin di lazy-load) spostati in data-jg-*, data-jg-blocked="<servizio>"
     e riquadro segnaposto prima dell'iframe
   Gli script e gli iframe aggiunti dopo da altri script (es. Google Tag Manager) sono fermati da js/consent-blocker.js. */

/* ATTRIBUTI DEGLI IFRAME CHE POSSONO CONTENERE L'INDIRIZZO (src e quelli dei plugin di lazy-load) */
function juicenet_gdpr_iframe_url_attrs() {
	return array( 'src', 'data-src', 'data-lazy-src' );
}

/* INDIRIZZO MATOMO come regola host[/percorso], vuoto se non impostato o se coincide con la home del sito
   (in quel caso bloccherebbe tutti gli script del sito: restano attivi i nomi di file matomo.js/piwik.js) */
function juicenet_gdpr_matomo_rule() {
	$url = (string) get_option( 'juicenet_gdpr_matomo_url' );
	if ( '' === $url ) { return ''; }
	$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
	if ( '' === $host ) { return ''; }
	$path = (string) wp_parse_url( $url, PHP_URL_PATH );
	$path = '/' === $path ? '' : rtrim( $path, '/' ) . '/';
	if ( '' === $path && $host === juicenet_gdpr_site_host() ) { return ''; }
	return $host . $path;
}

function juicenet_gdpr_site_host() {
	return strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
}

/* VERO SE VA BLOCCATO OGNI IFRAME DI UN ALTRO SITO (opzione dell'admin) */
function juicenet_gdpr_block_all_iframes() {
	return 'on' === get_option( 'juicenet_gdpr_block_iframes' );
}

/* IFRAME MAI BLOCCATI DALL'OPZIONE "tutti gli iframe esterni": reCAPTCHA serve ai moduli */
function juicenet_gdpr_iframe_exceptions() {
	// Domini da riconoscere per NON bloccarli: il plugin non carica nulla da qui.
	return array( 'google.com/recaptcha', 'recaptcha.net', 'gstatic.com/recaptcha' ); // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent
}

/* SERVIZI DA BLOCCARE: id => regole, solo quelli spuntati, con consenso richiesto e con regole di blocco */
function juicenet_gdpr_blocked_services() {
	$selected = get_option( 'juicenet_gdpr_cookies' );
	if ( ! is_array( $selected ) || ! $selected ) { return array(); }
	$services = array();
	foreach ( juicenet_gdpr_cookie_catalog() as $id => $c ) {
		if ( empty( $c['consent'] ) || empty( $c['block'] ) || ! in_array( $id, $selected, true ) ) { continue; }
		$rules = wp_parse_args( $c['block'], array( 'scripts' => array(), 'files' => array(), 'inline' => array(), 'iframes' => array(), 'after' => array(), 'containers' => array() ) );
		if ( 'matomo' === $id ) {
			$matomo = juicenet_gdpr_matomo_rule();
			if ( '' !== $matomo ) { $rules['scripts'][] = $matomo; }
		}
		$services[ $id ] = $rules;
	}
	return $services;
}

/* COOKIE DEL SITO DA CANCELLARE QUANDO UN SERVIZIO VIENE RIFIUTATO O REVOCATO: id servizio => nomi (con * come jolly).
   La cancellazione la fa la libreria del banner (autoClear, include/banner.php). */
function juicenet_gdpr_service_cookie_names() {
	$map      = array();
	$selected = get_option( 'juicenet_gdpr_cookies' );
	if ( ! is_array( $selected ) ) { $selected = array(); }
	foreach ( juicenet_gdpr_cookie_catalog() as $id => $c ) {
		if ( empty( $c['consent'] ) || 'recaptcha' === $id || ! in_array( $id, $selected, true ) ) { continue; }
		$map[ $id ] = array_values( $c['names'] );
	}
	if ( '' !== (string) get_option( 'juicenet_gdpr_google_analytics_code' ) ) {
		$map['google_analytics'] = array( '_ga', '_ga_*', '_gid', '_gat*' );
	}
	return $map;
}

/* CONFIGURAZIONE PER js/consent-blocker.js */
function juicenet_gdpr_blocker_config() {
	return array(
		'cookieName'     => JUICENET_GDPR_CONSENT_COOKIE,
		'revision'       => juicenet_gdpr_consent_revision(),
		'serviceCat'     => (object) juicenet_gdpr_service_categories(),
		'services'       => (object) juicenet_gdpr_blocked_services(),
		'allIframes'     => juicenet_gdpr_block_all_iframes(),
		'exceptions'     => juicenet_gdpr_iframe_exceptions(),
		'siteHost'       => juicenet_gdpr_site_host(),
		'gaId'           => (string) get_option( 'juicenet_gdpr_google_analytics_code' ),
		'placeholder'    => __( 'Blocked content: accept cookies to see it.', 'juicenet-gdpr' ),
		'logUrl'         => admin_url( 'admin-ajax.php' ),
	);
}

/* AVVIA IL BUFFER: solo front-end, banner attivo e almeno un servizio (o tutti gli iframe esterni) da bloccare */
add_action( 'template_redirect', 'juicenet_gdpr_blocker_start', 0 );
function juicenet_gdpr_blocker_start() {
	if ( 'on' !== get_option( 'juicenet_gdpr_show_banner' ) ) { return; }
	if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || is_feed() || is_robots() || is_customize_preview() ) { return; }
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) { return; }
	if ( ! juicenet_gdpr_blocked_services() && ! juicenet_gdpr_block_all_iframes() ) { return; }
	ob_start( 'juicenet_gdpr_blocker_buffer' );
}

/* RISCRIVE L'HTML DELLA PAGINA */
function juicenet_gdpr_blocker_buffer( $html ) {
	if ( ! is_string( $html ) || '' === $html ) { return $html; }
	foreach ( headers_list() as $header ) {
		if ( 0 === stripos( $header, 'content-type:' ) && false === stripos( $header, 'text/html' ) ) { return $html; }
	}
	if ( false === stripos( $html, '<html' ) && false === stripos( $html, '<!doctype' ) ) { return $html; }
	$services  = juicenet_gdpr_blocked_services();
	$all_frame = juicenet_gdpr_block_all_iframes();
	if ( ! $services && ! $all_frame ) { return $html; }
	// Un'unica espressione: il corpo degli script viene consumato intero, così un "<iframe" scritto dentro uno script non viene toccato
	$out = preg_replace_callback(
		'#<script\b([^>]*)>(.*?)</script\s*>|<iframe\b([^>]*)>#is',
		function ( $m ) use ( $services, $all_frame ) {
			if ( 0 === stripos( $m[0], '<iframe' ) ) {
				return juicenet_gdpr_block_iframe( $m[0], isset( $m[3] ) ? $m[3] : '', $services, $all_frame );
			}
			return juicenet_gdpr_block_script( $m[0], $m[1], $m[2], $services );
		},
		$html
	);
	return null === $out ? $html : $out;
}

/* VALORE DI UN ATTRIBUTO (null se assente); il nome deve essere preceduto da uno spazio (src ≠ data-src) */
function juicenet_gdpr_attr( $attrs, $name ) {
	if ( ! preg_match( '#(?<=\s)' . preg_quote( $name, '#' ) . '(?![\w-])(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'>]+)))?#i', $attrs, $m ) ) { return null; }
	$value = '';
	for ( $i = 1; $i <= 3; $i++ ) {
		if ( isset( $m[ $i ] ) && '' !== $m[ $i ] ) { $value = $m[ $i ]; break; }
	}
	return html_entity_decode( $value, ENT_QUOTES, 'UTF-8' );
}

/* RINOMINA O RIMUOVE UN ATTRIBUTO */
function juicenet_gdpr_attr_rename( $attrs, $name, $new_name ) {
	$re = '#(?<=\s)' . preg_quote( $name, '#' ) . '(?![\w-])(\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s"\'>]+))?#i';
	if ( '' === $new_name ) {
		return (string) preg_replace( '#\s*' . substr( $re, 1 ), '', $attrs, 1 );
	}
	return (string) preg_replace( $re, $new_name . '$1', $attrs, 1 );
}

/* PARTI DI UN URL: host (quello del sito se relativo) e percorso con query, in minuscolo */
function juicenet_gdpr_url_parts( $url ) {
	$url = trim( str_replace( '\\/', '/', $url ) );
	if ( 0 === strpos( $url, '//' ) ) { $url = 'https:' . $url; }
	$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
	if ( '' === $host ) { $host = juicenet_gdpr_site_host(); }
	$path  = (string) wp_parse_url( $url, PHP_URL_PATH );
	$query = (string) wp_parse_url( $url, PHP_URL_QUERY );
	return array( $host, strtolower( $path . ( '' !== $query ? '?' . $query : '' ) ) );
}

/* VERO SE L'URL CORRISPONDE A UNA DELLE REGOLE host[/percorso] (l'host vale anche per i suoi sottodomini) */
function juicenet_gdpr_url_matches( $url, $rules ) {
	if ( ! $rules ) { return false; }
	list( $host, $rest ) = juicenet_gdpr_url_parts( $url );
	foreach ( $rules as $rule ) {
		$rule  = strtolower( $rule );
		$slash = strpos( $rule, '/' );
		$rhost = false === $slash ? $rule : substr( $rule, 0, $slash );
		$rpath = false === $slash ? '' : substr( $rule, $slash );
		if ( $host !== $rhost && substr( $host, -strlen( '.' . $rhost ) ) !== '.' . $rhost ) { continue; }
		if ( '' === $rpath || 0 === strpos( $rest, $rpath ) ) { return true; }
	}
	return false;
}

/* VERO SE L'URL È DI UN ALTRO SITO (http/https o //), escluse le eccezioni */
function juicenet_gdpr_is_external_url( $url ) {
	$url = trim( $url );
	if ( ! preg_match( '#^(https?:)?//#i', $url ) ) { return false; }
	list( $host ) = juicenet_gdpr_url_parts( $url );
	if ( '' === $host || $host === juicenet_gdpr_site_host() ) { return false; }
	return ! juicenet_gdpr_url_matches( $url, juicenet_gdpr_iframe_exceptions() );
}

/* SCRIPT: id del servizio a cui appartiene, oppure '' */
function juicenet_gdpr_script_service( $attrs, $body, $services ) {
	$src = juicenet_gdpr_attr( $attrs, 'src' );
	foreach ( $services as $id => $rules ) {
		if ( null !== $src && '' !== $src ) {
			if ( juicenet_gdpr_url_matches( $src, $rules['scripts'] ) ) { return $id; }
			$file = strtolower( basename( (string) wp_parse_url( $src, PHP_URL_PATH ) ) );
			if ( '' !== $file && in_array( $file, $rules['files'], true ) ) { return $id; }
		} elseif ( '' !== trim( $body ) ) {
			$text = str_replace( '\\/', '/', $body );
			foreach ( $rules['inline'] as $needle ) {
				if ( false !== stripos( $text, $needle ) ) { return $id; }
			}
		}
	}
	return '';
}

/* SCRIPT INLINE CHE USA LO SCRIPT DI UN SERVIZIO APPENA LO TROVA (regola 'after'): id del servizio, oppure '' */
function juicenet_gdpr_script_after_service( $attrs, $body, $services ) {
	if ( null !== juicenet_gdpr_attr( $attrs, 'src' ) || '' === trim( $body ) ) { return ''; }
	$text = str_replace( '\\/', '/', $body );
	foreach ( $services as $id => $rules ) {
		foreach ( $rules['after'] as $needle ) {
			if ( false !== stripos( $text, $needle ) ) { return $id; }
		}
	}
	return '';
}

/* SCRIPT BLOCCATO NEL FORMATO DELLA LIBRERIA DEL BANNER (vanilla-cookieconsent, manageScriptTags):
   type="text/plain" data-category="<categoria>" data-service="<servizio>", src in data-src, tipo originale in data-type.
   La libreria li riattiva al consenso, in ordine e solo per i servizi accettati. */
function juicenet_gdpr_block_script( $tag, $attrs, $body, $services ) {
	if ( ! $services ) { return $tag; }
	if ( null !== juicenet_gdpr_attr( $attrs, 'data-category' ) || null !== juicenet_gdpr_attr( $attrs, 'data-jg-keep' ) ) { return $tag; }
	// script del plugin: id assegnato da WordPress (juicenet-gdpr-…) o marcatore iniziale degli script inline
	if ( 0 === strpos( (string) juicenet_gdpr_attr( $attrs, 'id' ), 'juicenet-gdpr-' ) || 0 === strpos( ltrim( $body ), JUICENET_GDPR_KEEP ) ) { return $tag; }
	$type = juicenet_gdpr_attr( $attrs, 'type' );
	$type = null === $type ? '' : strtolower( trim( $type ) );
	if ( ! in_array( $type, array( '', 'text/javascript', 'application/javascript', 'text/ecmascript', 'application/ecmascript', 'module' ), true ) ) { return $tag; }
	$after = juicenet_gdpr_script_after_service( $attrs, $body, $services );
	if ( '' !== $after ) {
		// Fuori dal formato della libreria del banner (niente data-category): lo riattiva js/consent-blocker.js,
		// solo quando lo script del servizio è pronto
		$attrs = juicenet_gdpr_attr_rename( $attrs, 'type', '' );
		return '<script type="text/plain" data-jg-blocked="' . esc_attr( $after ) . '" data-jg-after=""' . ( '' !== $type ? ' data-jg-type="' . esc_attr( $type ) . '"' : '' ) . $attrs . '>' . $body . '</script>';
	}
	$id = juicenet_gdpr_script_service( $attrs, $body, $services );
	if ( '' === $id ) { return $tag; }
	$cats = juicenet_gdpr_service_categories();
	if ( ! isset( $cats[ $id ] ) ) { return $tag; }
	$attrs = juicenet_gdpr_attr_rename( $attrs, 'type', '' );
	if ( null !== juicenet_gdpr_attr( $attrs, 'src' ) ) {
		$attrs = juicenet_gdpr_attr_rename( $attrs, 'src', 'data-src' );
	}
	$extra = ' type="text/plain" data-category="' . esc_attr( $cats[ $id ] ) . '" data-service="' . esc_attr( $id ) . '"';
	if ( 'module' === $type ) { $extra .= ' data-type="module"'; }
	return '<script' . $extra . $attrs . '>' . $body . '</script>';
}

/* IFRAME: id del servizio ('external' per l'opzione "tutti gli iframe esterni"), oppure '' */
function juicenet_gdpr_iframe_service( $urls, $services, $all_frame ) {
	foreach ( $urls as $url ) {
		$file = strtolower( basename( (string) wp_parse_url( trim( $url ), PHP_URL_PATH ) ) );
		foreach ( $services as $sid => $rules ) {
			if ( juicenet_gdpr_url_matches( $url, $rules['iframes'] ) ) { return $sid; }
			if ( '' !== $file && in_array( $file, $rules['files'], true ) ) { return $sid; }
		}
	}
	if ( $all_frame ) {
		foreach ( $urls as $url ) {
			if ( juicenet_gdpr_is_external_url( $url ) ) { return 'external'; }
		}
	}
	return '';
}

function juicenet_gdpr_block_iframe( $tag, $attrs, $services, $all_frame ) {
	if ( '' === trim( $attrs ) || null !== juicenet_gdpr_attr( $attrs, 'data-jg-blocked' ) ) { return $tag; }
	$urls = array();
	foreach ( juicenet_gdpr_iframe_url_attrs() as $name ) {
		$v = juicenet_gdpr_attr( $attrs, $name );
		if ( null !== $v && '' !== trim( $v ) ) { $urls[ $name ] = $v; }
	}
	if ( ! $urls ) { return $tag; }
	$id = juicenet_gdpr_iframe_service( $urls, $services, $all_frame );
	if ( '' === $id ) { return $tag; }
	// Tutti gli attributi con l'indirizzo vengono spostati (src → data-jg-src, data-src → data-jg-data-src, ...):
	// così né il browser né un plugin di lazy-load possono caricarlo prima del consenso
	foreach ( array_keys( $urls ) as $name ) {
		$attrs = juicenet_gdpr_attr_rename( $attrs, $name, 'data-jg-' . $name );
	}
	// Il riquadro prende le dimensioni dell'iframe, se indicate in pixel o percentuale
	$style = '';
	foreach ( array( 'width', 'height' ) as $dim ) {
		$v = trim( (string) juicenet_gdpr_attr( $attrs, $dim ) );
		if ( preg_match( '/^\d{1,4}(%|px)?$/', $v, $mm ) ) {
			$style .= $dim . ':' . ( isset( $mm[1] ) ? $v : $v . 'px' ) . ';';
		}
	}
	$placeholder = '<div class="jg-blocked" data-jg-placeholder="' . esc_attr( $id ) . '"' . ( '' !== $style ? ' style="' . esc_attr( $style ) . '"' : '' ) . '><p>' . esc_html__( 'Blocked content: accept cookies to see it.', 'juicenet-gdpr' ) . '</p></div>';
	return $placeholder . '<iframe data-jg-blocked="' . esc_attr( $id ) . '"' . $attrs . '>';
}
