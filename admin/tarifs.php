<?php
require_once __DIR__ . '/../auth/guard.php';
exigerRole(['imprimeur', 'admin']);

$message = '';
$erreur = '';

// Type sélectionné pour modification (via ?edit=CODE)
$codeEdition = strtoupper(trim((string)($_GET['edit'] ?? '')));
$typeEnEdition = null;

if ($codeEdition !== '') {
    $stmtEdit = $pdo->prepare('SELECT * FROM types_impression WHERE code = :code LIMIT 1');
    $stmtEdit->execute([':code' => $codeEdition]);
    $typeEnEdition = $stmtEdit->fetch() ?: null;
}

// Traitement POST (Ajout ou Modification)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifierCsrf($_POST['csrf_token'] ?? null)) {
        $erreur = 'Jeton de sécurité invalide. Veuillez recharger la page.';
    } else {
        $modeAction = (string)($_POST['mode_action'] ?? 'ajouter');
        $code = strtoupper(trim((string)($_POST['code'] ?? '')));
        $nom = trim((string)($_POST['nom'] ?? ''));

        $prixNb = filter_var($_POST['prix_nb_page'] ?? null, FILTER_VALIDATE_FLOAT);
        $prixCouleur = filter_var($_POST['prix_couleur_page'] ?? null, FILTER_VALIDATE_FLOAT);
        $fraisFinition = filter_var($_POST['frais_finition'] ?? null, FILTER_VALIDATE_FLOAT);
        $vitesseHeure = filter_var($_POST['vitesse_par_heure'] ?? null, FILTER_VALIDATE_INT);
        $delaiBase = filter_var($_POST['delai_base_heures'] ?? null, FILTER_VALIDATE_FLOAT);

        if ($code === '' || !preg_match('/^[A-Z0-9_-]{1,30}$/', $code)) {
            $erreur = 'Le code doit contenir uniquement des lettres majuscules, chiffres, tirets ou underscores (max 30 caractères).';
        } elseif ($nom === '') {
            $erreur = 'Le nom du type d\'impression est obligatoire.';
        } elseif (
            $prixNb === false || $prixNb < 0 ||
            $prixCouleur === false || $prixCouleur < 0 ||
            $fraisFinition === false || $fraisFinition < 0 ||
            $vitesseHeure === false || $vitesseHeure < 1 ||
            $delaiBase === false || $delaiBase < 0
        ) {
            $erreur = 'Veuillez saisir des valeurs numériques valides (vitesse >= 1, tarifs et délais >= 0).';
        } else {
            try {
                if ($modeAction === 'modifier') {
                    $codeOriginal = strtoupper(trim((string)($_POST['code_original'] ?? $code)));
                    $stmtUpd = $pdo->prepare("
                        UPDATE types_impression
                        SET nom = :nom,
                            prix_nb_page = :prix_nb_page,
                            prix_couleur_page = :prix_couleur_page,
                            frais_finition = :frais_finition,
                            vitesse_par_heure = :vitesse_par_heure,
                            delai_base_heures = :delai_base_heures
                        WHERE code = :code
                    ");
                    $stmtUpd->execute([
                        ':nom' => $nom,
                        ':prix_nb_page' => round((float)$prixNb, 3),
                        ':prix_couleur_page' => round((float)$prixCouleur, 3),
                        ':frais_finition' => round((float)$fraisFinition, 3),
                        ':vitesse_par_heure' => (int)$vitesseHeure,
                        ':delai_base_heures' => round((float)$delaiBase, 2),
                        ':code' => $codeOriginal,
                    ]);
                    $message = "Le type d'impression « {$codeOriginal} » a été mis à jour.";
                    $typeEnEdition = null;
                    $codeEdition = '';
                } else {
                    $stmtCheck = $pdo->prepare('SELECT code FROM types_impression WHERE code = :code LIMIT 1');
                    $stmtCheck->execute([':code' => $code]);
                    if ($stmtCheck->fetch()) {
                        $erreur = "Le code « {$code} » existe déjà. Utilisez le bouton Modifier dans le tableau.";
                    } else {
                        $stmtIns = $pdo->prepare("
                            INSERT INTO types_impression (
                                code, nom, prix_nb_page, prix_couleur_page,
                                frais_finition, vitesse_par_heure, delai_base_heures
                            ) VALUES (
                                :code, :nom, :prix_nb_page, :prix_couleur_page,
                                :frais_finition, :vitesse_par_heure, :delai_base_heures
                            )
                        ");
                        $stmtIns->execute([
                            ':code' => $code,
                            ':nom' => $nom,
                            ':prix_nb_page' => round((float)$prixNb, 3),
                            ':prix_couleur_page' => round((float)$prixCouleur, 3),
                            ':frais_finition' => round((float)$fraisFinition, 3),
                            ':vitesse_par_heure' => (int)$vitesseHeure,
                            ':delai_base_heures' => round((float)$delaiBase, 2),
                        ]);
                        $message = "Nouveau type d'impression « {$code} » ajouté avec succès.";
                    }
                }
            } catch (PDOException $e) {
                $erreur = 'Erreur base de données : ' . $e->getMessage();
            }
        }
    }
}

// Recharger la liste à jour
$stmtList = $pdo->query('SELECT * FROM types_impression ORDER BY id ASC');
$typesListe = $stmtList->fetchAll();

// Valeurs pré-remplies du formulaire
$valCode = $typeEnEdition ? (string)$typeEnEdition['code'] : '';
$valNom = $typeEnEdition ? (string)$typeEnEdition['nom'] : '';
$valPrixNb = $typeEnEdition ? (string)$typeEnEdition['prix_nb_page'] : '0.100';
$valPrixCouleur = $typeEnEdition ? (string)$typeEnEdition['prix_couleur_page'] : '0.350';
$valFraisFinition = $typeEnEdition ? (string)$typeEnEdition['frais_finition'] : '0.000';
$valVitesse = $typeEnEdition ? (string)$typeEnEdition['vitesse_par_heure'] : '500';
$valDelaiBase = $typeEnEdition ? (string)$typeEnEdition['delai_base_heures'] : '1.00';
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <title>Gestion des tarifs &amp; types d'impression</title>
    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('assets/css/app.css')) ?>">
</head>

<body>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>
    <main class="container">
        <h2>Gestion des types d'impression et tarifs</h2>

        <?php if ($message !== ''): ?>
        <div class="alert-ok"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <?php if ($erreur !== ''): ?>
        <div class="alert-err"><?= htmlspecialchars($erreur) ?></div>
        <?php endif; ?>

        <div class="card" style="margin-bottom: 24px;">
            <h3><?= $typeEnEdition ? 'Modifier le type : ' . htmlspecialchars((string)$typeEnEdition['code']) : 'Ajouter un nouveau type d\'impression' ?>
            </h3>

            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
                <input type="hidden" name="mode_action" value="<?= $typeEnEdition ? 'modifier' : 'ajouter' ?>">
                <?php if ($typeEnEdition): ?>
                <input type="hidden" name="code_original"
                    value="<?= htmlspecialchars((string)$typeEnEdition['code']) ?>">
                <?php endif; ?>

                <div class="group">
                    <label for="code">Code unique (ex. A4, A5, ENVELOPPE, LIVRE, CARNET)</label>
                    <input type="text" id="code" name="code" value="<?= htmlspecialchars($valCode) ?>"
                        <?= $typeEnEdition ? 'readonly' : 'required' ?> placeholder="EX: A3">
                </div>

                <div class="group">
                    <label for="nom">Libellé affiché (ex. Impression A4, Enveloppe, Livre, Carnet)</label>
                    <input type="text" id="nom" name="nom" value="<?= htmlspecialchars($valNom) ?>" required
                        placeholder="Ex: Impression A3">
                </div>

                <div class="group">
                    <label for="prix_nb_page">Prix unitaire Noir &amp; Blanc / page (DT)</label>
                    <input type="number" step="0.001" min="0" id="prix_nb_page" name="prix_nb_page"
                        value="<?= htmlspecialchars($valPrixNb) ?>" required>
                </div>

                <div class="group">
                    <label for="prix_couleur_page">Prix unitaire Couleur / page (DT)</label>
                    <input type="number" step="0.001" min="0" id="prix_couleur_page" name="prix_couleur_page"
                        value="<?= htmlspecialchars($valPrixCouleur) ?>" required>
                </div>

                <div class="group">
                    <label for="frais_finition">Frais de finition / reliure par exemplaire (DT)</label>
                    <input type="number" step="0.001" min="0" id="frais_finition" name="frais_finition"
                        value="<?= htmlspecialchars($valFraisFinition) ?>" required>
                </div>

                <div class="group">
                    <label for="vitesse_par_heure">Vitesse d'impression (pages / heure)</label>
                    <input type="number" min="1" id="vitesse_par_heure" name="vitesse_par_heure"
                        value="<?= htmlspecialchars($valVitesse) ?>" required>
                </div>

                <div class="group">
                    <label for="delai_base_heures">Délai de préparation de base (heures)</label>
                    <input type="number" step="0.01" min="0" id="delai_base_heures" name="delai_base_heures"
                        value="<?= htmlspecialchars($valDelaiBase) ?>" required>
                </div>

                <button type="submit" class="btn <?= $typeEnEdition ? 'btn-accept' : 'btn-primary' ?>">
                    <?= $typeEnEdition ? 'Enregistrer les modifications' : 'Ajouter ce type d\'impression' ?>
                </button>

                <?php if ($typeEnEdition): ?>
                <a href="<?= htmlspecialchars(urlApp('admin/tarifs.php')) ?>" class="btn"
                    style="background:#64748b;color:#fff;margin-left:8px;">
                    Annuler la modification
                </a>
                <?php endif; ?>
            </form>
        </div>

        <h3>Types d'impression configurés</h3>
        <table>
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Nom</th>
                    <th>Prix N&amp;B / p.</th>
                    <th>Prix Couleur / p.</th>
                    <th>Finition / ex.</th>
                    <th>Vitesse</th>
                    <th>Délai base</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($typesListe)): ?>
                <tr>
                    <td colspan="8">Aucun type d'impression enregistré.</td>
                </tr>
                <?php else: ?>
                <?php foreach ($typesListe as $t): ?>
                <tr>
                    <td><strong><?= htmlspecialchars((string)$t['code']) ?></strong></td>
                    <td><?= htmlspecialchars((string)$t['nom']) ?></td>
                    <td><?= number_format((float)$t['prix_nb_page'], 3) ?> DT</td>
                    <td><?= number_format((float)$t['prix_couleur_page'], 3) ?> DT</td>
                    <td><?= number_format((float)$t['frais_finition'], 3) ?> DT</td>
                    <td><?= (int)$t['vitesse_par_heure'] ?> p./h</td>
                    <td><?= htmlspecialchars((string)$t['delai_base_heures']) ?> h</td>
                    <td>
                        <a href="<?= htmlspecialchars(urlApp('admin/tarifs.php?edit=' . urlencode((string)$t['code']))) ?>"
                            class="btn btn-dl">
                            Modifier
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
        <?php require_once __DIR__ . '/../includes/footer.php'; ?>