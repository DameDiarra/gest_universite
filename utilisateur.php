<?php
// utilisateur.php — Gestion des comptes utilisateurs (CRUD complet)
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit();
}

require_once __DIR__ . '/config.php';
$pdo = getPDO();

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$roles = ['admin', 'enseignant', 'etudiant'];
$message = '';
$messageType = 'success';

$edition = ['id' => '', 'nom' => '', 'email' => '', 'role' => 'etudiant'];

// Sélection pour modification
if (isset($_GET['edit']) && ctype_digit((string) $_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT id, nom, email, role FROM utilisateurs WHERE id = ?');
    $stmt->execute([$_GET['edit']]);

    if ($row = $stmt->fetch()) {
        $edition = $row;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfOk = isset($_SESSION['csrf'], $_POST['csrf'])
        && is_string($_POST['csrf'])
        && hash_equals($_SESSION['csrf'], $_POST['csrf']);

    if (!$csrfOk) {
        $message = 'Session expirée. Rechargez la page.';
        $messageType = 'error';
    } else {
        $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
        $id     = is_string($_POST['id'] ?? null) ? trim($_POST['id']) : '';
        $nom    = is_string($_POST['nom'] ?? null) ? trim($_POST['nom']) : '';
        $email  = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
        $role   = is_string($_POST['role'] ?? null) ? $_POST['role'] : '';

        if ($action === 'save' || $action === 'update') {
            $erreurs = [];

            if ($nom === '') {
                $erreurs[] = 'Le nom est obligatoire.';
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $erreurs[] = 'L’adresse email n’est pas valide.';
            }
            if (!in_array($role, $roles, true)) {
                $erreurs[] = 'Le rôle sélectionné n’est pas valide.';
            }
            if ($action === 'update' && !ctype_digit($id)) {
                $erreurs[] = 'Sélectionnez d’abord un utilisateur à modifier.';
            }

            if ($erreurs) {
                $message = implode(' ', $erreurs);
                $messageType = 'error';
                $edition = ['id' => $id, 'nom' => $nom, 'email' => $email, 'role' => $role];
            } else {
                try {
                    if ($action === 'save') {
                        $stmt = $pdo->prepare('INSERT INTO utilisateurs (nom, email, role) VALUES (?, ?, ?)');
                        $stmt->execute([$nom, $email, $role]);
                        $message = 'Utilisateur ajouté avec succès.';
                    } else {
                        $stmt = $pdo->prepare('UPDATE utilisateurs SET nom = ?, email = ?, role = ? WHERE id = ?');
                        $stmt->execute([$nom, $email, $role, $id]);
                        $message = 'Utilisateur modifié avec succès.';
                    }

                    $edition = ['id' => '', 'nom' => '', 'email' => '', 'role' => 'etudiant'];
                } catch (PDOException $e) {
                    $code = $e->errorInfo[1] ?? 0;

                    if ($code === 1062) {
                        $message = 'Cet email est déjà utilisé par un autre compte.';
                    } else {
                        $message = 'Erreur lors de l’enregistrement.';
                    }

                    $messageType = 'error';
                    $edition = ['id' => $id, 'nom' => $nom, 'email' => $email, 'role' => $role];
                }
            }
        }

        if ($action === 'delete') {
            if (!ctype_digit($id)) {
                $message = 'Sélectionnez un utilisateur à supprimer.';
                $messageType = 'error';
            } else {
                try {
                    $stmt = $pdo->prepare('DELETE FROM utilisateurs WHERE id = ?');
                    $stmt->execute([$id]);

                    $message = 'Utilisateur supprimé avec succès.';
                    $edition = ['id' => '', 'nom' => '', 'email' => '', 'role' => 'etudiant'];
                } catch (PDOException $e) {
                    $message = 'Impossible de supprimer cet utilisateur.';
                    $messageType = 'error';
                }
            }
        }
    }
}

$users = $pdo->query('SELECT id, nom, email, role FROM utilisateurs ORDER BY nom ASC')->fetchAll();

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
    <title>Gestion des Utilisateurs - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f4f6f9; }
        .navbar-custom { background-color: #343a40; }
        .card { border: none; }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-custom mb-4">
        <div class="container">
            <a class="navbar-brand text-white" href="admin_dashboard.php">← Retour au Tableau de Bord</a>
        </div>
    </nav>

    <div class="container">

        <?php if ($message !== ''): ?>
            <div class="alert <?= $messageType === 'error' ? 'alert-danger' : 'alert-success' ?>">
                <?= h($message) ?>
            </div>
        <?php endif; ?>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Gestion des Utilisateurs</h2>
            <span class="badge bg-secondary"><?= count($users) ?> compte(s)</span>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white">
                <strong><?= $edition['id'] !== '' ? 'Modifier un utilisateur' : 'Ajouter un utilisateur' ?></strong>
            </div>
            <div class="card-body">
                <form method="POST" class="row g-3">
                    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                    <input type="hidden" name="id" value="<?= h($edition['id']) ?>">

                    <div class="col-md-4">
                        <label class="form-label" for="nom">Nom complet</label>
                        <input class="form-control" id="nom" type="text" name="nom"
                               value="<?= h($edition['nom']) ?>" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label" for="email">Email</label>
                        <input class="form-control" id="email" type="email" name="email"
                               value="<?= h($edition['email']) ?>" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label" for="role">Rôle</label>
                        <select class="form-select" id="role" name="role" required>
                            <?php foreach ($roles as $role): ?>
                                <option value="<?= h($role) ?>"
                                    <?= $edition['role'] === $role ? 'selected' : '' ?>>
                                    <?= h(ucfirst($role)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12 d-flex gap-2">
                        <?php if ($edition['id'] !== ''): ?>
                            <button class="btn btn-primary" type="submit" name="action" value="update">Modifier</button>
                            <a class="btn btn-outline-secondary" href="utilisateur.php">Annuler</a>
                        <?php else: ?>
                            <button class="btn btn-success" type="submit" name="action" value="save">Ajouter</button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-body">
                <table class="table table-striped table-hover align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Nom</th>
                            <th>Email</th>
                            <th>Rôle</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$users): ?>
                            <tr>
                                <td colspan="5" class="text-center">Aucun utilisateur trouvé.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?= h($user['id']) ?></td>
                                    <td><?= h($user['nom']) ?></td>
                                    <td><?= h($user['email']) ?></td>
                                    <td>
                                        <span class="badge bg-info text-dark"><?= h($user['role']) ?></span>
                                    </td>
                                    <td class="d-flex gap-2">
                                        <a href="utilisateur.php?edit=<?= h($user['id']) ?>"
                                           class="btn btn-sm btn-warning">Modifier</a>

                                        <form method="POST" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur ?');">
                                            <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                                            <input type="hidden" name="id" value="<?= h($user['id']) ?>">
                                            <button class="btn btn-sm btn-danger" type="submit" name="action" value="delete">
                                                Supprimer
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</body>
</html>
