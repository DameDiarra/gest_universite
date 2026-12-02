<?php
// deconnexion_utilisateur.php — Déconnexion de l'espace utilisateur
declare(strict_types=1);

require_once __DIR__ . '/authentification.php';

$auth = new Authentification();
$auth->logout();

header('Location: conexionuse.php');
exit();
