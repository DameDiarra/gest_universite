<?php
require_once "config.php";

$nom = "Administrateur";
$email = "admin@universite.com";

$mot_de_passe = password_hash("Admin12345", PASSWORD_DEFAULT);

$sql = "INSERT INTO administrateurs (nom, email, mot_de_passe) 
        VALUES (:nom, :email, :mot_de_passe)";

try {
    
    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':nom' => $nom,
        ':email' => $email,
        ':mot_de_passe' => $mot_de_passe
    ]);

    echo "Administrateur créé avec succès !";

} catch (PDOException $e) {
    // Gestion de l'erreur (ex: si l'email existe déjà grâce à la contrainte UNIQUE)
    echo "Erreur : Impossible de créer cet administrateur. Vérifiez si l'email existe déjà.";
}
?>