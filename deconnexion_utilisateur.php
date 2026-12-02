<?php
require_once "config.php";

// Fermer uniquement la session utilisateur
unset(
    $_SESSION['utilisateur_id'],
    $_SESSION['utilisateur_nom'],
    $_SESSION['utilisateur_prenom'],
    $_SESSION['utilisateur_role'],
    $_SESSION['utilisateur_enseignant_id'],
    $_SESSION['utilisateur_actif']
);

session_regenerate_id(true);

header("Location: connexion.php");
exit();