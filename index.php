<?php
// index.php — Point d'entrée de l'application
if (!empty($_SERVER['HTTPS']) && ('on' === $_SERVER['HTTPS'])) {
    $uri = 'https://';
} else {
    $uri = 'http://';
}

$uri .= $_SERVER['HTTP_HOST'] ?? 'localhost';
$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');

header('Location: ' . $uri . $base . '/admin_login.php');
exit();
?>
Something is wrong with the XAMPP installation :-(
