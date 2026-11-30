<?php if ( ! defined( 'ABSPATH' ) ) { exit; }

/* LINGUA DEI TESTI DELLE POLICY: italiano per le varianti it_*, inglese per tutte le altre.
   I testi sono i file in /texts (privacy-policy-it.html, privacy-policy-en.html, cookie-policy-it.html, cookie-policy-en.html). */
function juicenet_gdpr_text_lang() {
	return juicenet_gdpr_is_italian() ? 'it' : 'en';
}

/* RENDE UN MODELLO DI TESTO (cartella /texts): sostituisce i segnaposto {{...}} con i dati del sito.
   I testi non hanno più segnaposto da completare: tutti i valori arrivano dalle impostazioni del plugin. */
function juicenet_gdpr_render_text( $file, $type ) {
	$path = JUICENET_GDPR_PLUGIN_DIR . 'texts/' . basename( $file );
	if ( ! is_readable( $path ) ) { return ''; }
	$html = file_get_contents( $path );
	$map = array(
		'{{NOME_SITO}}'          => esc_html( get_option( 'juicenet_gdpr_nome_sito' ) ),
		'{{TITOLARE_SITO}}'      => esc_html( get_option( 'juicenet_gdpr_titolare_sito' ) ),
		'{{EMAIL_SITO}}'         => esc_html( get_option( 'juicenet_gdpr_email_sito' ) ),
		'{{URL_PRIVACY_POLICY}}' => esc_url( juicenet_gdpr_page_url( 'privacy_page' ) ),
		'{{URL_COOKIE_POLICY}}'  => esc_url( juicenet_gdpr_page_url( 'cookie_page' ) ),
	);
	$map['{{COOKIE_EXTRA_ROWS}}'] = juicenet_gdpr_cookie_rows();
	$map['{{COOKIE_CUSTOM}}']     = juicenet_gdpr_cookie_custom();
	$map['{{COOKIE_PROVIDERS}}']  = juicenet_gdpr_cookie_providers();
	$map['{{MESI_REGISTRO}}']     = (string) juicenet_gdpr_consent_retention_months();
	$map['{{DATA_AGGIORNAMENTO}}'] = esc_html( juicenet_gdpr_policy_date() );
	$html = strtr( $html, $map );
	return '<div id="juice_policy" class="jg-policy alignwide jg-' . esc_attr( $type ) . '">' . $html . '</div>';
}

/* DATA DI ULTIMO AGGIORNAMENTO DELLE POLICY: la più recente fra la data dei testi del plugin (JUICENET_GDPR_TEXTS_DATE)
   e l'ultima modifica delle impostazioni del sito che finiscono nel testo delle policy. */
function juicenet_gdpr_policy_options() {
	return array( 'nome_sito', 'titolare_sito', 'email_sito', 'google_analytics_code', 'cookies', 'cookies_custom', 'matomo_url', 'block_iframes' );
}

/* Salva la data (fuso orario del sito) quando una di queste impostazioni viene creata o cambia davvero:
   WordPress non chiama update_option_* se il valore salvato è uguale a quello precedente. */
foreach ( juicenet_gdpr_policy_options() as $juicenet_gdpr_key ) {
	add_action( 'add_option_juicenet_gdpr_' . $juicenet_gdpr_key, 'juicenet_gdpr_touch_policy_date' );
	add_action( 'update_option_juicenet_gdpr_' . $juicenet_gdpr_key, 'juicenet_gdpr_touch_policy_date' );
}
unset( $juicenet_gdpr_key );
function juicenet_gdpr_touch_policy_date() {
	update_option( 'juicenet_gdpr_policy_updated', current_time( 'Y-m-d' ), false );
}

/* Data da mostrare, nella lingua dei testi: "30 novembre 2026" o "30 November 2026" */
function juicenet_gdpr_policy_date() {
	$date  = JUICENET_GDPR_TEXTS_DATE;
	$saved = (string) get_option( 'juicenet_gdpr_policy_updated' );
	if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $saved ) && $saved > $date ) {
		$date = $saved;
	}
	list( $y, $m, $d ) = array_map( 'intval', explode( '-', $date ) );
	$months = 'it' === juicenet_gdpr_text_lang()
		? array( 'gennaio', 'febbraio', 'marzo', 'aprile', 'maggio', 'giugno', 'luglio', 'agosto', 'settembre', 'ottobre', 'novembre', 'dicembre' )
		: array( 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December' );
	return $d . ' ' . $months[ $m - 1 ] . ' ' . $y;
}

/* RESTITUISCE TRAMITE SHORTCODE I CONTENUTI DELLA PAGINA PRIVACY POLICY */
add_shortcode('JGDPR_PRIVACY_POLICY', 'juicenet_gdpr_privacy_policy');
function juicenet_gdpr_privacy_policy($atts){
	return juicenet_gdpr_render_text( 'privacy-policy-' . juicenet_gdpr_text_lang() . '.html', 'privacy-policy' );
}


/* RESTITUISCE TRAMITE SHORTCODE I CONTENUTI DELLA PAGINA COOKIE POLICY */
add_shortcode('JGDPR_COOKIE_POLICY', 'juicenet_gdpr_cookie_policy');
function juicenet_gdpr_cookie_policy($atts){
	return juicenet_gdpr_render_text( 'cookie-policy-' . juicenet_gdpr_text_lang() . '.html', 'cookie-policy' );
}


/* TESTO DEL PLUGIN NELLA PAGINA SCELTA: sì, salvo che nelle impostazioni sia stata tolta la casella
   (opzione 'off'; senza opzione salvata vale sì, come nelle versioni precedenti) */
function juicenet_gdpr_page_auto( $key ) {
	return 'off' !== get_option( 'juicenet_gdpr_' . $key . '_auto' );
}

/* MOSTRA IN AUTOMATICO IL TESTO DELLA POLICY NELLE PAGINE SCELTE NELLE IMPOSTAZIONI.
   Il testo viene aggiunto dopo il contenuto della pagina, a meno che questa non contenga già lo shortcode. */
add_filter( 'the_content', 'juicenet_gdpr_auto_policy_content', 20 );
function juicenet_gdpr_auto_policy_content( $content ) {
	if ( is_admin() || ! is_singular( 'page' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	// Senza i dati del titolare le policy non avrebbero senso: non mostrare nulla
	foreach ( array( 'nome_sito', 'titolare_sito', 'email_sito' ) as $key ) {
		if ( '' === (string) get_option( 'juicenet_gdpr_' . $key ) ) {
			return $content;
		}
	}
	$post_id = get_the_ID();
	$map = array(
		'privacy_page' => array( 'JGDPR_PRIVACY_POLICY', 'juicenet_gdpr_privacy_policy' ),
		'cookie_page'  => array( 'JGDPR_COOKIE_POLICY', 'juicenet_gdpr_cookie_policy' ),
	);
	foreach ( $map as $key => $info ) {
		if ( $post_id && juicenet_gdpr_page_id( $key ) === (int) $post_id ) {
			// Pagina con un testo proprio (casella tolta nelle impostazioni): solo destinazione dei link
			if ( ! juicenet_gdpr_page_auto( $key ) ) { break; }
			if ( ! has_shortcode( get_post_field( 'post_content', $post_id ), $info[0] ) ) {
				$content .= call_user_func( $info[1], array() );
			}
			break;
		}
	}
	return $content;
}
