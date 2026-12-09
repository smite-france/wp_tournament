<?php

// initialize
$a_rules = array();
// on reconstruit l'array de rules !
$a_rules['team'] = "required|max_len,50";
$a_rules['reglement'] = "required|contains,on";
$a_rules['test'] = "exact_len,0";
if($a_tournament_spec['nb_player'] > 1 ){
    for($i=1;$i <= $a_tournament_spec['nb_player'] ; $i++){
        $a_rules['player_'.$i] = "required|max_len,50";
        $a_rules['ramplacant_'.$i] = "max_len,50";
        $a_rules['tracker_player_'.$i] = "required|max_len,255";
    }
    for($i=1;$i <= $a_tournament_spec['nb_remplacant'] ; $i++){
        $a_rules['tracker_ramplacant_'.$i] = "max_len,255";
    }
}else{
    // 1vs1 : le lien Tracker.gg est stocke sur le joueur (ligne player creee a l'inscription)
    $a_rules['tracker_player_1'] = "required|max_len,255";
}


// initialize
$a_filter = array();
// on reconstruit l'array de filtre !
if($a_tournament_spec['nb_player'] > 1 ) {
    $a_filter['team'] = "trim|sanitize_string";
    for ($i = 1; $i <= $a_tournament_spec['nb_player']; $i++) {
        $a_filter['player_'.$i] = "trim|sanitize_string";
        $a_filter['ramplacant_'.$i] = "trim|sanitize_string";
        $a_filter['tracker_player_'.$i] = "trim";
    }
    for ($i = 1; $i <= $a_tournament_spec['nb_remplacant']; $i++) {
        $a_filter['tracker_ramplacant_'.$i] = "trim";
    }
}else{
    $a_filter['tracker_player_1'] = "trim";
}

$gump = new GUMP();
$_POST = $gump->sanitize($_POST); // You don't have to sanitize, but it's safest to do so.
$gump->validation_rules($a_rules);
$gump->filter_rules($a_filter);
$validated_data = $gump->run($_POST);

if($validated_data === false) {
    $a_error = $gump->errors();
} else {
    // verification des liens Tracker.gg (doivent pointer vers tracker.gg)
    $a_tracker_fields = array();
    if ($a_tournament_spec['nb_player'] > 1) {
        for ($i = 1; $i <= $a_tournament_spec['nb_player']; $i++) {
            $a_tracker_fields[] = 'tracker_player_'.$i;
        }
        for ($i = 1; $i <= $a_tournament_spec['nb_remplacant']; $i++) {
            $a_tracker_fields[] = 'tracker_ramplacant_'.$i;
            // un remplacant renseigne doit avoir son lien Tracker.gg
            if (!empty($validated_data['ramplacant_'.$i]) && empty($validated_data['tracker_ramplacant_'.$i])) {
                $a_error[] = array('field' => 'tracker_ramplacant_'.$i, 'rule' => 'tracker');
            }
        }
    } else {
        $a_tracker_fields[] = 'tracker_player_1';
    }
    foreach ($a_tracker_fields as $tracker_field) {
        if (!empty($validated_data[$tracker_field]) && !smfr_tournament_is_tracker_url($validated_data[$tracker_field])) {
            $a_error[] = array('field' => $tracker_field, 'rule' => 'tracker');
        }
    }
}

if($validated_data !== false && empty($a_error)) {

    // on enregistre tout !
    // enregistrement de la team !
    $a_name_team = array(
        0 => 'name',
        1 => 'id_tournament',
        2 => 'status',
    );

    $a_value_team = array(
        0 => $validated_data['team'],
        1 => $id_tournament,
        2 => '1',
    );
    $id_team = add_team_spec($a_name_team, $a_value_team);
    // on regarde le nb de player si > 1 on foreach pour tout enregistrer !
    if ($a_tournament_spec['nb_player'] > 1) {
        // enregistrement de PLAYER mode titulaires !
        for ($i = 1; $i <= $a_tournament_spec['nb_player']; $i++) {
            if (array_key_exists('player_'.$i, $validated_data)) {
                if (!empty($validated_data['player_'.$i])) {// théoriquement inutile ce if !
                    // on enregistre le player avec l'id team !
                    $a_name = array(
                        0 => 'name',
                        1 => 'id_team',
                        2 => 'titulaire',
                        3 => 'tracker_url',
                    );

                    $a_value = array(
                        0 => $validated_data['player_'.$i],
                        1 => $id_team,
                        2 => 1,
                        3 => smfr_tournament_clean_tracker_url($validated_data['tracker_player_'.$i]),
                    );
                    add_player_spec($a_name, $a_value);
                }
            }
        }
        // enregistrement de player en mode remplacant !
        for ($i = 1; $i <= $a_tournament_spec['nb_remplacant']; $i++) {
            if (array_key_exists('ramplacant_'.$i, $validated_data)) {
                if (!empty($validated_data['ramplacant_'.$i])) {
                    $a_name = array(
                        0 => 'name',
                        1 => 'id_team',
                        2 => 'titulaire',
                        3 => 'tracker_url',
                    );

                    $a_value = array(
                        0 => $validated_data['ramplacant_'.$i],
                        1 => $id_team,
                        2 => 0,
                        3 => isset($validated_data['tracker_ramplacant_'.$i]) ? smfr_tournament_clean_tracker_url($validated_data['tracker_ramplacant_'.$i]) : '',
                    );
                    add_player_spec($a_name, $a_value);
                }
            }
        }
    } else {
        // 1vs1 : le joueur est enregistre comme player pour porter son lien Tracker.gg
        $a_name = array(
            0 => 'name',
            1 => 'id_team',
            2 => 'titulaire',
            3 => 'tracker_url',
        );

        $a_value = array(
            0 => $validated_data['team'],
            1 => $id_team,
            2 => 1,
            3 => smfr_tournament_clean_tracker_url($validated_data['tracker_player_1']),
        );
        add_player_spec($a_name, $a_value);
    }
    // alert
    // redirection !
    $current_url = explode("?", $_SERVER['REQUEST_URI']);
    ?>
    <script type="text/javascript">
        alert('Votre inscription a été enregistré , mais doit être validée par nos administrateurs');
        document.location.href = 'http://<?php echo $_SERVER["HTTP_HOST"] . $current_url[0]; ?>';
    </script>
<?php
}