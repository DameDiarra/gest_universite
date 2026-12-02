<?php
// connexion.php — Création du compte administrateur de démonstration (idempotent)
declare(strict_types=1);

require_once __DIR__ . '/config.php';

$pdo = getPDO();

$nom = 'Administrateur';
$email = 'admin@universite.com';
$mot_de_passe_clair = 'Admin12345';

$stmt = $pdo->prepare('SELECT id FROM administrateurs WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
$existe = $stmt->fetch();

if ($existe) {
    echo 'Le compte administrateur existe déjà : ' . htmlspecialchars($email, ENT_QUOTES, 'UTF-8');
    exit();
}

$sql = 'INSERT INTO administrateurs (nom, email, mot_de_passe) VALUES (:nom, :email, :mot_de_passe)';

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':nom'          => $nom,
        ':email'        => $email,
        ':mot_de_passe' => password_hash($mot_de_passe_clair, PASSWORD_DEFAULT),
    ]);

    echo 'Administrateur créé avec succès !';
} catch (PDOException $e) {
    echo 'Erreur : impossible de créer cet administrateur.';
}
