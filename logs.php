<?php
// logs.php - Affichage de l'historique des actions
require_once __DIR__ . '/config.php';
$pdo = getPDO();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

// Récupérer tous les logs, du plus récent au plus ancien
$stmt = $pdo->query("SELECT * FROM logs_activite ORDER BY date_action DESC");
$logs = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Journal d'activité</title>
    <style>
        body { font-family: Arial, sans-serif; background: #eaf0f6; padding: 20px; }
        .container { max-width: 1000px; margin: auto; background: white; padding: 20px; border-radius: 10px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        h2 { color: #17365d; text-align: center; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 12px; border-bottom: 1px solid #ddd; text-align: left; }
        th { background: #17365d; color: white; }
        .action-AJOUT { color: green; font-weight: bold; }
        .action-MODIFICATION { color: orange; font-weight: bold; }
        .action-SUPPRESSION { color: red; font-weight: bold; }
    </style>
</head>
<body>
<div class="container">
    <h2>📋 Journal d'Activité (Audit)</h2>
    <a href="admin_dashboard.php" style="display:inline-block; margin-bottom:15px; text-decoration:none; color:#17365d; font-weight:bold;">← Retour au tableau de bord</a>
    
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
            <?php if (count($logs) > 0): ?>
                <?php foreach ($logs as $log): ?>
                    <tr>
                        <td><?= htmlspecialchars($log['date_action']) ?></td>
                        <td><?= htmlspecialchars($log['admin_nom']) ?></td>
                        <td class="action-<?= htmlspecialchars($log['action']) ?>">
                            <?= htmlspecialchars($log['action']) ?>
                        </td>
                        <td><?= htmlspecialchars($log['table_cible']) ?></td>
                        <td><?= htmlspecialchars($log['details']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" style="text-align:center;">Aucune activité enregistrée pour le moment.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
</body>
</html>