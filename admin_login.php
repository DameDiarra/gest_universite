<?php
// 1. On inclut la connexion à la base
require_once __DIR__ . '/config.php';
$pdo = getPDO();

// 2. On démarre la session (CRUCIAL pour que la connexion fonctionne)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 3. Si l'admin est déjà connecté, on le redirige directement
if (!empty($_SESSION['admin_id'])) {
    header("Location: admin_dashboard.php");
    exit();
}

$erreur = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $mot_de_passe = $_POST["mot_de_passe"] ?? "";

    if ($email === "" || $mot_de_passe === "") {
        $erreur = "Veuillez remplir tous les champs.";
    } else {
        $sql = "SELECT id, nom, email, mot_de_passe
                FROM administrateurs
                WHERE email = :email
                LIMIT 1";

        $stmt = $pdo->prepare($sql);
        $stmt->execute(['email' => $email]);
        $admin = $stmt->fetch();

        if ($admin) {
            session_regenerate_id(true);

            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_nom'] = $admin['nom'];
            $_SESSION['admin_email'] = $admin['email'];

            header("Location: admin_dashboard.php");
            exit();

        } else {
            $erreur = "Email ou mot de passe incorrect.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion Administrateur</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: Arial, sans-serif;
            background: #eaf0f6;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
        }
        .login-container {
            background: white;
            width: 400px;
            max-width: 95%;
            padding: 35px;
            border-radius: 12px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.12);
        }
        h2 { text-align: center; color: #17365d; margin-bottom: 10px; }
        .description { text-align: center; color: #777; margin-bottom: 25px; }
        label { display: block; margin-bottom: 8px; font-weight: bold; }
        input {
            width: 100%;
            padding: 13px;
            margin-bottom: 20px;
            border: 1px solid #ccc;
            border-radius: 6px;
        }
        button {
            width: 100%;
            padding: 14px;
            background: #17365d;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
        }
        button:hover { background: #24558c; }
        .erreur {
            color: #721c24;
            background: #f8d7da;
            padding: 12px;
            margin-bottom: 15px;
            border-radius: 5px;
            text-align: center;
        }
    </style>
</head>
<body>

<div class="login-container">
    <h2>Connexion Administrateur</h2>
    <p class="description">Gestion universitaire</p>

    <?php if ($erreur !== ""): ?>
        <div class="erreur">
            <?= htmlspecialchars($erreur) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <label for="email">Adresse email</label>
        <input type="email" id="email" name="email" placeholder="Entrez votre email" required>

        <label for="mot_de_passe">Mot de passe</label>
        <input type="password" id="mot_de_passe" name="mot_de_passe" placeholder="Entrez votre mot de passe" required>

        <button type="submit">Se connecter</button>
    </form>
</div>

</body>
</html>