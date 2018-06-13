<?php if(!function_exists('add_action')) { exit; }

/* FUNZIONE CHE AGGIUNGE I FILE DEI CSS E DEI JS DEL PLUGIN LATO ADMIN */
add_action( 'admin_enqueue_scripts', 'juicenet_gdpr_wp_admin_style' );
function juicenet_gdpr_wp_admin_style() {
	if ($_GET['page'] == 'juicenet_gdpr-options-page') {
		wp_register_style('juicenet_gdpr_wp_admin_css', JUICENET_GDPR_PLUGIN_URL.'css/admin.css', false, '1.0.0' );
		wp_enqueue_style('juicenet_gdpr_wp_admin_css');
	}
}

/* FUNZIONE CHE AGGIUNGE LA VOCE DEL MENU LATO ADMIN */
add_action('admin_menu', 'juicenet_gdpr_create_menu');
function juicenet_gdpr_create_menu() {
    add_menu_page( 'JuiceNet GDPR', 'JuiceNet GDPR', 'administrator', 'juicenet_gdpr-options-page', 'juicenet_gdpr_update_options_form', JUICENET_GDPR_PLUGIN_URL.'img/icon-admin.png' , 2000 );
    
}

/* FUNZIONE CHE REGISTRA LE VARIABILI DEL PLUGIN */
add_action( 'admin_init', 'juicenet_gdpr_register_settings' );
function juicenet_gdpr_register_settings() { // whitelist options
  register_setting( 'juicenet_gdpr_settings_group', 'juicenet_gdpr_nome_sito' );
  register_setting( 'juicenet_gdpr_settings_group', 'juicenet_gdpr_titolare_sito' );
  register_setting( 'juicenet_gdpr_settings_group', 'juicenet_gdpr_email_sito' );
  register_setting( 'juicenet_gdpr_settings_group', 'juicenet_gdpr_cookie_page' );
  register_setting( 'juicenet_gdpr_settings_group', 'juicenet_gdpr_privacy_page' );
  register_setting( 'juicenet_gdpr_settings_group', 'juicenet_gdpr_show_banner' );
}

/* FORM DELLA PAGINA DI AMMINISTRAZIONE*/
function juicenet_gdpr_update_options_form() {
?> 
<div class="wrap">

	<h1>GDPR WEBSITE DATA</h1>
	<form method="post" action="options.php" class="juiceGDPR"> 
		<?php settings_fields( 'juicenet_gdpr_settings_group' );?>
		<table class="form-table">
			<tbody>
		       	<tr valign="top">
		       		<td width="20%"><label>SITE NAME</label></td><td width="80%"><input name="juicenet_gdpr_nome_sito" type="text" id="nome_sito" value="<?php echo get_option('juicenet_gdpr_nome_sito'); ?>" /></td>
				</tr>
		       	<tr valign="top">
		       		<td width="20%"><label>DATA OWNER</label></td><td width="80%"><input name="juicenet_gdpr_titolare_sito" type="text" id="titolare_sito" value="<?php echo get_option( 'juicenet_gdpr_titolare_sito' ); ?>" /></td>
				</tr>
		       	<tr valign="top">
		       		<td width="20%"><label>EMAIL</label></td><td width="80%"><input name="juicenet_gdpr_email_sito" type="text" id="email_sito" value="<?php echo get_option( 'juicenet_gdpr_email_sito' ); ?>" /></td>
				</tr>
		       	<tr valign="top">
		       		<td width="20%"><label>SHOW BANNER</label></td><td width="80%"><input name="juicenet_gdpr_show_banner" type="checkbox" id="show_banner" <?php if( get_option( 'juicenet_gdpr_show_banner' ) == "on") echo "checked"; ?> /> 
		       		If checked show banner on website.</td>
				</tr>
				<tr valign="top">
		       		<td width="20%"><label>COOKIE PAGE PERMALINK</label></td><td width="80%"><input name="juicenet_gdpr_cookie_page" type="text" id="cookie_page" value="<?php echo get_option( 'juicenet_gdpr_cookie_page' ); ?>" /></td>
				</tr>
				<tr valign="top">
		       		<td width="20%"><label>PRIVACY PAGE PERMALINK</label></td><td width="80%"><input name="juicenet_gdpr_privacy_page" type="text" id="privacy_page" value="<?php echo get_option( 'juicenet_gdpr_privacy_page' ); ?>" /></td>
				</tr>
			</tbody>
	    </table>
		<?php submit_button(); ?>    
	</form>
   
</div> 
<?php

if(strlen(get_option('juicenet_gdpr_nome_sito')) <=0 || strlen(get_option('juicenet_gdpr_titolare_sito')) <=0 || strlen(get_option('juicenet_gdpr_email_sito')) <=0 || strlen(get_option('juicenet_gdpr_cookie_page')) <=0  || strlen(get_option('juicenet_gdpr_privacy_page')) <=0 ) {
	echo "Please compile all field for show your page shortcode.";
} else {
	echo "Privacy policy page shortcode: [JGDPR_PRIVACY_POLICY]<br>";
	echo "Cookie policy page shortcode: [JGDPR_COOKIE_POLICY]<br>";
	echo "Remember to add an acceptance flag to your contact form for the consent to the processing of personal data.<br>";
}	
	
	
}
