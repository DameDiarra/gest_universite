<?php
session_start();
require_once "config.php";

// Vérifier que l'administrateur est connecté
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

$nom_admin = $_SESSION['admin_nom'] ?? "Administrateur";
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord - Administration</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f0f2f5;
        }

        header {
            background: #17365d;
            color: white;
            padding: 22px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
        }

        header h2 {
            font-size: 22px;
        }

        .container {
            padding: 30px;
        }

        .welcome {
            margin-bottom: 25px;
            color: #17365d;
        }

        .menu {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
        }

        .card {
            background: white;
            padding: 30px 20px;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
            text-align: center;
            transition: 0.3s;
        }

        .card:hover {
            transform: translateY(-5px);
        }

        .card h3 {
            color: #17365d;
            margin-bottom: 12px;
        }

        .card p {
            color: #666;
            margin-bottom: 20px;
        }

        .card a {
            display: inline-block;
            background: #1769aa;
            color: white;
            text-decoration: none;
            padding: 11px 20px;
            border-radius: 5px;
        }

        .card a:hover {
            background: #104675;
        }

        .logout {
            background: #c0392b;
            color: white;
            text-decoration: none;
            padding: 10px 16px;
            border-radius: 5px;
        }

        footer {
            text-align: center;
            padding: 25px;
            color: #777;
        }
    </style>
</head>

<body>

<header>
    <h2>Gestion Universitaire</h2>
    <a href="deconnexion.php" class="logout">Déconnexion</a>
</header>

<div class="container">

    <div class="welcome">
        <h2>Bienvenue, <?php echo htmlspecialchars($nom_admin); ?> !</h2>
        <p>Espace d'administration de l'université.</p>
    </div>

    <div class="menu">

        <div class="card">
            <h3>Étudiants</h3>
            <p>Ajouter et gérer les étudiants.</p>
            <a href="etudiants.php">Accéder</a>
        </div>

        <div class="card">
            <h3>Enseignants</h3>
            <p>Ajouter et gérer les enseignants.</p>
            <a href="enseignants.php">Accéder</a>
        </div>

        <div class="card">
            <h3>Cours</h3>
            <p>Enregistrer et gérer les cours.</p>
            <a href="cours.php">Accéder</a>
        </div>

        <div class="card">
            <h3>Départements</h3>
            <p>Gérer les départements universitaires.</p>
            <a href="departements.php">Accéder</a>
        </div>

        <div class="card">
            <h3>Inscriptions</h3>
            <p>Gérer les inscriptions des étudiants.</p>
            <a href="inscriptions.php">Accéder</a>
        </div>


    </div>
</div>

<div class="card">
    <h3>utilisateurs</h3>
    <p>Créer et gérer les comptes des utilisateurs.</p>
    <a href="utilisateur.php">Accéder</a>

<div class="card">
    <h3>Journal d'Activité</h3>
    <p>Consulter l'historique des actions.</p>
    <a href="logs.php">Accéder</a>
</div>
</div>

</div>
<footer>
    Gestion Universitaire - Espace Administrateur
</footer>

</body>
</html>