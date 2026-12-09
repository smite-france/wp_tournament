<?php
/*
Plugin Name: Smite france tournament
Plugin URI:
Description:
Version: 0.5
Author: Tilican
Modification author: FenixReborn

Copyright 2015 Tilican
Copyright 2016 FenixReborn

*/

define( 'SMFR_TOURNAMENT_URL', plugin_dir_url ( __FILE__ ) );
define( 'SMFR_TOURNAMENT_URI', plugin_dir_path( __FILE__ ) );
define( 'SMFR_TOURNAMENT_VERSION', '0.5' );
define( 'SMFR_TOURNAMENT_NAME', 'Smite France gestionnaire de tournoi' );
define( 'SMFR_TOURNAMENT_DB_PREFIX' , "smfr_tournament_");
define( 'SMFR_TOURNAMENT_DB_VERSION' , '0.5' );



smfr_tournament_load();

// CREATE HOOK !
register_activation_hook(__FILE__, 'smfr_tournament_activation');
register_deactivation_hook(__FILE__, 'smfr_tournament_deactivation');

function smfr_tournament_load(){
	
	// Ajouter un rôle
	add_role('organisator', 'Organisateur', array(
		'read' => true, // true : aurtorise la lecture des page et article 
		'edit_posts' => false, // false : Interdit d'ajouter des articles ou des pages 
		'delete_posts' => false, // false : Interdit de supprimer des articles ou des pages
	));
	$role = get_role('organisator');
	$role->add_cap('smfr_tournament');
	
	$role = get_role('administrator');
	$role->add_cap('smfr_tournament');
	
	if (is_admin()) {
		// add admin script
		include_once(SMFR_TOURNAMENT_URI.'admin/smfr_tournament_admin.php');
	} else {
		//add front script !
		include_once(SMFR_TOURNAMENT_URI.'front/smfr_tournament_front.php');
	}
	
	// include functions activation / deactivation
	include_once(SMFR_TOURNAMENT_URI.'install/activation.php');
	include_once(SMFR_TOURNAMENT_URI.'install/deactivation.php');

	// ajoute les nouvelles colonnes sur un site deja installe (une seule fois)
	smfr_tournament_upgrade_db();
}

/*
 * Lien Tracker.gg des joueurs.
 * Il est demande a l'inscription mais n'est JAMAIS affiche sur le site public :
 * seules les pages d'admin du plugin (capacite smfr_tournament) l'affichent.
 */
function smfr_tournament_is_tracker_url($url){
	$url = trim(html_entity_decode((string) $url, ENT_QUOTES));
	return strlen($url) <= 255 && preg_match('#^https?://(www\.)?tracker\.gg/\S+$#i', $url) === 1;
}

function smfr_tournament_clean_tracker_url($url){
	return trim(html_entity_decode((string) $url, ENT_QUOTES));
}

// affichage admin : pseudo + lien cliquable vers le profil Tracker.gg
function smfr_tournament_tracker_link($url){
	$url = smfr_tournament_clean_tracker_url($url);
	if($url === ''){
		return "<em style='color:#999;'>(pas de lien Tracker.gg)</em>";
	}
	return "<a href='".esc_url($url)."' target='_blank' rel='noopener noreferrer'>Tracker.gg</a>";
}

?>