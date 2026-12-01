<?php if ( ! defined( 'ABSPATH' ) ) { exit; }

/* FUNZIONE CHE AGGIUNGE I FILE DEI CSS E DEI JS DEL PLUGIN LATO ADMIN */
add_action( 'admin_enqueue_scripts', 'juicenet_gdpr_wp_admin_style' );
function juicenet_gdpr_wp_admin_style() {
	// solo per scegliere se caricare CSS e JS: nessun dato salvato, il nonce non serve
	if ( isset( $_GET['page'] ) && in_array( $_GET['page'], array( 'juicenet_gdpr-options-page', 'juicenet_gdpr-design' ), true ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput
		wp_register_style('juicenet_gdpr_wp_admin_css', JUICENET_GDPR_PLUGIN_URL.'css/admin.css', array( 'wp-color-picker' ), JUICENET_GDPR_VERSION );
		wp_enqueue_style('juicenet_gdpr_wp_admin_css');
		// selettore colore di WordPress sui campi dei colori del banner
		wp_enqueue_script( 'wp-color-picker' );
		wp_add_inline_script( 'wp-color-picker', 'jQuery(function($){ $(".jg-color").wpColorPicker(); });' );
	}
}

/* FUNZIONE CHE AGGIUNGE LA VOCE DEL MENU LATO ADMIN */
add_action('admin_menu', 'juicenet_gdpr_create_menu');
function juicenet_gdpr_create_menu() {
    add_menu_page( 'JuiceNet GDPR', 'JuiceNet GDPR', 'manage_options', 'juicenet_gdpr-options-page', 'juicenet_gdpr_update_options_form', JUICENET_GDPR_PLUGIN_URL.'img/icon-admin.png' , 2000 );
}

/* FUNZIONI DI SANITIZZAZIONE DELLE OPZIONI */
function juicenet_gdpr_sanitize_checkbox( $value ) {
	return ( 'on' === $value ) ? 'on' : '';
}
function juicenet_gdpr_sanitize_ga_code( $value ) {
	return preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $value );
}
function juicenet_gdpr_sanitize_color( $value ) {
	$color = sanitize_hex_color( trim( (string) $value ) );
	return $color ? $color : '';
}
function juicenet_gdpr_sanitize_url( $value ) {
	return esc_url_raw( trim( (string) $value ), array( 'http', 'https' ) );
}
/* Scelte dell'aspetto del banner: solo i valori previsti (include/banner.php) */
function juicenet_gdpr_sanitize_banner_layout( $value ) {
	return array_key_exists( (string) $value, juicenet_gdpr_banner_layouts() ) ? (string) $value : 'box';
}
function juicenet_gdpr_sanitize_banner_position( $value ) {
	return array_key_exists( (string) $value, juicenet_gdpr_banner_positions() ) ? (string) $value : 'bottom left';
}
function juicenet_gdpr_sanitize_banner_side( $value ) {
	return 'right' === $value ? 'right' : 'left';
}
function juicenet_gdpr_sanitize_banner_font( $value ) {
	return 'system' === $value ? 'system' : 'theme';
}
function juicenet_gdpr_sanitize_page( $value ) {
	$id = absint( $value );
	return ( $id && 'page' === get_post_type( $id ) ) ? $id : '';
}
/* Casella "mostra il testo del plugin": con la spunta tolta arriva solo il campo nascosto 'off' */
function juicenet_gdpr_sanitize_on_off( $value ) {
	return ( 'off' === $value ) ? 'off' : 'on';
}

/* FUNZIONE CHE REGISTRA LE VARIABILI DEL PLUGIN */
add_action( 'admin_init', 'juicenet_gdpr_register_settings' );
function juicenet_gdpr_register_settings() { // whitelist options	
	register_setting( 'juicenet_gdpr_settings_group', 'juicenet_gdpr_nome_sito', array( 'sanitize_callback' => 'sanitize_text_field' ) );
	register_setting( 'juicenet_gdpr_settings_group', 'juicenet_gdpr_titolare_sito', array( 'sanitize_callback' => 'sanitize_text_field' ) );
	register_setting( 'juicenet_gdpr_settings_group', 'juicenet_gdpr_email_sito', array( 'sanitize_callback' => 'sanitize_email' ) );
	register_setting( 'juicenet_gdpr_settings_group', 'juicenet_gdpr_cookie_page', array( 'sanitize_callback' => 'juicenet_gdpr_sanitize_page' ) );
	register_setting( 'juicenet_gdpr_settings_group', 'juicenet_gdpr_privacy_page', array( 'sanitize_callback' => 'juicenet_gdpr_sanitize_page' ) );
	register_setting( 'juicenet_gdpr_settings_group', 'juicenet_gdpr_cookie_page_auto', array( 'sanitize_callback' => 'juicenet_gdpr_sanitize_on_off' ) );
	register_setting( 'juicenet_gdpr_settings_group', 'juicenet_gdpr_privacy_page_auto', array( 'sanitize_callback' => 'juicenet_gdpr_sanitize_on_off' ) );
	register_setting( 'juicenet_gdpr_settings_group', 'juicenet_gdpr_show_banner', array( 'sanitize_callback' => 'juicenet_gdpr_sanitize_checkbox' ) );
	register_setting( 'juicenet_gdpr_settings_group', 'juicenet_gdpr_google_analytics_code', array( 'sanitize_callback' => 'juicenet_gdpr_sanitize_ga_code' ) );
	register_setting( 'juicenet_gdpr_settings_group', 'juicenet_gdpr_link_blank', array( 'sanitize_callback' => 'juicenet_gdpr_sanitize_checkbox' ) ); 
	register_setting( 'juicenet_gdpr_settings_group', 'juicenet_gdpr_testo_link', array( 'sanitize_callback' => 'sanitize_text_field' ) );  
	register_setting( 'juicenet_gdpr_settings_group', 'juicenet_gdpr_testo_deny', array( 'sanitize_callback' => 'sanitize_text_field' ) ); 	
	register_setting( 'juicenet_gdpr_settings_group', 'juicenet_gdpr_testo_allow', array( 'sanitize_callback' => 'sanitize_text_field' ) );  
	register_setting( 'juicenet_gdpr_settings_group', 'juicenet_gdpr_testo_banner', array( 'sanitize_callback' => 'wp_kses_post' ) );
	register_setting( 'juicenet_gdpr_settings_group', 'juicenet_gdpr_popup_color', array( 'sanitize_callback' => 'juicenet_gdpr_sanitize_color' ) );
	register_setting( 'juicenet_gdpr_settings_group', 'juicenet_gdpr_button_color', array( 'sanitize_callback' => 'juicenet_gdpr_sanitize_color' ) );
	register_setting( 'juicenet_gdpr_settings_group', 'juicenet_gdpr_description_color', array( 'sanitize_callback' => 'juicenet_gdpr_sanitize_color' ) );
	register_setting( 'juicenet_gdpr_settings_group', 'juicenet_gdpr_button_text_color', array( 'sanitize_callback' => 'juicenet_gdpr_sanitize_color' ) );
	register_setting( 'juicenet_gdpr_settings_group', 'juicenet_gdpr_button_hover_color', array( 'sanitize_callback' => 'juicenet_gdpr_sanitize_color' ) );
	register_setting( 'juicenet_gdpr_settings_group', 'juicenet_gdpr_button_hover_text_color', array( 'sanitize_callback' => 'juicenet_gdpr_sanitize_color' ) );
	register_setting( 'juicenet_gdpr_settings_group', 'juicenet_gdpr_banner_layout', array( 'sanitize_callback' => 'juicenet_gdpr_sanitize_banner_layout' ) );
	register_setting( 'juicenet_gdpr_settings_group', 'juicenet_gdpr_banner_position', array( 'sanitize_callback' => 'juicenet_gdpr_sanitize_banner_position' ) );
	register_setting( 'juicenet_gdpr_settings_group', 'juicenet_gdpr_banner_side', array( 'sanitize_callback' => 'juicenet_gdpr_sanitize_banner_side' ) );
	register_setting( 'juicenet_gdpr_settings_group', 'juicenet_gdpr_banner_font', array( 'sanitize_callback' => 'juicenet_gdpr_sanitize_banner_font' ) );
	register_setting( 'juicenet_gdpr_settings_group', 'juicenet_gdpr_matomo_url', array( 'sanitize_callback' => 'juicenet_gdpr_sanitize_url' ) );
	register_setting( 'juicenet_gdpr_settings_group', 'juicenet_gdpr_block_iframes', array( 'sanitize_callback' => 'juicenet_gdpr_sanitize_checkbox' ) );
	register_setting( 'juicenet_gdpr_settings_group', 'juicenet_gdpr_cookies', array( 'sanitize_callback' => 'juicenet_gdpr_sanitize_cookies' ) );
	register_setting( 'juicenet_gdpr_settings_group', 'juicenet_gdpr_cookies_custom', array( 'sanitize_callback' => 'wp_kses_post' ) );

}

/* FORM DELLA PAGINA DI AMMINISTRAZIONE*/
function juicenet_gdpr_update_options_form() {
?> 
<div class="wrap">

	<h1><?php esc_html_e( 'GDPR website data', 'juicenet-gdpr' ); ?></h1>
	<form method="post" action="options.php" class="juiceGDPR"> 
		<?php settings_fields( 'juicenet_gdpr_settings_group' );?>
		<?php 
			$testo_banner = juicenet_gdpr_option( 'testo_banner' );
			$testo_allow = juicenet_gdpr_option( 'testo_allow' );
			$testo_deny = juicenet_gdpr_option( 'testo_deny' );
			$testo_link = juicenet_gdpr_option( 'testo_link' );
			// Suggerimenti presi dalle impostazioni di WordPress: vengono salvati solo quando l'utente preme "Salva"
			$nome_sito       = get_option( 'juicenet_gdpr_nome_sito' );
			$titolare_sito   = get_option( 'juicenet_gdpr_titolare_sito' );
			$email_sito      = get_option( 'juicenet_gdpr_email_sito' );
			$suggerimenti    = ( '' === (string) $nome_sito || '' === (string) $titolare_sito || '' === (string) $email_sito );
			if ( '' === (string) $nome_sito )     { $nome_sito     = get_bloginfo( 'name' ); }
			if ( '' === (string) $titolare_sito ) { $titolare_sito = get_bloginfo( 'name' ); }
			if ( '' === (string) $email_sito )    { $email_sito    = get_option( 'admin_email' ); }
			$popup_color = juicenet_gdpr_option( 'popup_color' );
			$button_color = juicenet_gdpr_option( 'button_color' );
		?>
		<?php if ( $suggerimenti ) : ?>
			<p class="description"><?php esc_html_e( 'Site name, data owner and email are suggested from your WordPress settings. Check them (the data owner must be the legal owner of the site) and press Save to confirm.', 'juicenet-gdpr' ); ?></p>
		<?php endif; ?>
		<table class="form-table">
			<tbody>
		       	<tr valign="top">
		       		<td width="20%"><label><?php esc_html_e( 'Site name', 'juicenet-gdpr' ); ?></label></td><td width="80%"><input name="juicenet_gdpr_nome_sito" type="text" id="nome_sito" value="<?php echo esc_attr( $nome_sito ); ?>" /></td>
				</tr>
		       	<tr valign="top">
		       		<td width="20%"><label><?php esc_html_e( 'Data owner', 'juicenet-gdpr' ); ?></label></td><td width="80%"><input name="juicenet_gdpr_titolare_sito" type="text" id="titolare_sito" value="<?php echo esc_attr( $titolare_sito ); ?>" /></td>
				</tr>
		       	<tr valign="top">
		       		<td width="20%"><label><?php esc_html_e( 'Email', 'juicenet-gdpr' ); ?></label></td><td width="80%"><input name="juicenet_gdpr_email_sito" type="text" id="email_sito" value="<?php echo esc_attr( $email_sito ); ?>" /></td>
				</tr>
		       	<tr valign="top">
		       		<td width="20%"><label><?php esc_html_e( 'Google Analytics code', 'juicenet-gdpr' ); ?></label></td><td width="80%"><input name="juicenet_gdpr_google_analytics_code" type="text" id="ga_code" value="<?php echo esc_attr( get_option( 'juicenet_gdpr_google_analytics_code' ) ); ?>" />
		       		<?php esc_html_e( 'Remember to deactivate other Google Analytics plugins.', 'juicenet-gdpr' ); ?></td>
				</tr>				
		       	<tr valign="top">
		       		<td width="20%"><label><?php esc_html_e( 'Banner text', 'juicenet-gdpr' ); ?></label></td><td width="80%"><input name="juicenet_gdpr_testo_banner" type="text" id="testo_banner" value="<?php echo esc_attr( $testo_banner ); ?>" /></td>
				</tr>				
		       	<tr valign="top">
		       		<td width="20%"><label><?php esc_html_e( 'Allow button', 'juicenet-gdpr' ); ?></label></td><td width="80%"><input name="juicenet_gdpr_testo_allow" type="text" id="testo_allow" value="<?php echo esc_attr( $testo_allow ); ?>" /></td>
				</tr>				
		       	<tr valign="top">
		       		<td width="20%"><label><?php esc_html_e( 'Deny button', 'juicenet-gdpr' ); ?></label></td><td width="80%"><input name="juicenet_gdpr_testo_deny" type="text" id="testo_deny" value="<?php echo esc_attr( $testo_deny ); ?>" /></td>
				</tr>				
		       	<tr valign="top">
		       		<td width="20%"><label><?php esc_html_e( 'Link button', 'juicenet-gdpr' ); ?></label></td><td width="80%"><input name="juicenet_gdpr_testo_link" type="text" id="testo_link" value="<?php echo esc_attr( $testo_link ); ?>" /></td>
				</tr>				 				
		       	<tr valign="top">
		       		<td width="20%"><label><?php esc_html_e( 'Popup color', 'juicenet-gdpr' ); ?></label></td><td width="80%"><input name="juicenet_gdpr_popup_color" type="text" id="popup_color" class="jg-color" data-default-color="#252e39" value="<?php echo esc_attr( $popup_color ); ?>" /></td>
				</tr>
		       	<tr valign="top">
		       		<td width="20%"><label><?php esc_html_e( 'Popup button color', 'juicenet-gdpr' ); ?></label></td><td width="80%"><input name="juicenet_gdpr_button_color" type="text" id="button_color" class="jg-color" data-default-color="#14a7d0" value="<?php echo esc_attr( $button_color ); ?>" />
		       		<p class="description"><?php esc_html_e( 'The text colour of the banner and of the buttons is chosen automatically (white or black) for the best contrast.', 'juicenet-gdpr' ); ?></p></td>
				</tr>
				<?php
				$jg_text_colors = array(
					'description_color'       => __( 'Description text color', 'juicenet-gdpr' ),
					'button_text_color'       => __( 'Button text color', 'juicenet-gdpr' ),
					'button_hover_color'      => __( 'Button color on hover', 'juicenet-gdpr' ),
					'button_hover_text_color' => __( 'Button text color on hover', 'juicenet-gdpr' ),
				);
				foreach ( $jg_text_colors as $key => $label ) :
				?>
				<tr valign="top">
					<td width="20%"><label for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></td>
					<td width="80%"><input name="juicenet_gdpr_<?php echo esc_attr( $key ); ?>" type="text" id="<?php echo esc_attr( $key ); ?>" class="jg-color" value="<?php echo esc_attr( get_option( 'juicenet_gdpr_' . $key ) ); ?>" />
					<?php if ( 'button_hover_text_color' === $key ) : ?><p class="description"><?php esc_html_e( 'Leave these colours empty to keep the automatic ones. Check that the text stays readable on its background (contrast of at least 4.5:1).', 'juicenet-gdpr' ); ?></p><?php endif; ?></td>
				</tr>
				<?php endforeach; ?>
				<?php
				$jg_selects = array(
					'layout'   => array( __( 'Banner layout', 'juicenet-gdpr' ), juicenet_gdpr_banner_layouts() ),
					'position' => array( __( 'Banner position', 'juicenet-gdpr' ), juicenet_gdpr_banner_positions() ),
					'side'     => array( __( 'Cookie preferences button', 'juicenet-gdpr' ), array( 'left' => __( 'Bottom left', 'juicenet-gdpr' ), 'right' => __( 'Bottom right', 'juicenet-gdpr' ) ) ),
					'font'     => array( __( 'Banner font', 'juicenet-gdpr' ), array( 'theme' => __( 'Same as the theme', 'juicenet-gdpr' ), 'system' => __( 'System font', 'juicenet-gdpr' ) ) ),
				);
				foreach ( $jg_selects as $key => $def ) :
					$current = juicenet_gdpr_banner_style( $key );
				?>
				<tr valign="top">
					<td width="20%"><label for="banner_<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $def[0] ); ?></label></td>
					<td width="80%"><select name="juicenet_gdpr_banner_<?php echo esc_attr( $key ); ?>" id="banner_<?php echo esc_attr( $key ); ?>">
					<?php foreach ( $def[1] as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current, $value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
					</select><?php if ( 'position' === $key ) : ?> <span class="description"><?php esc_html_e( 'With the bar layout only top or bottom are used.', 'juicenet-gdpr' ); ?></span><?php endif; ?></td>
				</tr>
				<?php endforeach; ?>
				<tr valign="top">
					<td width="20%"><?php esc_html_e( 'Preview', 'juicenet-gdpr' ); ?></td>
					<td width="80%"><a class="button" href="<?php echo esc_url( add_query_arg( 'jg_preview', '1', home_url( '/' ) ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Preview the banner on the site', 'juicenet-gdpr' ); ?></a>
					<p class="description"><?php esc_html_e( 'Save first. The preview shows the banner even if you have already made a choice; your choices in the preview are not recorded in the consent log. Designers can change every detail from the theme CSS with the --jg-* variables described in docs/DESIGN.md in the plugin folder.', 'juicenet-gdpr' ); ?></p>
					<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=juicenet_gdpr-design' ) ); ?>"><?php esc_html_e( 'Style for designers: variables and starter CSS to copy into the theme', 'juicenet-gdpr' ); ?></a></p></td>
				</tr>				
		       	<tr valign="top">
		       		<td width="20%"><label><?php esc_html_e( 'Open page in blank', 'juicenet-gdpr' ); ?></label></td><td width="80%"><input name="juicenet_gdpr_link_blank" type="checkbox" id="link_blank" <?php if( get_option( 'juicenet_gdpr_link_blank' ) == "on") echo "checked"; ?> /> 
		       		<?php esc_html_e( 'If checked, the cookie policy page opens in a new tab.', 'juicenet-gdpr' ); ?></td>
				</tr>				
		       	<tr valign="top">
		       		<td width="20%"><label><?php esc_html_e( 'Show banner', 'juicenet-gdpr' ); ?></label></td><td width="80%"><input name="juicenet_gdpr_show_banner" type="checkbox" id="show_banner" <?php if( get_option( 'juicenet_gdpr_show_banner' ) == "on") echo "checked"; ?> /> 
		       		<?php esc_html_e( 'If checked, the banner is shown on the website.', 'juicenet-gdpr' ); ?></td>
				</tr>
				<tr valign="top">
		       		<td width="20%"><label><?php esc_html_e( 'Privacy page', 'juicenet-gdpr' ); ?></label></td><td width="80%"><?php wp_dropdown_pages( array( 'name' => 'juicenet_gdpr_privacy_page', 'id' => 'privacy_page', 'selected' => (int) juicenet_gdpr_page_id( 'privacy_page' ), 'show_option_none' => esc_html__( '— Select a page —', 'juicenet-gdpr' ), 'option_none_value' => '' ) ); ?>
		       		<br><label><input type="hidden" name="juicenet_gdpr_privacy_page_auto" value="off" /><input name="juicenet_gdpr_privacy_page_auto" type="checkbox" value="on" id="privacy_page_auto" <?php checked( juicenet_gdpr_page_auto( 'privacy_page' ) ); ?> /> <?php esc_html_e( 'Show the plugin text on this page', 'juicenet-gdpr' ); ?></label>
		       		<p class="description"><?php esc_html_e( 'Untick if the page has its own text: the plugin only links to it and adds nothing.', 'juicenet-gdpr' ); ?></p></td>
				</tr>
				<tr valign="top">
		       		<td width="20%"><label><?php esc_html_e( 'Cookie page', 'juicenet-gdpr' ); ?></label></td><td width="80%"><?php wp_dropdown_pages( array( 'name' => 'juicenet_gdpr_cookie_page', 'id' => 'cookie_page', 'selected' => (int) juicenet_gdpr_page_id( 'cookie_page' ), 'show_option_none' => esc_html__( '— Select a page —', 'juicenet-gdpr' ), 'option_none_value' => '' ) ); ?>
		       		<br><label><input type="hidden" name="juicenet_gdpr_cookie_page_auto" value="off" /><input name="juicenet_gdpr_cookie_page_auto" type="checkbox" value="on" id="cookie_page_auto" <?php checked( juicenet_gdpr_page_auto( 'cookie_page' ) ); ?> /> <?php esc_html_e( 'Show the plugin text on this page', 'juicenet-gdpr' ); ?></label>
		       		<p class="description"><?php esc_html_e( 'Untick if the page has its own text: the plugin only links to it and adds nothing.', 'juicenet-gdpr' ); ?></p></td>
				</tr>
				<tr valign="top">
					<td width="20%"><label><?php esc_html_e( 'Cookies used by the site', 'juicenet-gdpr' ); ?></label></td>
					<td width="80%">
						<p class="description"><?php esc_html_e( 'Tick the cookies your site really uses: they are added to the table of the cookie policy. Durations are indicative, check them on your site. Before consent the plugin blocks Google Analytics and the ticked services that need consent (Google reCAPTCHA excluded): their scripts and iframes in the page and those added later by other scripts, for example by Google Tag Manager, when their address is recognised. Google tags also receive the Google Consent Mode signals. It works with cache plugins too. Cookies saved on the domains of the services (for example YouTube or Google) cannot be deleted by the site.', 'juicenet-gdpr' ); ?> <?php esc_html_e( 'In the banner visitors can accept or refuse each category (statistics, marketing, embedded content) and each ticked service separately; when you tick a new service, the banner asks again for consent.', 'juicenet-gdpr' ); ?></p>
						<?php
						$selected_cookies = get_option( 'juicenet_gdpr_cookies' );
						if ( ! is_array( $selected_cookies ) ) { $selected_cookies = array(); }
						$catalog = juicenet_gdpr_cookie_catalog();
						foreach ( juicenet_gdpr_cookie_categories() as $cat_id => $cat_label ) {
							echo '<fieldset><legend><strong>' . esc_html( $cat_label ) . '</strong></legend>';
							foreach ( $catalog as $id => $c ) {
								if ( $c['cat'] !== $cat_id ) { continue; }
								echo '<label class="jg-cookie-opt"><input type="checkbox" name="juicenet_gdpr_cookies[]" value="' . esc_attr( $id ) . '"' . checked( in_array( $id, $selected_cookies, true ), true, false ) . ' /> ' . esc_html( $c['label'] ) . ' <code>' . esc_html( implode( ', ', $c['names'] ) ) . '</code></label>';
							}
							echo '</fieldset>';
						}
						?>
					</td>
				</tr>
				<tr valign="top">
					<td width="20%"><label for="block_iframes"><?php esc_html_e( 'External iframes', 'juicenet-gdpr' ); ?></label></td>
					<td width="80%"><input name="juicenet_gdpr_block_iframes" type="checkbox" id="block_iframes" <?php checked( get_option( 'juicenet_gdpr_block_iframes' ), 'on' ); ?> />
					<?php esc_html_e( 'If checked, every iframe from another site (videos, maps, widgets) is blocked before consent, not only those of the services ticked above. Google reCAPTCHA is never blocked.', 'juicenet-gdpr' ); ?></td>
				</tr>
				<tr valign="top">
					<td width="20%"><label for="matomo_url"><?php esc_html_e( 'Matomo address', 'juicenet-gdpr' ); ?></label></td>
					<td width="80%"><input name="juicenet_gdpr_matomo_url" type="text" id="matomo_url" value="<?php echo esc_attr( get_option( 'juicenet_gdpr_matomo_url' ) ); ?>" placeholder="https://analytics.example.com/" />
					<p class="description"><?php esc_html_e( 'Address of your Matomo installation, used to block its script before consent when Matomo is ticked above.', 'juicenet-gdpr' ); ?></p></td>
				</tr>
				<tr valign="top">
					<td width="20%"><label for="cookies_custom"><?php esc_html_e( 'Other cookies', 'juicenet-gdpr' ); ?></label></td>
					<td width="80%"><textarea name="juicenet_gdpr_cookies_custom" id="cookies_custom" rows="6" class="large-text"><?php echo esc_textarea( get_option( 'juicenet_gdpr_cookies_custom' ) ); ?></textarea>
					<p class="description"><?php esc_html_e( 'Free text shown below the cookie table, for cookies not listed above (name, provider, purpose, duration, consent).', 'juicenet-gdpr' ); ?></p></td>
				</tr>
			</tbody>
	    </table>
		<?php submit_button(); ?>    
		<p class="description jg-credits"><?php
			/* Crediti della libreria open source del banner (licenza MIT: va citata insieme alla licenza) */
			echo wp_kses(
				sprintf(
					/* translators: 1: library name and link, 2: author, 3: licence link */
					__( 'The cookie banner uses %1$s by %2$s, open source software released under the %3$s.', 'juicenet-gdpr' ),
					'<a href="https://github.com/orestbida/cookieconsent" target="_blank" rel="noopener">vanilla-cookieconsent 3.3.0</a>',
					'Orest Bida',
					'<a href="' . esc_url( JUICENET_GDPR_PLUGIN_URL . 'vendor/vanilla-cookieconsent/LICENSE' ) . '" target="_blank" rel="noopener">' . esc_html__( 'MIT licence', 'juicenet-gdpr' ) . '</a>'
				),
				array( 'a' => array( 'href' => array(), 'target' => array(), 'rel' => array() ) )
			);
		?></p>
	</form>
   
</div> 
<?php

if('' === (string) get_option( 'juicenet_gdpr_nome_sito' ) || '' === (string) get_option( 'juicenet_gdpr_titolare_sito' ) || '' === (string) get_option( 'juicenet_gdpr_email_sito' ) || '' === (string) get_option( 'juicenet_gdpr_cookie_page' )  || '' === (string) get_option( 'juicenet_gdpr_privacy_page' ) ) {
	echo '<p>' . esc_html__( 'Fill in all the fields to see the shortcodes of your policy pages.', 'juicenet-gdpr' ) . '</p>';
} else {
	echo '<p>' . esc_html__( 'Privacy policy shortcode:', 'juicenet-gdpr' ) . ' [JGDPR_PRIVACY_POLICY]<br>';
	echo esc_html__( 'Cookie policy shortcode:', 'juicenet-gdpr' ) . ' [JGDPR_COOKIE_POLICY]<br>';
	echo esc_html__( 'Remember to add an acceptance flag to your contact form for the consent to the processing of personal data.', 'juicenet-gdpr' ) . '</p>';
}	
	
	
}
