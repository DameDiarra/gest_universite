<?php
// test.php — Diagnostic de la base de données (sans exposer les mots de passe)
declare(strict_types=1);

require_once __DIR__ . '/config.php';

echo '<h2>Test de connexion à la base de données</h2>';

try {
    $pdo = getPDO();
    echo '✅ Connexion PDO réussie.<br><br>';

    $tables = ['administrateurs', 'utilisateurs', 'departements', 'enseignants', 'etudiants', 'cours', 'inscriptions', 'logs_activite'];

    echo '<table border="1" cellpadding="6" style="border-collapse:collapse">';
    echo '<tr><th>Table</th><th>Nombre de lignes</th></tr>';

    foreach ($tables as $table) {
        $count = (int) $pdo->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
        echo '<tr><td>' . htmlspecialchars($table) . '</td><td>' . $count . '</td></tr>';
    }

    echo '</table><br>';

    $admins = $pdo->query('SELECT id, nom, email FROM administrateurs ORDER BY id')->fetchAll();

    if ($admins) {
        echo '✅ ' . count($admins) . ' administrateur(s) :<br><br>';
        echo '<table border="1" cellpadding="6" style="border-collapse:collapse">';
        echo '<tr><th>ID</th><th>Nom</th><th>Email</th></tr>';

        foreach ($admins as $admin) {
            echo '<tr>';
            echo '<td>' . htmlspecialchars((string) $admin['id']) . '</td>';
            echo '<td>' . htmlspecialchars((string) $admin['nom']) . '</td>';
            echo '<td>' . htmlspecialchars((string) $admin['email']) . '</td>';
            echo '</tr>';
        }

        echo '</table>';
    } else {
        echo '❌ La table « administrateurs » est vide.';
    }
} catch (PDOException $e) {
    echo '❌ ERREUR DE CONNEXION : ' . htmlspecialchars($e->getMessage());
}
