<?php
// config.php
declare(strict_types=1);

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'gest_universite');
define('DB_USER', 'root');
define('DB_PASS', ''); // Laisse vide sous XAMPP
define('DB_CHARSET', 'utf8mb4');

function getPDO(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            error_log('DB error: ' . $e->getMessage());
            die('Erreur de connexion à la base de données.');
        }
    }
    return $pdo;
}

/**
 * Enregistre une action dans la table logs_activite
 */
function enregistrerLog(PDO $pdo, string $action, string $table, string $details): void
{
    // On vérifie que l'admin est connecté
    if (!isset($_SESSION['admin_id'])) {
        return;
    }

    $sql = "INSERT INTO logs_activite (admin_id, admin_nom, action, table_cible, details) 
            VALUES (:admin_id, :admin_nom, :action, :table, :details)";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':admin_id'  => $_SESSION['admin_id'],
        ':admin_nom' => $_SESSION['admin_nom'] ?? 'Inconnu',
        ':action'    => $action,
        ':table'     => $table,
        ':details'   => $details,
    ]);
}