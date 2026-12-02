<?php
// Espace_utilisateur.php — Espace réservé après connexion
declare(strict_types=1);

require_once __DIR__ . '/Authentification.php';

$auth = new Authentification();
$auth->requireLogin();

$pdo  = getPDO();
$user = $auth->currentUser();

// Statistiques rapides
$stats = [
    'etudiants'    => (int)$pdo->query('SELECT COUNT(*) FROM etudiants')->fetchColumn(),
    'enseignants'  => (int)$pdo->query('SELECT COUNT(*) FROM enseignants')->fetchColumn(),
    'cours'        => (int)$pdo->query('SELECT COUNT(*) FROM cours')->fetchColumn(),
    'inscriptions' => (int)$pdo->query('SELECT COUNT(*) FROM inscriptions')->fetchColumn(),
];

// Dernières inscriptions
$dernieres = $pdo->query(
    'SELECT i.id_inscription, i.date_inscription, i.note,
            e.nom_etudiants, e.prenom_etudiants, c.nom_cours
     FROM inscriptions i
     JOIN etudiants e ON e.id_etudiants = i.id_etudiant
     JOIN cours c     ON c.id_cours     = i.id_cours
     ORDER BY i.date_inscription DESC
     LIMIT 5'
)->fetchAll();

// Moyennes générales
$moyennes = $pdo->query(
    'SELECT e.id_etudiants, e.nom_etudiants, e.prenom_etudiants,
            ROUND(SUM(i.note * c.coefficient) / SUM(c.coefficient), 2) AS moyenne
     FROM etudiants e
     JOIN inscriptions i ON i.id_etudiant = e.id_etudiants
     JOIN cours c        ON c.id_cours     = i.id_cours
     WHERE i.note IS NOT NULL
     GROUP BY e.id_etudiants
     ORDER BY moyenne DESC
     LIMIT 5'
)->fetchAll();

// Message flash
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Espace utilisateur — Gestion Université</title>
  <style>
    * { box-sizing: border-box; }
    body { margin: 0; font-family: system-ui, sans-serif; background: #f0f2f5; color: #222; }
    header {
      background: #1a1a2e; color: #fff;
      padding: 1rem 2rem;
      display: flex; justify-content: space-between; align-items: center;
    }
    header h1 { margin: 0; font-size: 1.1rem; }
    header .who { font-size: .9rem; opacity: .85; }
    header a.logout {
      color: #fff; background: #e53935;
      padding: .4rem .8rem; border-radius: 5px;
      text-decoration: none; font-size: .85rem;
    }
    main { max-width: 1100px; margin: 2rem auto; padding: 0 1rem; }
    .cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; }
    .card {
      background: #fff; padding: 1.2rem;
      border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,.05);
    }
    .card .num { font-size: 2rem; font-weight: 700; color: #4a6cf7; }
    .card .lbl { font-size: .85rem; color: #666; }
    .grid2 { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-top: 2rem; }
    @media (max-width: 700px) { .grid2 { grid-template-columns: 1fr; } }
    section { background: #fff; padding: 1.2rem; border-radius: 10px;
              box-shadow: 0 2px 10px rgba(0,0,0,.05); }
    section h2 { margin-top: 0; font-size: 1rem; color: #333; }
    table { border-collapse: collapse; width: 100%; font-size: .9rem; }
    th, td { padding: .5rem .4rem; border-bottom: 1px solid #eee; text-align: left; }
    th { color: #555; font-weight: 600; }
    nav.actions { margin-top: 2rem; display: flex; gap: .6rem; flex-wrap: wrap; }
    nav.actions a {
      background: #4a6cf7; color: #fff; padding: .6rem 1rem;
      border-radius: 6px; text-decoration: none; font-size: .9rem;
    }
    nav.actions a:hover { background: #3b57c4; }
    .flash { background: #e8f5e9; color: #2e7d32; padding: .7rem 1rem;
             border-radius: 6px; margin-bottom: 1rem; font-size: .9rem; }
  </style>
</head>
<body>

<header>
  <h1>🎓 gest_universite</h1>
  <div>
    <span class="who">Connecté : <?= h($user['nom'] ?? '') ?> (<?= h($user['email'] ?? '') ?>)</span>
    &nbsp;|&nbsp;
    <a class="logout" href="logout.php">Déconnexion</a>
  </div>
</header>

<main>

  <?php if ($flash): ?>
    <div class="flash"><?= h($flash) ?></div>
  <?php endif; ?>

  <h2 style="margin:0 0 1rem;">Tableau de bord</h2>

  <div class="cards">
    <div class="card"><div class="num"><?= $stats['etudiants'] ?></div><div class="lbl">Étudiants</div></div>
    <div class="card"><div class="num"><?= $stats['enseignants'] ?></div><div class="lbl">Enseignants</div></div>
    <div class="card"><div class="num"><?= $stats['cours'] ?></div><div class="lbl">Cours</div></div>
    <div class="card"><div class="num"><?= $stats['inscriptions'] ?></div><div class="lbl">Inscriptions</div></div>
  </div>

  <div class="grid2">
    <section>
      <h2>🕒 Dernières inscriptions</h2>
      <table>
        <tr><th>Étudiant</th><th>Cours</th><th>Date</th><th>Note</th></tr>
        <?php foreach ($dernieres as $d): ?>
          <tr>
            <td><?= h($d['nom_etudiants'].' '.$d['prenom_etudiants']) ?></td>
            <td><?= h($d['nom_cours']) ?></td>
            <td><?= h($d['date_inscription']) ?></td>
            <td><?= $d['note'] === null ? '—' : h(number_format((float)$d['note'], 2, ',', '')) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$dernieres): ?>
          <tr><td colspan="4" style="text-align:center;color:#999;">Aucune inscription.</td></tr>
        <?php endif; ?>
      </table>
    </section>

    <section>
      <h2>🏆 Top 5 moyennes</h2>
      <table>
        <tr><th>Étudiant</th><th>Moyenne /20</th></tr>
        <?php foreach ($moyennes as $m): ?>
          <tr>
            <td><?= h($m['nom_etudiants'].' '.$m['prenom_etudiants']) ?></td>
            <td><?= h(number_format((float)$m['moyenne'], 2, ',', '')) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$moyennes): ?>
          <tr><td colspan="2" style="text-align:center;color:#999;">Aucune moyenne disponible.</td></tr>
        <?php endif; ?>
      </table>
    </section>
  </div>

  <nav class="actions">
    <a href="etudiants.php">Gérer les étudiants</a>
    <a href="cours.php">Gérer les cours</a>
    <a href="inscriptions.php">Gérer les inscriptions</a>
  </nav>

</main>
</body>
</html>