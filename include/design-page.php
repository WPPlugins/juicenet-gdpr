<?php if ( ! defined( 'ABSPATH' ) ) { exit; }

/* PAGINA "STILE PER I GRAFICI": elenco delle variabili CSS --jg-* con i valori in uso e CSS di partenza da
   copiare o scaricare e incollare nel tema. Le variabili sono lette dai file CSS del plugin (unica fonte):
   blocchi :where(:root) di css/juicenet-gdpr.css e css/policy-theme.css, una variabile per riga con il commento. */

/* FILE CSS DA CUI LEGGERE LE VARIABILI */
function juicenet_gdpr_design_css_files() {
	return array( 'css/juicenet-gdpr.css', 'css/policy-theme.css' );
}

/* VARIABILI: array di gruppi, ognuno array( 'title' => ..., 'vars' => array( nome => array( valore, descrizione ) ) ).
   Il titolo del gruppo è il commento su una riga da solo; la descrizione è il commento a fine riga. */
function juicenet_gdpr_css_variables() {
	$groups = array();
	foreach ( juicenet_gdpr_design_css_files() as $file ) {
		$css = (string) @file_get_contents( JUICENET_GDPR_PLUGIN_DIR . $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( ! preg_match( '/:where\(:root\)\s*\{(.*?)\n\}/s', $css, $block ) ) { continue; }
		$current = null;
		foreach ( preg_split( '/\R/', $block[1] ) as $line ) {
			if ( preg_match( '#^\s*/\*\s*(.*?)\s*\*/\s*$#', $line, $m ) ) {
				$groups[] = array( 'title' => $m[1], 'vars' => array() );
				$current  = count( $groups ) - 1;
				continue;
			}
			if ( preg_match( '#^\s*(--jg-[a-z0-9-]+)\s*:\s*(.+?);\s*(?:/\*\s*(.*?)\s*\*/)?\s*$#', $line, $m ) ) {
				if ( null === $current ) {
					$groups[] = array( 'title' => basename( $file ), 'vars' => array() );
					$current  = count( $groups ) - 1;
				}
				$groups[ $current ]['vars'][ $m[1] ] = array( $m[2], isset( $m[3] ) ? $m[3] : '' );
			}
		}
		$current = null;
	}
	return $groups;
}

/* VALORI IN USO: quelli dei file CSS, con i colori scelti nell'admin al posto dei predefiniti */
function juicenet_gdpr_css_variables_current() {
	$groups = juicenet_gdpr_css_variables();
	$admin  = array();
	foreach ( juicenet_gdpr_banner_colors() as $name => $value ) { $admin[ '--jg-' . $name ] = $value; }
	foreach ( $groups as $g => $group ) {
		foreach ( $group['vars'] as $name => $def ) {
			if ( isset( $admin[ $name ] ) ) { $groups[ $g ]['vars'][ $name ][0] = $admin[ $name ]; }
		}
	}
	return $groups;
}

/* CSS DI PARTENZA da incollare nel tema */
function juicenet_gdpr_starter_css() {
	$lines   = array();
	$lines[] = '/*';
	$lines[] = ' * JuiceNet GDPR - CSS di partenza per il tema (' . date_i18n( 'Y-m-d' ) . ', ' . wp_parse_url( home_url(), PHP_URL_HOST ) . ')';
	$lines[] = ' * Incollalo nel CSS del tema o del child theme, cambia i valori che ti servono e cancella le righe che';
	$lines[] = ' * non cambi: le variabili presenti qui hanno la precedenza sui colori scelti nella pagina del plugin.';
	$lines[] = ' * Non serve !important. Guida completa: docs/DESIGN.md nella cartella del plugin.';
	$lines[] = ' */';
	$lines[] = ':root {';
	$first   = true;
	foreach ( juicenet_gdpr_css_variables_current() as $group ) {
		if ( ! $group['vars'] ) { continue; }
		if ( ! $first ) { $lines[] = ''; }
		$first   = false;
		$lines[] = "\t/* " . str_replace( '*/', '', $group['title'] ) . ' */';
		$width   = max( array_map( 'strlen', array_keys( $group['vars'] ) ) );
		foreach ( $group['vars'] as $name => $def ) {
			$decl    = "\t" . str_pad( $name . ':', $width + 1 ) . ' ' . $def[0] . ';';
			$lines[] = '' !== $def[1] ? $decl . ' /* ' . str_replace( '*/', '', $def[1] ) . ' */' : $decl;
		}
	}
	$lines[] = '}';
	$lines[] = '';
	$lines[] = '/* Altri punti utili (togli il commento se servono):';
	$lines[] = '#cc-main .cm__title { text-transform: uppercase; }        banner: titolo';
	$lines[] = '#cc-main .cm, #cc-main .pm { box-shadow: none; }         banner e pannello: ombra';
	$lines[] = '.jg-prefs-btn { display: none; }                         nasconde il pulsante (mettete un link data-cc="show-preferencesModal" nel footer)';
	$lines[] = '*/';
	return implode( "\n", $lines ) . "\n";
}

/* SCRIPT DELLA PAGINA: pulsante "Copia negli appunti" */
add_action( 'admin_enqueue_scripts', 'juicenet_gdpr_design_script' );
function juicenet_gdpr_design_script() {
	if ( ! isset( $_GET['page'] ) || 'juicenet_gdpr-design' !== $_GET['page'] ) { return; } // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	wp_register_script( 'juicenet-gdpr-design', false, array(), JUICENET_GDPR_VERSION, true );
	wp_enqueue_script( 'juicenet-gdpr-design' );
	wp_add_inline_script( 'juicenet-gdpr-design', "document.getElementById('jg-copy-css').addEventListener('click', function () {\n\tvar t = document.getElementById('jg-starter-css'), done = document.getElementById('jg-copy-done');\n\tfunction ok() { done.hidden = false; setTimeout(function () { done.hidden = true; }, 2500); }\n\t/* ripiego: seleziona il testo e copia (browser senza Clipboard API o permesso negato); il testo resta selezionato */\n\tfunction fallback() { t.focus(); t.select(); try { if (document.execCommand('copy')) { ok(); } } catch (e) {} }\n\tif (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(t.value).then(ok, fallback); }\n\telse { fallback(); }\n});\n" );
}

/* MENU */
add_action( 'admin_menu', 'juicenet_gdpr_design_menu', 30 );
function juicenet_gdpr_design_menu() {
	add_submenu_page( 'juicenet_gdpr-options-page', __( 'Style for designers', 'juicenet-gdpr' ), __( 'Style for designers', 'juicenet-gdpr' ), 'manage_options', 'juicenet_gdpr-design', 'juicenet_gdpr_design_page' );
}

/* DOWNLOAD DEL CSS DI PARTENZA */
add_action( 'admin_post_juicenet_gdpr_starter_css', 'juicenet_gdpr_design_download' );
function juicenet_gdpr_design_download() {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'You are not allowed to do this.', 'juicenet-gdpr' ), 403 ); }
	check_admin_referer( 'juicenet_gdpr_starter_css' );
	nocache_headers();
	header( 'Content-Type: text/css; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="juicenet-gdpr-tema.css"' );
	echo juicenet_gdpr_starter_css(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- file CSS scaricato, non HTML
	exit;
}

function juicenet_gdpr_design_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$download = wp_nonce_url( admin_url( 'admin-post.php?action=juicenet_gdpr_starter_css' ), 'juicenet_gdpr_starter_css' );
	$css      = juicenet_gdpr_starter_css();
	?>
<div class="wrap jg-design">
	<h1><?php esc_html_e( 'Style for designers', 'juicenet-gdpr' ); ?></h1>
	<p><?php esc_html_e( 'The banner, the cookie preferences button, the boxes shown instead of blocked content and the policy pages are styled with CSS variables. To customise them, copy the starter CSS below into the CSS of the theme or child theme and change the values you need: the theme wins without !important, also over the colours chosen in the plugin page.', 'juicenet-gdpr' ); ?></p>
	<p>
		<a class="button button-primary" href="<?php echo esc_url( $download ); ?>"><?php esc_html_e( 'Download the starter CSS', 'juicenet-gdpr' ); ?></a>
		<button type="button" class="button" id="jg-copy-css"><?php esc_html_e( 'Copy to clipboard', 'juicenet-gdpr' ); ?></button>
		<span id="jg-copy-done" class="description" hidden><?php esc_html_e( 'Copied.', 'juicenet-gdpr' ); ?></span>
		<a class="button" href="<?php echo esc_url( add_query_arg( 'jg_preview', '1', home_url( '/' ) ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Preview the banner on the site', 'juicenet-gdpr' ); ?></a>
		<a class="button" href="<?php echo esc_url( JUICENET_GDPR_PLUGIN_URL . 'docs/DESIGN.md' ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Full guide (docs/DESIGN.md)', 'juicenet-gdpr' ); ?></a>
	</p>
	<p class="description"><?php esc_html_e( 'Keep only the lines you change: the variables you paste in the theme replace the colours chosen in the plugin page, which then no longer have effect for those variables.', 'juicenet-gdpr' ); ?></p>
	<label class="screen-reader-text" for="jg-starter-css"><?php esc_html_e( 'Starter CSS', 'juicenet-gdpr' ); ?></label>
	<textarea id="jg-starter-css" class="large-text code" rows="18" readonly><?php echo esc_textarea( $css ); ?></textarea>

	<h2><?php esc_html_e( 'Variables', 'juicenet-gdpr' ); ?></h2>
	<p class="description"><?php esc_html_e( 'Value in use: the default of the plugin, or the colour chosen in the plugin page. Values set by the theme are not shown here.', 'juicenet-gdpr' ); ?></p>
	<?php foreach ( juicenet_gdpr_css_variables_current() as $group ) : if ( ! $group['vars'] ) { continue; } ?>
		<h3><?php echo esc_html( $group['title'] ); ?></h3>
		<table class="widefat striped jg-vars">
			<thead><tr><th><?php esc_html_e( 'Variable', 'juicenet-gdpr' ); ?></th><th><?php esc_html_e( 'Value in use', 'juicenet-gdpr' ); ?></th><th><?php esc_html_e( 'Use', 'juicenet-gdpr' ); ?></th></tr></thead>
			<tbody>
			<?php foreach ( $group['vars'] as $name => $def ) : ?>
				<tr>
					<td><code><?php echo esc_html( $name ); ?></code></td>
					<td><?php if ( preg_match( '/^#[0-9a-f]{3,8}$/i', $def[0] ) ) : ?><span class="jg-swatch" style="background:<?php echo esc_attr( $def[0] ); ?>"></span><?php endif; ?><code><?php echo esc_html( $def[0] ); ?></code></td>
					<td><?php echo esc_html( $def[1] ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	<?php endforeach; ?>

	<h2><?php esc_html_e( 'Reopen the preferences from a link', 'juicenet-gdpr' ); ?></h2>
	<p><?php esc_html_e( 'Any link or button with this attribute opens the cookie preferences, for example in the footer of the theme:', 'juicenet-gdpr' ); ?></p>
	<p><code>&lt;a href="#" data-cc="show-preferencesModal"&gt;<?php esc_html_e( 'Cookie preferences', 'juicenet-gdpr' ); ?>&lt;/a&gt;</code></p>
</div>
	<?php
}
