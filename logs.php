<?php
// logs.php — Affichage de l'historique des actions
declare(strict_types=1);

require_once __DIR__ . '/config.php';
$pdo = getPDO();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit();
}

$logs = $pdo->query('SELECT * FROM logs_activite ORDER BY date_action DESC, id_log DESC')->fetchAll();

function h(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Journal d'activité</title>
    <style>
        body { font-family: Arial, sans-serif; background: #eaf0f6; padding: 20px; }
        .container { max-width: 1100px; margin: auto; background: white; padding: 20px; border-radius: 10px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        h2 { color: #17365d; text-align: center; }
        .top { display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 15px; }
        .top a { text-decoration: none; color: #17365d; font-weight: bold; }
        .badge { background: #e8eef7; color: #17365d; padding: 5px 10px; border-radius: 20px; font-size: 13px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 12px; border-bottom: 1px solid #ddd; text-align: left; vertical-align: top; }
        th { background: #17365d; color: white; }
        .action-AJOUT { color: green; font-weight: bold; }
        .action-MODIFICATION { color: orange; font-weight: bold; }
        .action-SUPPRESSION { color: red; font-weight: bold; }
        .empty { text-align: center; color: #888; }
    </style>
</head>
<body>
<div class="container">
    <h2>📋 Journal d'Activité (Audit)</h2>

    <div class="top">
        <a href="admin_dashboard.php">← Retour au tableau de bord</a>
        <span class="badge"><?= count($logs) ?> action(s) enregistrée(s)</span>
    </div>

    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Admin</th>
                <th>Action</th>
                <th>Table</th>
                <th>Détails</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($logs): ?>
                <?php foreach ($logs as $log): ?>
                    <?php
                        $horodatage = strtotime((string) $log['date_action']);
                        $dateLisible = $horodatage ? date('d/m/Y H:i:s', $horodatage) : (string) $log['date_action'];
                    ?>
                    <tr>
                        <td><?= h($dateLisible) ?></td>
                        <td><?= h($log['admin_nom']) ?></td>
                        <td class="action-<?= h($log['action']) ?>"><?= h($log['action']) ?></td>
                        <td><?= h($log['table_cible']) ?></td>
                        <td><?= h($log['details']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" class="empty">Aucune activité enregistrée pour le moment.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
</body>
</html>
