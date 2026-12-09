<?php

function smfr_tournament_activation() {
    global $wpdb;
    // create table !
    $sql[] = "CREATE TABLE IF NOT EXISTS ".SMFR_TOURNAMENT_DB_PREFIX."tournament (
              id INT NOT NULL AUTO_INCREMENT ,
              name VARCHAR(100) NULL DEFAULT NULL,
              description TEXT NULL DEFAULT NULL,
              size INT NULL DEFAULT NULL,
              nb_player INT NULL DEFAULT NULL,
              nb_remplacant INT NULL DEFAULT NULL,
              date TIMESTAMP NULL DEFAULT '0000-00-00 00:00:00',
              time_check VARCHAR(5) NULL DEFAULT '00:00',
              time_check_end VARCHAR(5) NULL DEFAULT '00:00',
              time_start VARCHAR(5) NULL DEFAULT '00:00',
              url_reglement TEXT NULL DEFAULT NULL,
              url_bracket TEXT NULL DEFAULT NULL,
              updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
              created_at TIMESTAMP NULL DEFAULT '0000-00-00 00:00:00',
              status TINYINT(4) NULL DEFAULT '2',
              PRIMARY KEY (id))
            ENGINE = InnoDB;";

    $sql[] = "CREATE TABLE IF NOT EXISTS ".SMFR_TOURNAMENT_DB_PREFIX."player (
              id INT NOT NULL AUTO_INCREMENT,
              id_team INT NOT NULL,
              name VARCHAR(45) NULL DEFAULT NULL,
			  support_id VARCHAR(45) NULL DEFAULT NULL,
              tracker_url TEXT NULL DEFAULT NULL,
              titulaire INT NOT NULL,
              updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
              created_at TIMESTAMP NULL DEFAULT '0000-00-00 00:00:00',
              status TINYINT(4) NULL DEFAULT '2',
              PRIMARY KEY (id))
            ENGINE = InnoDB";


    $sql[] = "CREATE TABLE IF NOT EXISTS ".SMFR_TOURNAMENT_DB_PREFIX."team (
  id INT NOT NULL AUTO_INCREMENT,
  id_tournament INT NOT NULL,
  name VARCHAR(45) NULL DEFAULT NULL,
  support_id VARCHAR(45) NULL DEFAULT NULL,
  tracker_url TEXT NULL DEFAULT NULL,
  pass text NULL DEFAULT NULL,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_at TIMESTAMP NULL DEFAULT '0000-00-00 00:00:00',
  status TINYINT(4) NULL DEFAULT '2',
  PRIMARY KEY (id))
ENGINE = InnoDB;";

// execute query !
    foreach($sql as $key => $query){
        $wpdb->query($query);
    }

    smfr_tournament_upgrade_db();
}

/*
 * Mise a jour de la base sur un site deja installe.
 * Ajoute la colonne tracker_url (lien Tracker.gg du joueur, visible uniquement par les admins)
 * qui remplace support_id. En 1vs1 la team est le joueur : son lien est sur la ligne team.
 * Les anciens support_id restent en base mais ne sont plus utilises.
 */
function smfr_tournament_upgrade_db() {
    global $wpdb;
    if (get_option('smfr_tournament_db_version') === SMFR_TOURNAMENT_DB_VERSION) {
        return;
    }
    foreach (array('player', 'team') as $table) {
        $table_name = SMFR_TOURNAMENT_DB_PREFIX.$table;
        $column = $wpdb->get_results("SHOW COLUMNS FROM ".$table_name." LIKE 'tracker_url'");
        if (empty($column)) {
            $wpdb->query("ALTER TABLE ".$table_name." ADD tracker_url TEXT NULL DEFAULT NULL AFTER name");
        }
    }
    update_option('smfr_tournament_db_version', SMFR_TOURNAMENT_DB_VERSION);
}