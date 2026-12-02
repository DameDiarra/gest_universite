<?php
// gestion.php — CRUD génériques (départements, enseignants, étudiants, cours, inscriptions)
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

// Token CSRF
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

/**
 * Configuration des cinq modules.
 * Pour un champ "select" :
 *   ref_label : colonne(s) affichée(s) — un tableau permet d'afficher un nom complet
 *   ref_order : colonne de tri de la liste déroulante
 */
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
                'ref_label' => ['nom_departement'],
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
                'ref_label' => ['nom_departement'],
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
            'coefficient' => ['label' => 'Coefficient', 'type' => 'number', 'step' => '0.01', 'min' => 0.01, 'max' => 99.99, 'required' => true],
            'id_enseignant' => [
                'label' => 'Enseignant',
                'type' => 'select',
                'table' => 'enseignants',
                'ref_id' => 'id_enseignant',
                'ref_label' => ['prenom', 'nom'],
                'ref_order' => 'nom',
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
                'ref_label' => ['prenom_etudiants', 'nom_etudiants'], // nom complet
                'ref_order' => 'nom_etudiants',
                'required' => true
            ],
            'id_cours' => [
                'label' => 'Cours',
                'type' => 'select',
                'table' => 'cours',
                'ref_id' => 'id_cours',
                'ref_label' => ['nom_cours'],
                'ref_order' => 'nom_cours',
                'required' => true
            ],
            'date_inscription' => ['label' => 'Date d’inscription', 'type' => 'date', 'required' => true],
            'note' => ['label' => 'Note', 'type' => 'number', 'step' => '0.01', 'min' => 0, 'max' => 20, 'nullable' => true]
        ]
    ]
];

if (!isset($module) || !isset($tables[$module])) {
    die('Module invalide.');
}

$config = $tables[$module];
$table = $config['table'];
$idCol = $config['id'];
$fields = $config['fields'];

/**
 * Charge les tables référencées et construit les libellés lisibles.
 * @return array<string, array{map: array<string,string>, options: array<int,array{id:mixed,texte:string}>}>
 */
function chargerReferences(PDO $pdo, array $fields): array
{
    $refs = [];

    foreach ($fields as $field => $def) {
        if (($def['type'] ?? '') !== 'select') {
            continue;
        }

        $labels = array_values((array) $def['ref_label']);
        $refId  = $def['ref_id'];
        $order  = $def['ref_order'] ?? $labels[0];

        $columns = array_values(array_unique(array_merge([$refId], $labels)));
        $select  = implode(', ', array_map(static fn (string $c): string => "`$c`", $columns));

        $stmt = $pdo->query("SELECT $select FROM `{$def['table']}` ORDER BY `$order` ASC");
        $rows = $stmt->fetchAll();

        $map = [];
        $options = [];

        foreach ($rows as $row) {
            $texte = trim(implode(' ', array_map(
                static fn (string $c): string => trim((string) $row[$c]),
                $labels
            )));

            $map[(string) $row[$refId]] = $texte;
            $options[] = ['id' => $row[$refId], 'texte' => $texte];
        }

        $refs[$field] = ['map' => $map, 'options' => $options];
    }

    return $refs;
}

/** Valeur affichée dans le tableau (nom complet, nom de cours, date lisible, note formatée). */
function afficherValeur(string $field, array $def, array $row, array $refs): string
{
    $value = $row[$field] ?? null;

    if ($def['type'] === 'select') {
        return $refs[$field]['map'][(string) $value] ?? (string) $value;
    }

    if ($value === null || $value === '') {
        return '—';
    }

    if ($def['type'] === 'date') {
        $ts = strtotime((string) $value);
        return $ts ? date('d/m/Y', $ts) : (string) $value;
    }

    if ($def['type'] === 'number') {
        return number_format((float) $value, 2, ',', ' ');
    }

    return (string) $value;
}

/** Résumé lisible d'un enregistrement pour le journal d'activité. */
function resumerEnregistrement(array $record, array $fields, array $refs): string
{
    $parts = [];

    foreach ($fields as $field => $def) {
        $value = $record[$field] ?? null;

        if ($value === null || $value === '') {
            continue;
        }

        if ($def['type'] === 'select') {
            $parts[] = $refs[$field]['map'][(string) $value] ?? ('ID ' . $value);
        } elseif ($def['type'] !== 'textarea') {
            $parts[] = (string) $value;
        }

        if (count($parts) === 3) {
            break;
        }
    }

    return implode(' — ', $parts);
}

$refs = chargerReferences($pdo, $fields);

$message = '';
$messageType = 'success';
$record = array_fill_keys(array_keys($fields), '');
$currentId = '';
$action = '';

// Chargement d'un enregistrement sélectionné
if (isset($_GET['id']) && ctype_digit((string) $_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM `$table` WHERE `$idCol` = ?");
    $stmt->execute([$_GET['id']]);
    $found = $stmt->fetch();

    if ($found) {
        foreach (array_keys($fields) as $field) {
            $record[$field] = $found[$field] ?? '';
        }
        $currentId = (string) $found[$idCol];
    }
}

// Enregistrement / modification / suppression
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfOk = isset($_SESSION['csrf'], $_POST['csrf'])
        && is_string($_POST['csrf'])
        && hash_equals($_SESSION['csrf'], $_POST['csrf']);

    if (!$csrfOk) {
        $message = 'Session expirée. Rechargez la page puis réessayez.';
        $messageType = 'error';
    } else {
        $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
        $currentId = is_string($_POST['id'] ?? null) ? trim($_POST['id']) : '';

        $record = array_fill_keys(array_keys($fields), '');

        foreach ($fields as $field => $def) {
            $raw = $_POST[$field] ?? '';
            $raw = is_string($raw) ? trim($raw) : '';

            if ($raw === '' && !empty($def['nullable'])) {
                $record[$field] = null;
            } else {
                $record[$field] = $raw;
            }
        }

        if ($action === 'save' || $action === 'update') {
            $erreurs = [];

            foreach ($fields as $field => $def) {
                $value = $record[$field];

                if (!empty($def['required']) && ($value === null || $value === '')) {
                    $erreurs[] = 'Le champ « ' . $def['label'] . ' » est obligatoire.';
                    continue;
                }

                if ($value === null || $value === '') {
                    continue;
                }

                if ($def['type'] === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $erreurs[] = 'L’adresse email « ' . $value . ' » n’est pas valide.';
                }

                if ($def['type'] === 'number') {
                    if (!is_numeric($value)) {
                        $erreurs[] = 'Le champ « ' . $def['label'] . ' » doit être un nombre.';
                    } else {
                        $nombre = (float) $value;
                        if (isset($def['min']) && $nombre < $def['min']) {
                            $erreurs[] = 'Le champ « ' . $def['label'] . ' » doit être supérieur ou égal à ' . $def['min'] . '.';
                        }
                        if (isset($def['max']) && $nombre > $def['max']) {
                            $erreurs[] = 'Le champ « ' . $def['label'] . ' » doit être inférieur ou égal à ' . $def['max'] . '.';
                        }
                    }
                }
            }

            if ($action === 'update' && !ctype_digit($currentId)) {
                $erreurs[] = 'Sélectionnez d’abord un enregistrement à modifier.';
            }

            if ($erreurs) {
                $message = implode(' ', $erreurs);
                $messageType = 'error';
            } else {
                try {
                    $columns = array_keys($fields);
                    $values = [];

                    foreach ($columns as $column) {
                        $values[] = $record[$column] === '' ? null : $record[$column];
                    }

                    if ($action === 'save') {
                        $sql = "INSERT INTO `$table` (`" . implode('`,`', $columns) . '`)
                                VALUES (' . implode(',', array_fill(0, count($columns), '?')) . ')';

                        $stmt = $pdo->prepare($sql);
                        $stmt->execute($values);

                        $currentId = (string) $pdo->lastInsertId();

                        enregistrerLog(
                            $pdo,
                            'AJOUT',
                            $table,
                            'A ajouté : ' . resumerEnregistrement($record, $fields, $refs) . " (ID: $currentId)"
                        );

                        $message = 'Enregistrement ajouté avec succès.';
                    } else {
                        $sets = implode(', ', array_map(static fn (string $c): string => "`$c` = ?", $columns));

                        $sql = "UPDATE `$table` SET $sets WHERE `$idCol` = ?";
                        $params = $values;
                        $params[] = $currentId;

                        $stmt = $pdo->prepare($sql);
                        $stmt->execute($params);

                        enregistrerLog(
                            $pdo,
                            'MODIFICATION',
                            $table,
                            'A modifié : ' . resumerEnregistrement($record, $fields, $refs) . " (ID: $currentId)"
                        );

                        $message = 'Enregistrement modifié avec succès.';
                    }

                    // Rechargement de la fiche depuis la base (valeurs propres)
                    $stmt = $pdo->prepare("SELECT * FROM `$table` WHERE `$idCol` = ?");
                    $stmt->execute([$currentId]);

                    if ($found = $stmt->fetch()) {
                        foreach (array_keys($fields) as $field) {
                            $record[$field] = $found[$field] ?? '';
                        }
                    }
                } catch (PDOException $e) {
                    $code = $e->errorInfo[1] ?? 0;

                    if ($code === 1062) {
                        $message = 'Cet enregistrement existe déjà (valeur en doublon : email ou nom).';
                    } elseif (in_array($code, [1451, 1452], true)) {
                        $message = 'Référence invalide : vérifiez le département, l’enseignant ou l’étudiant sélectionné.';
                    } else {
                        $message = 'Erreur lors de l’opération. Vérifiez les données saisies.';
                    }

                    $messageType = 'error';
                } catch (RuntimeException $e) {
                    $message = $e->getMessage();
                    $messageType = 'error';
                }
            }
        }

        if ($action === 'delete') {
            if ($currentId === '' || !ctype_digit($currentId)) {
                $message = 'Sélectionnez un enregistrement à supprimer.';
                $messageType = 'error';
            } else {
                try {
                    $stmt = $pdo->prepare("SELECT * FROM `$table` WHERE `$idCol` = ?");
                    $stmt->execute([$currentId]);
                    $ancien = $stmt->fetch();

                    $stmt = $pdo->prepare("DELETE FROM `$table` WHERE `$idCol` = ?");
                    $stmt->execute([$currentId]);

                    $resume = $ancien ? resumerEnregistrement($ancien, $fields, $refs) : "ID: $currentId";

                    enregistrerLog($pdo, 'SUPPRESSION', $table, 'A supprimé : ' . $resume . " (ID: $currentId)");

                    $message = 'Enregistrement supprimé avec succès.';
                    $record = array_fill_keys(array_keys($fields), '');
                    $currentId = '';
                } catch (PDOException $e) {
                    $code = $e->errorInfo[1] ?? 0;

                    if (in_array($code, [1451, 1452], true)) {
                        $message = 'Impossible de supprimer : cet enregistrement est utilisé par d’autres données.';
                    } else {
                        $message = 'Impossible de supprimer cet enregistrement.';
                    }

                    $messageType = 'error';
                }
            }
        }
    }
}

// Recherche (identifiant, texte et libellés des listes déroulantes)
$search = trim((string) ($_GET['q'] ?? ''));
$searchRows = [];

if ($search !== '') {
    $conditions = [];
    $params = [];

    if (ctype_digit($search)) {
        $conditions[] = "`$idCol` = ?";
        $params[] = $search;
    }

    foreach ($fields as $field => $def) {
        if ($def['type'] === 'select') {
            $labels = array_values((array) $def['ref_label']);
            $concat = implode(', ', array_map(static fn (string $c): string => "`$c`", $labels));
            $subQuery = "SELECT `{$def['ref_id']}` FROM `{$def['table']}` WHERE CONCAT_WS(' ', $concat) LIKE ?";

            $conditions[] = "`$field` IN ($subQuery)";
            $params[] = "%$search%";
        } elseif (!empty($def['search'])) {
            $conditions[] = "`$field` LIKE ?";
            $params[] = "%$search%";
        }
    }

    if ($conditions) {
        $sql = "SELECT * FROM `$table` WHERE " . implode(' OR ', $conditions) . " ORDER BY `$idCol` DESC LIMIT 100";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $searchRows = $stmt->fetchAll();
    }
}

// Liste générale
$allRows = $pdo->query("SELECT * FROM `$table` ORDER BY `$idCol` DESC LIMIT 100")->fetchAll();
$rows = $search !== '' ? $searchRows : $allRows;

// Libellé du retour au tableau de bord
$retour = 'admin_dashboard.php';

function h(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($config['titre']) ?></title>

<style>
* { box-sizing: border-box; }

body {
    margin: 0;
    padding: 25px;
    font-family: Arial, sans-serif;
    background: #f0f2f5;
    color: #333;
}

.container {
    max-width: 1200px;
    margin: auto;
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 3px 12px rgba(0,0,0,.08);
}

h2, h3 { color: #17365d; }

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 15px;
}

.form-group { margin-bottom: 12px; }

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
    background: #fff;
}

textarea { resize: vertical; }

.actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 20px;
    align-items: center;
}

button, .close {
    padding: 12px 20px;
    border: none;
    border-radius: 5px;
    color: white;
    cursor: pointer;
    text-decoration: none;
    font-size: 14px;
    display: inline-block;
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
    border-left: 5px solid #198754;
}

.message.error {
    background: #fdecea;
    color: #8e1b12;
    border-left-color: #c0392b;
}

.section-title {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
}

.badge {
    background: #e8eef7;
    color: #17365d;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 13px;
}

.table-wrap { overflow-x: auto; }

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
    vertical-align: top;
}

th { background: #17365d; color: white; }

tr:nth-child(even) { background: #f7f9fc; }

.select-link {
    color: #1769aa;
    font-weight: bold;
    text-decoration: none;
}

.select-link:hover { text-decoration: underline; }

.empty {
    text-align: center;
    color: #888;
    padding: 18px;
}

@media(max-width: 700px) {
    body { padding: 10px; }
    .container { padding: 15px; }
    .form-grid { grid-template-columns: 1fr; }
}
</style>
</head>

<body>

<div class="container">

<h2><?= h($config['titre']) ?></h2>

<?php if ($message !== ''): ?>
<div class="message <?= $messageType === 'error' ? 'error' : '' ?>"><?= h($message) ?></div>
<?php endif; ?>

<form method="POST" id="gestionForm">

<input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
<input type="hidden" name="id" value="<?= h($currentId) ?>">

<div class="form-grid">

<?php foreach ($fields as $field => $definition): ?>

<div class="form-group">

<label for="field-<?= h($field) ?>"><?= h($definition['label']) ?></label>

<?php if ($definition['type'] === 'select'): ?>

<select id="field-<?= h($field) ?>" name="<?= h($field) ?>" <?= !empty($definition['required']) ? 'required' : '' ?>>
<option value="">— Choisir : <?= h($definition['label']) ?> —</option>

<?php foreach ($refs[$field]['options'] as $option): ?>
<option value="<?= h($option['id']) ?>"
    <?= (string) $record[$field] === (string) $option['id'] ? 'selected' : '' ?>>
    <?= h($option['texte']) ?><?= $option['texte'] === '' ? '(sans nom)' : '' ?>
</option>
<?php endforeach; ?>

</select>

<?php elseif ($definition['type'] === 'textarea'): ?>

<textarea id="field-<?= h($field) ?>" name="<?= h($field) ?>" rows="3"><?= h($record[$field]) ?></textarea>

<?php else: ?>

<input
    id="field-<?= h($field) ?>"
    type="<?= h($definition['type']) ?>"
    name="<?= h($field) ?>"
    value="<?= h($record[$field]) ?>"
    <?= isset($definition['step']) ? 'step="' . h($definition['step']) . '"' : '' ?>
    <?= isset($definition['min']) ? 'min="' . h($definition['min']) . '"' : '' ?>
    <?= isset($definition['max']) ? 'max="' . h($definition['max']) . '"' : '' ?>
    <?= !empty($definition['required']) ? 'required' : '' ?>
>

<?php endif; ?>

</div>

<?php endforeach; ?>

</div>

<div class="actions">

<button type="submit" name="action" value="save" class="save">
Ajouter
</button>

<button type="submit" name="action" value="update" class="update">
Modifier
</button>

<button type="submit" name="action" value="delete" class="delete"
onclick="return confirm('Voulez-vous vraiment supprimer cet enregistrement ?')">
Supprimer
</button>

<?php if ($currentId !== ''): ?>
<a href="<?= h(basename($_SERVER['PHP_SELF'])) ?>" class="close">Nouveau / annuler</a>
<?php endif; ?>

</div>

</form>

<hr>

<div class="section-title">
    <h3>Rechercher un enregistrement</h3>
    <span class="badge"><?= count($allRows) ?> enregistrement(s) au total</span>
</div>

<form method="GET">

<div class="actions">
<input type="text" name="q"
placeholder="Nom, email, département, cours, étudiant…"
value="<?= h($search) ?>" style="flex:1; min-width:200px;">

<button type="submit" class="search">Rechercher</button>

<a href="<?= h(basename($_SERVER['PHP_SELF'])) ?>" class="close">
Réinitialiser
</a>
</div>

</form>

<h3>
<?= $search !== '' ? 'Résultats de recherche (' . count($rows) . ')' : 'Liste des enregistrements' ?>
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

<?php if ($rows): ?>

<?php foreach ($rows as $row): ?>
<tr>
<td><?= h($row[$idCol]) ?></td>

<?php foreach ($fields as $field => $definition): ?>
<td><?= h(afficherValeur($field, $definition, $row, $refs)) ?></td>
<?php endforeach; ?>

<td>
<a class="select-link"
href="?module=<?= h($module) ?>&amp;id=<?= h($row[$idCol]) ?>">
Sélectionner
</a>
</td>
</tr>
<?php endforeach; ?>

<?php else: ?>
<tr>
<td colspan="<?= count($fields) + 2 ?>" class="empty">
<?= $search !== '' ? 'Aucun résultat pour « ' . h($search) . ' ».' : 'Aucun enregistrement pour le moment.' ?>
</td>
</tr>
<?php endif; ?>

</tbody>
</table>
</div>

<br>

<a href="<?= h($retour) ?>" class="close">Fermer</a>

</div>

</body>
</html>
