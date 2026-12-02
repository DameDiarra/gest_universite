<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

require_once __DIR__ . '/config.php';
$pdo = getPDO();

// Configuration des cinq tables
$tables = [

    'departements' => [
        'titre' => 'Gestion des départements',
        'table' => 'departements',
        'id' => 'id_departement',
        'fields' => [
            'nom_departement' => ['label' => 'Nom du département', 'type' => 'text', 'required' => true, 'search' => true],
            'description' => ['label' => 'Description', 'type' => 'textarea', 'search' => true]
        ]
    ],

    'enseignants' => [
        'titre' => 'Gestion des enseignants',
        'table' => 'enseignants',
        'id' => 'id_enseignant',
        'fields' => [
            'nom' => ['label' => 'Nom', 'type' => 'text', 'required' => true, 'search' => true],
            'prenom' => ['label' => 'Prénom', 'type' => 'text', 'required' => true, 'search' => true],
            'email' => ['label' => 'Email', 'type' => 'email', 'required' => true, 'search' => true],
            'specialite' => ['label' => 'Spécialité', 'type' => 'text', 'search' => true],
            'id_departement' => [
                'label' => 'Département',
                'type' => 'select',
                'table' => 'departements',
                'ref_id' => 'id_departement',
                'ref_label' => 'nom_departement',
                'required' => true
            ]
        ]
    ],

    'etudiants' => [
        'titre' => 'Gestion des étudiants',
        'table' => 'etudiants',
        'id' => 'id_etudiants',
        'fields' => [
            'nom_etudiants' => ['label' => 'Nom', 'type' => 'text', 'required' => true, 'search' => true],
            'prenom_etudiants' => ['label' => 'Prénom', 'type' => 'text', 'required' => true, 'search' => true],
            'date_naiss' => ['label' => 'Date de naissance', 'type' => 'date', 'required' => true],
            'email' => ['label' => 'Email', 'type' => 'email', 'required' => true, 'search' => true],
            'telephone' => ['label' => 'Téléphone', 'type' => 'tel', 'search' => true],
            'id_departement' => [
                'label' => 'Département',
                'type' => 'select',
                'table' => 'departements',
                'ref_id' => 'id_departement',
                'ref_label' => 'nom_departement',
                'required' => true
            ]
        ]
    ],

    'cours' => [
        'titre' => 'Gestion des cours',
        'table' => 'cours',
        'id' => 'id_cours',
        'fields' => [
            'nom_cours' => ['label' => 'Nom du cours', 'type' => 'text', 'required' => true, 'search' => true],
            'description' => ['label' => 'Description', 'type' => 'textarea', 'search' => true],
            'coefficient' => ['label' => 'Coefficient', 'type' => 'number', 'step' => '0.01', 'required' => true],
            'id_enseignant' => [
                'label' => 'Enseignant',
                'type' => 'select',
                'table' => 'enseignants',
                'ref_id' => 'id_enseignant',
                'ref_label' => 'nom',
                'required' => true
            ]
        ]
    ],

    'inscriptions' => [
        'titre' => 'Gestion des inscriptions',
        'table' => 'inscriptions',
        'id' => 'id_inscription',
        'fields' => [
            'id_etudiant' => [
                'label' => 'Étudiant',
                'type' => 'select',
                'table' => 'etudiants',
                'ref_id' => 'id_etudiants',
                'ref_label' => 'nom_etudiants',
                'required' => true
            ],
            'id_cours' => [
                'label' => 'Cours',
                'type' => 'select',
                'table' => 'cours',
                'ref_id' => 'id_cours',
                'ref_label' => 'nom_cours',
                'required' => true
            ],
            'date_inscription' => ['label' => 'Date d’inscription', 'type' => 'date', 'required' => true],
            'note' => ['label' => 'Note', 'type' => 'number', 'step' => '0.01']
        ]
    ]
];

// Vérification du module demandé
if (!isset($module) || !isset($tables[$module])) {
    die("Module invalide.");
}

$config = $tables[$module];
$table = $config['table'];
$idCol = $config['id'];
$fields = $config['fields'];

$message = "";
$record = array_fill_keys(array_keys($fields), "");
$currentId = "";
$action = $_POST['action'] ?? "";

// Chargement d'un enregistrement sélectionné
if (isset($_GET['id']) && ctype_digit((string)$_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM `$table` WHERE `$idCol` = ?");
    $stmt->execute([$_GET['id']]);
    $found = $stmt->fetch();

    if ($found) {
        $record = array_merge($record, $found);
        $currentId = $found[$idCol];
    }
}

// Enregistrement ou modification
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $currentId = $_POST['id'] ?? "";

    foreach ($fields as $field => $definition) {
        $record[$field] = trim($_POST[$field] ?? "");
    }

    if ($action === 'save' || $action === 'update') {

        $valid = true;

        foreach ($fields as $field => $definition) {
            if (!empty($definition['required']) && $record[$field] === '') {
                $valid = false;
            }
        }

        if (!$valid) {
            $message = "Veuillez remplir tous les champs obligatoires.";
        } else {
            try {
                $columns = array_keys($fields);

                if ($action === 'save') {
                    $sql = "INSERT INTO `$table` (`" .
                        implode("`,`", $columns) .
                        "`) VALUES (" .
                        implode(",", array_fill(0, count($columns), "?")) .
                        ")";

                    $stmt = $pdo->prepare($sql);
                    $stmt->execute(array_values($record));

                    $currentId = $pdo->lastInsertId();

                    // ✅ Log corrigé : AJOUT (et non MODIFICATION), avec le bon ID
                    enregistrerLog($pdo, 'AJOUT', $table, "A ajouté l'enregistrement ID: $currentId");

                    $message = "Enregistrement effectué avec succès !";

                } elseif ($action === 'update') {

                    if ($currentId === '' || !ctype_digit((string)$currentId)) {
                        throw new Exception("Sélectionnez d'abord un enregistrement.");
                    }

                    $sets = [];

                    foreach ($columns as $column) {
                        $sets[] = "`$column` = ?";
                    }

                    $sql = "UPDATE `$table` SET " .
                        implode(", ", $sets) .
                        " WHERE `$idCol` = ?";

                    $values = array_values($record);
                    $values[] = $currentId;

                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($values);

                    // ✅ Log de modification ajouté
                    enregistrerLog($pdo, 'MODIFICATION', $table, "A modifié l'enregistrement ID: $currentId");

                    $message = "Modification effectuée avec succès !";
                }

                $stmt = $pdo->prepare("SELECT * FROM `$table` WHERE `$idCol` = ?");
                $stmt->execute([$currentId]);
                $found = $stmt->fetch();

                if ($found) {
                    $record = array_merge($record, $found);
                }

            } catch (Exception $e) {
                $message = "Erreur : " . $e->getMessage();
            } catch (PDOException $e) {
                $message = "Erreur lors de l'opération. Vérifiez les données et les relations.";
            }
        }
    }

    // Suppression
    if ($action === 'delete') {
        if ($currentId !== '' && ctype_digit((string)$currentId)) {
            try {
                $stmt = $pdo->prepare("DELETE FROM `$table` WHERE `$idCol` = ?");
                $stmt->execute([$currentId]);

                // ✅ Log corrigé : déplacé dans le bon bloc, avec les bonnes variables
                enregistrerLog($pdo, 'SUPPRESSION', $table, "A supprimé l'enregistrement ID: $currentId");

                $message = "Suppression effectuée avec succès !";
                $record = array_fill_keys(array_keys($fields), "");
                $currentId = "";

            } catch (PDOException $e) {
                $message = "Impossible de supprimer cet enregistrement. Il est peut-être utilisé dans une autre table.";
            }
        } else {
            $message = "Sélectionnez un enregistrement à supprimer.";
        }
    }
}

// Recherche
$search = trim($_GET['q'] ?? '');
$searchRows = [];

if ($search !== '') {
    $conditions = [];
    $params = [];

    if (ctype_digit($search)) {
        $conditions[] = "`$idCol` = ?";
        $params[] = $search;
    }

    foreach ($fields as $field => $definition) {
        if (!empty($definition['search'])) {
            $conditions[] = "`$field` LIKE ?";
            $params[] = "%$search%";
        }
    }

    if ($conditions) {
        $sql = "SELECT * FROM `$table` WHERE " .
            implode(" OR ", $conditions) .
            " ORDER BY `$idCol` DESC LIMIT 100";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $searchRows = $stmt->fetchAll();
    }
}

// Liste générale
$stmt = $pdo->query("SELECT * FROM `$table` ORDER BY `$idCol` DESC LIMIT 100");
$allRows = $stmt->fetchAll();

function h($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($config['titre']) ?></title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 25px;
    font-family: Arial, sans-serif;
    background: #f0f2f5;
    color: #333;
}

.container {
    max-width: 1100px;
    margin: auto;
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 3px 12px rgba(0,0,0,.08);
}

h2, h3 {
    color: #17365d;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 15px;
}

.form-group {
    margin-bottom: 12px;
}

label {
    display: block;
    margin-bottom: 7px;
    font-weight: bold;
}

input, textarea, select {
    width: 100%;
    padding: 11px;
    border: 1px solid #ccc;
    border-radius: 5px;
    font-size: 15px;
}

textarea {
    resize: vertical;
}

.actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 20px;
}

button, .close {
    padding: 12px 20px;
    border: none;
    border-radius: 5px;
    color: white;
    cursor: pointer;
    text-decoration: none;
    font-size: 14px;
}

.save { background: #198754; }
.update { background: #1769aa; }
.delete { background: #c0392b; }
.search { background: #e0a800; color: #222; }
.close { background: #555; }

.message {
    background: #e8f4ed;
    color: #176b38;
    padding: 12px;
    margin: 15px 0;
    border-radius: 5px;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
    font-size: 14px;
}

th, td {
    border: 1px solid #ddd;
    padding: 10px;
    text-align: left;
}

th {
    background: #17365d;
    color: white;
}

tr:nth-child(even) {
    background: #f5f5f5;
}

.select-link {
    color: #1769aa;
    font-weight: bold;
}

@media(max-width: 650px) {
    body { padding: 10px; }
    .container { padding: 15px; }
    .form-grid { grid-template-columns: 1fr; }
    .table-wrap { overflow-x: auto; }
}
</style>
</head>

<body>

<div class="container">

<h2><?= h($config['titre']) ?></h2>

<?php if ($message): ?>
<div class="message"><?= h($message) ?></div>
<?php endif; ?>

<form method="POST" id="gestionForm">

<input type="hidden" name="id" value="<?= h($currentId) ?>">

<div class="form-grid">

<?php foreach ($fields as $field => $definition): ?>

<div class="form-group">

<label><?= h($definition['label']) ?></label>

<?php if ($definition['type'] === 'select'): ?>

<select name="<?= h($field) ?>" <?= !empty($definition['required']) ? 'required' : '' ?>>
<option value="">-- Choisir : <?= h($definition['label']) ?> --</option>

<?php
$stmtRef = $pdo->query(
    "SELECT `{$definition['ref_id']}`, `{$definition['ref_label']}` 
     FROM `{$definition['table']}` 
     ORDER BY `{$definition['ref_label']}`"
);
$references = $stmtRef->fetchAll();
?>

<?php foreach ($references as $ref): ?>
<option value="<?= h($ref[$definition['ref_id']]) ?>"
    <?= (string)$record[$field] === (string)$ref[$definition['ref_id']] ? 'selected' : '' ?>>
    <?= h($ref[$definition['ref_label']]) ?>
    (ID: <?= h($ref[$definition['ref_id']]) ?>)
</option>
<?php endforeach; ?>

</select>

<?php elseif ($definition['type'] === 'textarea'): ?>

<textarea name="<?= h($field) ?>" rows="3"><?= h($record[$field]) ?></textarea>

<?php else: ?>

<input
    type="<?= h($definition['type']) ?>"
    name="<?= h($field) ?>"
    value="<?= h($record[$field]) ?>"
    <?= isset($definition['step']) ? 'step="'.h($definition['step']).'"' : '' ?>
    <?= !empty($definition['required']) ? 'required' : '' ?>
>

<?php endif; ?>

</div>

<?php endforeach; ?>

</div>

<div class="actions">

<button type="submit" name="action" value="save" class="save">
Enregistrer
</button>

<button type="submit" name="action" value="update" class="update">
Modifier
</button>

<button type="submit" name="action" value="delete" class="delete"
onclick="return confirm('Voulez-vous vraiment supprimer cet enregistrement ?')">
Supprimer
</button>

</div>

</form>

<hr>

<h3>Rechercher un enregistrement</h3>

<form method="GET">
<input type="hidden" name="module" value="<?= h($module) ?>">

<div class="actions">
<input type="text" name="q"
placeholder="Saisir un identifiant ou un nom..."
value="<?= h($search) ?>" style="flex:1; min-width:180px;">

<button type="submit" class="search">Rechercher</button>

<a href="<?= h(basename($_SERVER['PHP_SELF'])) ?>" class="close">
Réinitialiser
</a>
</div>
</form>

<h3>
<?= $search !== '' ? 'Résultats de recherche' : 'Liste des enregistrements' ?>
</h3>

<div class="table-wrap">
<table>

<thead>
<tr>
<th>ID</th>

<?php foreach ($fields as $definition): ?>
<th><?= h($definition['label']) ?></th>
<?php endforeach; ?>

<th>Action</th>
</tr>
</thead>

<tbody>

<?php
$rows = $search !== '' ? $searchRows : $allRows;
?>

<?php if (count($rows) > 0): ?>

<?php foreach ($rows as $row): ?>
<tr>
<td><?= h($row[$idCol]) ?></td>

<?php foreach ($fields as $field => $definition): ?>
<td><?= h($row[$field]) ?></td>
<?php endforeach; ?>

<td>
<a class="select-link"
href="?module=<?= h($module) ?>&id=<?= h($row[$idCol]) ?>">
Sélectionner
</a>
</td>
</tr>
<?php endforeach; ?>

<?php else: ?>
<tr>
<td colspan="<?= count($fields) + 2 ?>">
Aucun enregistrement trouvé.
</td>
</tr>
<?php endif; ?>

</tbody>
</table>
</div>

<br>

<a href="admin_dashboard.php" class="close">Fermer</a>

</div>

</body>
</html>