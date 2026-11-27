<?php if ( ! defined( 'ABSPATH' ) ) { exit; }

/* REGISTRO DEI CONSENSI (art. 7.1 GDPR: il titolare deve poter dimostrare il consenso)
   Ogni scelta fatta sul banner (accetta, rifiuta, revoca) viene inviata dal browser (js/consent-blocker.js,
   navigator.sendBeacon verso admin-ajax.php: funziona anche con le pagine in cache) e salvata con:
   identificativo casuale del consenso (consentId del cookie del banner), data e ora UTC, scelta, servizi in vigore e servizi accettati,
   versione della policy, IP reso anonimo (wp_privacy_anonymize_ip), browser e pagina.
   Le righe più vecchie del periodo di conservazione vengono cancellate ogni giorno. */

define( 'JUICENET_GDPR_DB_VERSION', '2' ); // 2: colonna accepted (servizi accettati)

function juicenet_gdpr_consent_table() {
	global $wpdb;
	return $wpdb->prefix . 'juicenet_gdpr_consent_log';
}

/* MESI DI CONSERVAZIONE DEL REGISTRO (modificabile con il filtro) */
function juicenet_gdpr_consent_retention_months() {
	return max( 1, (int) apply_filters( 'juicenet_gdpr_consent_log_retention_months', 24 ) );
}

/* SCELTE AMMESSE e relative etichette */
function juicenet_gdpr_consent_choices() {
	return array(
		'allow'  => __( 'Accepted all', 'juicenet-gdpr' ),
		'deny'   => __( 'Declined all', 'juicenet-gdpr' ),
		'custom' => __( 'Custom choice', 'juicenet-gdpr' ),
		'revoke' => __( 'Revoked', 'juicenet-gdpr' ), // solo righe del vecchio banner
	);
}

/* CREAZIONE / AGGIORNAMENTO DELLA TABELLA: all'attivazione e quando cambia la versione (il plugin può essere aggiornato senza riattivarlo) */
function juicenet_gdpr_consent_log_install() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$table   = juicenet_gdpr_consent_table();
	$charset = $wpdb->get_charset_collate();
	dbDelta( "CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  consent_id char(36) NOT NULL,
  created_at datetime NOT NULL,
  choice varchar(10) NOT NULL,
  services text NOT NULL,
  accepted text NOT NULL,
  policy_version varchar(40) NOT NULL,
  ip varchar(45) NOT NULL,
  user_agent varchar(255) NOT NULL,
  page varchar(255) NOT NULL,
  PRIMARY KEY  (id),
  KEY consent_id (consent_id),
  KEY created_at (created_at)
) {$charset};" );
	update_option( 'juicenet_gdpr_db_version', JUICENET_GDPR_DB_VERSION );
}

add_action( 'plugins_loaded', 'juicenet_gdpr_consent_log_maybe_install' );
function juicenet_gdpr_consent_log_maybe_install() {
	if ( JUICENET_GDPR_DB_VERSION !== get_option( 'juicenet_gdpr_db_version' ) ) {
		juicenet_gdpr_consent_log_install();
	}
}

/* PULIZIA GIORNALIERA delle righe oltre il periodo di conservazione */
add_action( 'init', 'juicenet_gdpr_consent_log_schedule' );
function juicenet_gdpr_consent_log_schedule() {
	if ( ! wp_next_scheduled( 'juicenet_gdpr_consent_log_purge' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'juicenet_gdpr_consent_log_purge' );
	}
}
add_action( 'juicenet_gdpr_consent_log_purge', 'juicenet_gdpr_consent_log_purge' );
function juicenet_gdpr_consent_log_purge() {
	global $wpdb;
	$limit = gmdate( 'Y-m-d H:i:s', strtotime( '-' . juicenet_gdpr_consent_retention_months() . ' months' ) );
	// tabella del plugin (nome con il prefisso di WordPress), valori passati con prepare()
	$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . juicenet_gdpr_consent_table() . ' WHERE created_at < %s', $limit ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
}

/* SERVIZI IN VIGORE AL MOMENTO DELLA SCELTA: quelli proposti nel banner (include/banner.php), stessi identificativi */
function juicenet_gdpr_consent_services() {
	return array_keys( juicenet_gdpr_service_categories() );
}

/* VERSIONE DELLA POLICY: ultima modifica della pagina cookie (UTC) + impronta di servizi e testi del banner.
   Cambia quando cambiano la pagina, i servizi spuntati o i testi mostrati al visitatore. */
function juicenet_gdpr_policy_version() {
	$page     = get_post( juicenet_gdpr_page_id( 'cookie_page' ) );
	$modified = $page ? str_replace( ' ', 'T', $page->post_modified_gmt ) . 'Z' : 'none';
	$fingerprint = array(
		juicenet_gdpr_consent_services(),
		juicenet_gdpr_option( 'testo_banner' ),
		juicenet_gdpr_option( 'testo_allow' ),
		juicenet_gdpr_option( 'testo_deny' ),
		get_locale(),
	);
	return $modified . '#' . substr( md5( (string) wp_json_encode( $fingerprint ) ), 0, 8 );
}

/* RICEZIONE DI UNA SCELTA DAL BROWSER (anche visitatori non loggati).
   Nessun nonce: le pagine in cache lo renderebbero scaduto. Difese: valori ammessi rigidi e limite di richieste per IP. */
add_action( 'wp_ajax_juicenet_gdpr_consent', 'juicenet_gdpr_consent_receive' );
add_action( 'wp_ajax_nopriv_juicenet_gdpr_consent', 'juicenet_gdpr_consent_receive' );
function juicenet_gdpr_consent_receive() {
	if ( 'on' !== get_option( 'juicenet_gdpr_show_banner' ) ) { wp_send_json_error( null, 403 ); }
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- endpoint pubblico senza nonce (vedi sopra)
	$consent_id = isset( $_POST['consent_id'] ) ? strtolower( sanitize_text_field( wp_unslash( $_POST['consent_id'] ) ) ) : '';
	$choice     = isset( $_POST['choice'] ) ? sanitize_key( wp_unslash( $_POST['choice'] ) ) : '';
	$page       = isset( $_POST['page'] ) ? sanitize_text_field( wp_unslash( $_POST['page'] ) ) : '';
	$page       = (string) wp_parse_url( $page, PHP_URL_PATH ); // solo il percorso: la query string potrebbe contenere dati personali
	if ( ! preg_match( '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/', $consent_id ) || ! in_array( $choice, array( 'allow', 'deny', 'custom' ), true ) ) {
		wp_send_json_error( null, 400 );
	}
	// servizi accettati: solo quelli in vigore sul sito
	$accepted = isset( $_POST['accepted'] ) ? array_map( 'sanitize_key', explode( ',', sanitize_text_field( wp_unslash( $_POST['accepted'] ) ) ) ) : array();
	// phpcs:enable WordPress.Security.NonceVerification.Missing
	$accepted = array_values( array_intersect( juicenet_gdpr_consent_services(), $accepted ) );
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? wp_privacy_anonymize_ip( sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) ) : '';
	// Limiti ogni 10 minuti: per identificativo (uso normale) e, più alto, per IP anonimo (contro chi inventa identificativi).
	// Quello per IP è alto perché dietro proxy o reti aziendali molti visitatori hanno lo stesso indirizzo.
	$limits = apply_filters( 'juicenet_gdpr_consent_log_limits', array( 'id' => 10, 'ip' => 300 ) );
	foreach ( array( 'id' => $consent_id, 'ip' => $ip ) as $type => $value ) {
		$key   = 'jg_cl_' . $type . '_' . md5( $value . wp_salt( 'nonce' ) );
		$count = (int) get_transient( $key );
		if ( $count >= (int) $limits[ $type ] ) { wp_send_json_error( null, 429 ); }
		set_transient( $key, $count + 1, 10 * MINUTE_IN_SECONDS );
	}
	global $wpdb;
	$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
	$ok = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- tabella del plugin
		juicenet_gdpr_consent_table(),
		array(
			'consent_id'     => $consent_id,
			'created_at'     => gmdate( 'Y-m-d H:i:s' ),
			'choice'         => $choice,
			'services'       => implode( ',', juicenet_gdpr_consent_services() ),
			'accepted'       => implode( ',', $accepted ),
			'policy_version' => juicenet_gdpr_policy_version(),
			'ip'             => substr( $ip, 0, 45 ),
			'user_agent'     => substr( $ua, 0, 255 ),
			'page'           => substr( $page, 0, 255 ),
		),
		array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
	);
	if ( ! $ok ) { wp_send_json_error( null, 500 ); }
	wp_send_json_success( null, 201 );
}

/* ---------- AMMINISTRAZIONE: consultazione ed export ---------- */

add_action( 'admin_menu', 'juicenet_gdpr_consent_log_menu', 20 );
function juicenet_gdpr_consent_log_menu() {
	add_submenu_page( 'juicenet_gdpr-options-page', __( 'Consent log', 'juicenet-gdpr' ), __( 'Consent log', 'juicenet-gdpr' ), 'manage_options', 'juicenet_gdpr-consent-log', 'juicenet_gdpr_consent_log_page' );
}

/* Filtro di ricerca: identificativo del consenso (anche parziale) */
function juicenet_gdpr_consent_log_search() {
	$search = isset( $_GET['jg_id'] ) ? strtolower( sanitize_text_field( wp_unslash( $_GET['jg_id'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- filtro di sola lettura
	return preg_replace( '/[^0-9a-f-]/', '', $search );
}
/* Condizioni SQL con segnaposto e relativi valori, da passare a un solo $wpdb->prepare() */
function juicenet_gdpr_consent_log_where( $search ) {
	global $wpdb;
	if ( '' === $search ) { return array( array( '1=1' ), array() ); }
	return array( array( 'consent_id LIKE %s' ), array( '%' . $wpdb->esc_like( $search ) . '%' ) );
}

function juicenet_gdpr_consent_log_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	global $wpdb;
	$table   = juicenet_gdpr_consent_table();
	$search  = juicenet_gdpr_consent_log_search();
	list( $conds, $args ) = juicenet_gdpr_consent_log_where( $search );
	$where   = ' WHERE ' . implode( ' AND ', $conds );
	$per     = 50;
	$paged   = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- paginazione di sola lettura
	$total   = (int) ( $args ? $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table}{$where}", $args ) ) : $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- tabella del plugin; segnaposto in $where, valori in $args
	$rows    = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table}{$where} ORDER BY id DESC LIMIT %d OFFSET %d", array_merge( $args, array( $per, ( $paged - 1 ) * $per ) ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- tabella del plugin; segnaposto in $where, valori in $args
	$choices = juicenet_gdpr_consent_choices();
	$export  = wp_nonce_url( add_query_arg( array( 'action' => 'juicenet_gdpr_export_consents', 'jg_id' => $search ), admin_url( 'admin-post.php' ) ), 'juicenet_gdpr_export_consents' );
	$pages   = (int) ceil( $total / $per );
	?>
<div class="wrap">
	<h1><?php esc_html_e( 'Consent log', 'juicenet-gdpr' ); ?></h1>
	<p class="description"><?php echo esc_html( sprintf( /* translators: %d: number of months */ __( 'Every choice made on the cookie banner is recorded to prove consent. The IP address is anonymised. Entries older than %d months are deleted automatically.', 'juicenet-gdpr' ), juicenet_gdpr_consent_retention_months() ) ); ?></p>
	<form method="get">
		<input type="hidden" name="page" value="juicenet_gdpr-consent-log" />
		<p class="search-box">
			<label class="screen-reader-text" for="jg_id"><?php esc_html_e( 'Search by consent ID', 'juicenet-gdpr' ); ?></label>
			<input type="search" id="jg_id" name="jg_id" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Consent ID', 'juicenet-gdpr' ); ?>" />
			<?php submit_button( __( 'Search', 'juicenet-gdpr' ), '', '', false ); ?>
		</p>
	</form>
	<p><a class="button" href="<?php echo esc_url( $export ); ?>"><?php esc_html_e( 'Export CSV', 'juicenet-gdpr' ); ?></a>
	<?php echo esc_html( sprintf( /* translators: %d: number of entries */ _n( '%d entry', '%d entries', $total, 'juicenet-gdpr' ), $total ) ); ?></p>
	<table class="widefat striped">
		<thead><tr>
			<th><?php esc_html_e( 'Date', 'juicenet-gdpr' ); ?></th>
			<th><?php esc_html_e( 'Consent ID', 'juicenet-gdpr' ); ?></th>
			<th><?php esc_html_e( 'Choice', 'juicenet-gdpr' ); ?></th>
			<th><?php esc_html_e( 'Accepted services', 'juicenet-gdpr' ); ?></th>
			<th><?php esc_html_e( 'Services', 'juicenet-gdpr' ); ?></th>
			<th><?php esc_html_e( 'Policy version', 'juicenet-gdpr' ); ?></th>
			<th><?php esc_html_e( 'IP (anonymised)', 'juicenet-gdpr' ); ?></th>
			<th><?php esc_html_e( 'Page', 'juicenet-gdpr' ); ?></th>
			<th><?php esc_html_e( 'Browser', 'juicenet-gdpr' ); ?></th>
		</tr></thead>
		<tbody>
		<?php if ( ! $rows ) : ?>
			<tr><td colspan="9"><?php esc_html_e( 'No entries.', 'juicenet-gdpr' ); ?></td></tr>
		<?php endif; ?>
		<?php foreach ( (array) $rows as $r ) : ?>
			<tr>
				<td><?php echo esc_html( get_date_from_gmt( $r->created_at, 'Y-m-d H:i:s' ) ); ?></td>
				<td><code><?php echo esc_html( $r->consent_id ); ?></code></td>
				<td><?php echo esc_html( isset( $choices[ $r->choice ] ) ? $choices[ $r->choice ] : $r->choice ); ?></td>
				<td><?php echo esc_html( str_replace( ',', ', ', $r->accepted ) ); ?></td>
				<td><?php echo esc_html( str_replace( ',', ', ', $r->services ) ); ?></td>
				<td><code><?php echo esc_html( $r->policy_version ); ?></code></td>
				<td><?php echo esc_html( $r->ip ); ?></td>
				<td><?php echo esc_html( $r->page ); ?></td>
				<td><?php echo esc_html( $r->user_agent ); ?></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php if ( $pages > 1 ) : ?>
		<div class="tablenav"><div class="tablenav-pages"><?php
			echo wp_kses_post( paginate_links( array(
				'base'    => add_query_arg( 'paged', '%#%' ),
				'format'  => '',
				'current' => $paged,
				'total'   => $pages,
			) ) );
		?></div></div>
	<?php endif; ?>
</div>
	<?php
}

/* RIGA CSV: valori tra virgolette (raddoppiate all'interno); quelli che iniziano con = + - @ tab o a capo
   vengono preceduti da un apostrofo, così Excel non li esegue come formule (CSV injection) */
function juicenet_gdpr_csv_line( $values ) {
	$out = array();
	foreach ( $values as $v ) {
		$v = (string) $v;
		if ( preg_match( '/^[=+\-@\t\r]/', $v ) ) { $v = "'" . $v; }
		$out[] = '"' . str_replace( '"', '""', $v ) . '"';
	}
	return implode( ',', $out ) . "\r\n";
}

/* EXPORT CSV (stesso filtro della pagina). I valori che iniziano con = + - @ vengono neutralizzati (CSV injection) */
add_action( 'admin_post_juicenet_gdpr_export_consents', 'juicenet_gdpr_consent_log_export' );
function juicenet_gdpr_consent_log_export() {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'You are not allowed to do this.', 'juicenet-gdpr' ), 403 ); }
	check_admin_referer( 'juicenet_gdpr_export_consents' );
	global $wpdb;
	$table = juicenet_gdpr_consent_table();
	list( $conds, $args ) = juicenet_gdpr_consent_log_where( juicenet_gdpr_consent_log_search() );
	$conds[] = 'id < %d';
	$sql     = "SELECT * FROM {$table} WHERE " . implode( ' AND ', $conds ) . ' ORDER BY id DESC LIMIT 1000';
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="consent-log-' . gmdate( 'Ymd-His' ) . '.csv"' );
	echo juicenet_gdpr_csv_line( array( 'id', 'created_at_utc', 'consent_id', 'choice', 'accepted', 'services', 'policy_version', 'ip_anonymised', 'page', 'user_agent' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- file CSV, non HTML
	$last = PHP_INT_MAX;
	do {
		$rows = $wpdb->get_results( $wpdb->prepare( $sql, array_merge( $args, array( $last ) ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- tabella del plugin; segnaposto in $sql
		foreach ( (array) $rows as $r ) {
			$last = (int) $r['id'];
			echo juicenet_gdpr_csv_line( array( $r['id'], $r['created_at'], $r['consent_id'], $r['choice'], $r['accepted'], $r['services'], $r['policy_version'], $r['ip'], $r['page'], $r['user_agent'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- file CSV, non HTML
		}
	} while ( $rows && count( $rows ) === 1000 );
	exit;
}
