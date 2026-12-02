<?php
require_once __DIR__ . '/config.php';

echo "<h2>Test de connexion à la base de données</h2>";

try {
    $pdo = getPDO();
    echo "✅ Connexion PDO réussie.<br><br>";

    // On demande TOUS les utilisateurs pour voir ce qu'il y a dedans
    $stmt = $pdo->prepare("SELECT * FROM administrateurs");
    $stmt->execute();
    $users = $stmt->fetchAll();

    if ($users) {
        echo "✅ Il y a " . count($users) . " utilisateur(s) dans la base :<br><br>";
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ID</th><th>Nom</th><th>Email</th><th>Mot de passe</th></tr>";
        foreach ($users as $u) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($u['id']) . "</td>";
            echo "<td>" . htmlspecialchars($u['nom']) . "</td>";
            // On affiche l'email entouré de crochets pour voir les espaces invisibles
            echo "<td>[" . htmlspecialchars($u['email']) . "]</td>"; 
            echo "<td>" . htmlspecialchars($u['mot_de_passe']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "❌ ERREUR : La table 'administrateurs' est complètement vide.<br>";
    }

} catch (PDOException $e) {
    echo "❌ ERREUR DE CONNEXION : " . $e->getMessage();
}
?>