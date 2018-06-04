<?php
	
/**
 * @package JuiceNet GDPR
 */
/*
Plugin Name: JuiceNet GDPR
Plugin URI: https://www.juicenet.it/contatti/
Description: GDPR Plugin, Limited service are available: Direct Email Marketing (DEM), Google Analytics, MailChimp, Mailing list o newsletter, Contact module,  Button +1 and social widget of Google+, social widget of Linkedin, social widget of Stumbleupon, social widget of Facebook, social widget of Pinterest, Widget Google Maps, Widget Video YouTube. Don't block cookies.
Author: Fabiano Capobianchi
Version: 1.0.1
Author URI: https://www.juicenet.it/
License: GPLv2 or later
Text Domain: juicenet-gdpr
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

Copyright 2005-2018 Fabiano Capobianchi.
*/



if(!function_exists('add_action')){ exit; }

/* DEFINISCO URL E PATH */
define( 'JUICENET_GDPR_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'JUICENET_GDPR_PLUGIN_URL', plugins_url( '/', __FILE__ ) );

/* INCLUDO TUTTI I FILE */
include_once(JUICENET_GDPR_PLUGIN_DIR.'/include/check-plugin.php'); //OK
include_once(JUICENET_GDPR_PLUGIN_DIR.'/include/database.php'); //OK
include_once(JUICENET_GDPR_PLUGIN_DIR.'/include/adminpage.php'); //OK
include_once(JUICENET_GDPR_PLUGIN_DIR.'/include/extra-field.php'); //OK
include_once(JUICENET_GDPR_PLUGIN_DIR.'/include/shortcode.php'); //OK
include_once(JUICENET_GDPR_PLUGIN_DIR.'/include/autocomplete.php');
include_once(JUICENET_GDPR_PLUGIN_DIR.'/include/modal-view.php');
include_once(JUICENET_GDPR_PLUGIN_DIR.'/include/widgets.php');

/* REGISTRA GLI SCRIPT JS ED I CSS PER IL FRONTEND */
add_action( 'wp_enqueue_scripts', 'juicenet_gdpr_script' );
function juicenet_gdpr_script() {
	
	wp_enqueue_script( 'jquery' );
    wp_register_script( 'juicenet-gdpr-script', JUICENET_GDPR_PLUGIN_URL.'js/gdpr.js', array( 'jquery' ) );
    wp_enqueue_script( 'juicenet-gdpr-script' );
	wp_register_style( 'juicenet-gdpr-style',  JUICENET_GDPR_PLUGIN_URL.'style.css');
	wp_enqueue_style( 'juicenet-gdpr-style' );
			
}

