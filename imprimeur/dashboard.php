<?php
require_once __DIR__ . '/../auth/guard.php';
exigerImprimeur();

$message = (string)($_SESSION['flash_message'] ?? '');
$error = (string)($_SESSION['flash_error'] ?? '');
unset($_SESSION['flash_message'], $_SESSION['flash_error']);

$statutsAutorises = ['toutes', 'en_attente', 'acceptee', 'imprimee', 'refusee'];
$filtreStatut = (string)($_GET['statut'] ?? 'toutes');
if (!in_array($filtreStatut, $statutsAutorises, true)) {
    $filtreStatut = 'toutes';
}

$sql = "
    SELECT d.*, t.nom AS type_nom, u.nom AS demandeur_nom, u.email AS demandeur_email
    FROM demandes_impression d
    JOIN types_impression t ON t.code = d.type_code
    JOIN users u ON u.id = d.demandeur_id
";
$params = [];

if ($filtreStatut !== 'toutes') {
    $sql .= " WHERE d.statut = :statut";
    $params[':statut'] = $filtreStatut;
}

$sql .= " ORDER BY d.date_creation DESC";
$stmtList = $pdo->prepare($sql);
$stmtList->execute($params);
$demandes = $stmtList->fetchAll();

$libellesStatut = [
    'en_attente' => 'En attente',
    'acceptee' => 'Acceptée',
    'refusee' => 'Refusée',
    'imprimee' => 'Imprimée',
];

$gardesOptions = function_exists('tarifsPageDeGarde') ? tarifsPageDeGarde() : [];
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <title>Espace Imprimeur — Tableau de bord</title>
    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('assets/css/app.css')) ?>">
</head>

<body>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>
    <main class="container">
        <h2>Espace Imprimeur — Gestion des demandes</h2>

        <?php if ($message !== ''): ?>
            <div class="alert-ok"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="alert-err"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="filtres">
            <?php foreach ($libellesStatut as $code => $label): ?>
                <a href="?statut=<?= htmlspecialchars($code) ?>" class="<?= $filtreStatut === $code ? 'actif' : '' ?>">
                    <?= htmlspecialchars($label) ?>
                </a>
            <?php endforeach; ?>
            <a href="?statut=toutes" class="<?= $filtreStatut === 'toutes' ? 'actif' : '' ?>">Toutes</a>
        </div>

        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Demandeur</th>
                    <th>Format &amp; Options</th>
                    <th>Pages intérieures &amp; Page de garde</th>
                    <th>Devis &amp; Délai</th>
                    <th>Statut</th>
                    <th>Actions &amp; Documents</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($demandes)): ?>
                    <tr>
                        <td colspan="7">Aucune demande trouvée pour ce filtre.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($demandes as $d): ?>
                        <?php
                        $avecGarde = (int)($d['avec_page_garde'] ?? 0) === 1;
                        $modeGarde = (string)($d['mode_garde'] ?? 'aucune');
                        $labelGarde = $gardesOptions[$modeGarde]['label'] ?? ucfirst($modeGarde);
                        $fichierGardeNom = (string)($d['fichier_garde_nom_original'] ?? '');
                        $aFichierGarde = $avecGarde && !empty($d['fichier_garde_stocke']);

                        $nbPagesTotal = (int)($d['nb_pages'] ?? 1);
                        $pagesInterieures = isset($d['pages_interieures'])
                            ? (int)$d['pages_interieures']
                            : $nbPagesTotal;
                        $nbExemplaires = max(1, (int)($d['nb_exemplaires'] ?? 1));
                        $peutTelecharger = in_array($d['statut'], ['acceptee', 'imprimee'], true);
                        ?>
                        <tr>
                            <td><?= (int)$d['id'] ?><br><small><?= htmlspecialchars(date('d/m/Y H:i', strtotime((string)$d['date_creation']))) ?></small>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars((string)$d['demandeur_nom']) ?></strong><br>
                                <small><?= htmlspecialchars((string)$d['demandeur_email']) ?></small>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars((string)$d['type_nom']) ?></strong><br>
                                <?= $d['mode_couleur'] === 'couleur' ? 'Couleur' : 'Noir &amp; Blanc' ?>
                                — <?= (int)$d['recto_verso'] === 1 ? 'Recto-Verso' : 'Recto simple' ?>
                            </td>
                            <td>
                                <strong>Intérieur :</strong> <?= $pagesInterieures ?> p. &times; <?= $nbExemplaires ?> ex.<br>
                                <?php if ($avecGarde): ?>
                                    <strong>Page de garde :</strong> séparée<br>
                                    <small>Finition : <strong><?= htmlspecialchars($labelGarde) ?></strong></small>
                                    <?php if ($fichierGardeNom !== ''): ?>
                                        <br><small>Fichier : <?= htmlspecialchars($fichierGardeNom) ?></small>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <strong>Page de garde :</strong> non séparée
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?= number_format((float)$d['cout_estime'], 3) ?> DT</strong><br>
                                Délai : ~<?= htmlspecialchars((string)$d['delai_estime_heures']) ?> h
                            </td>
                            <td>
                                <span class="badge s-<?= htmlspecialchars((string)$d['statut']) ?>">
                                    <?= htmlspecialchars($libellesStatut[$d['statut']] ?? (string)$d['statut']) ?>
                                </span>
                                <?php if ($d['statut'] === 'refusee' && !empty($d['commentaire_imprimeur'])): ?>
                                    <br><small>Motif : <?= htmlspecialchars((string)$d['commentaire_imprimeur']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($d['statut'] === 'en_attente'): ?>
                                    <div style="margin-bottom: 8px;">
                                        <a href="<?= htmlspecialchars(urlApp('imprimeur/telecharger.php?id=' . (int)$d['id'] . '&type=document&mode=apercevoir')) ?>"
                                            target="_blank" rel="noopener" class="btn btn-dl" style="background:#0284c7;">
                                            Voir le document (<?= htmlspecialchars((string)$d['fichier_nom_original']) ?>)
                                        </a>
                                        <?php if ($aFichierGarde): ?>
                                            <br>
                                            <a href="<?= htmlspecialchars(urlApp('imprimeur/telecharger.php?id=' . (int)$d['id'] . '&type=garde&mode=apercevoir')) ?>"
                                                target="_blank" rel="noopener" class="btn btn-dl" style="background:#4f46e5;">
                                                Voir page de garde
                                                (<?= htmlspecialchars($fichierGardeNom !== '' ? $fichierGardeNom : 'fichier_garde') ?>)
                                            </a>
                                        <?php endif; ?>
                                    </div>

                                    <form method="POST" action="<?= htmlspecialchars(urlApp('imprimeur/action_demande.php')) ?>"
                                        class="inline-form">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
                                        <input type="hidden" name="demande_id" value="<?= (int)$d['id'] ?>">
                                        <button type="submit" name="action" value="accepter"
                                            class="btn btn-accept">Accepter</button>
                                    </form>

                                    <form method="POST" action="<?= htmlspecialchars(urlApp('imprimeur/action_demande.php')) ?>"
                                        class="refus-box">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
                                        <input type="hidden" name="demande_id" value="<?= (int)$d['id'] ?>">
                                        <input type="text" name="commentaire_imprimeur" placeholder="Motif du refus..." required>
                                        <button type="submit" name="action" value="refuser" class="btn btn-refuse">Refuser</button>
                                    </form>

                                <?php elseif ($peutTelecharger): ?>
                                    <a href="<?= htmlspecialchars(urlApp('imprimeur/telecharger.php?id=' . (int)$d['id'] . '&type=document')) ?>"
                                        class="btn btn-dl">
                                        Télécharger document (<?= htmlspecialchars((string)$d['fichier_nom_original']) ?>)
                                    </a>
                                    <?php if ($aFichierGarde): ?>
                                        <br>
                                        <a href="<?= htmlspecialchars(urlApp('imprimeur/telecharger.php?id=' . (int)$d['id'] . '&type=garde')) ?>"
                                            class="btn btn-dl" style="background:#4f46e5;">
                                            Télécharger page de garde
                                            (<?= htmlspecialchars($fichierGardeNom !== '' ? $fichierGardeNom : 'fichier_garde') ?>)
                                        </a>
                                    <?php endif; ?>

                                    <?php if ($d['statut'] === 'acceptee'): ?>
                                        <br>
                                        <form method="POST" action="<?= htmlspecialchars(urlApp('imprimeur/action_demande.php')) ?>"
                                            class="inline-form" data-confirm="Marquer cette demande comme imprimée ?">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
                                            <input type="hidden" name="demande_id" value="<?= (int)$d['id'] ?>">
                                            <button type="submit" name="action" value="marquer_imprimee" class="btn btn-done">
                                                Marquer impression terminée
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <small>Traitée</small>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
        <?php require_once __DIR__ . '/../includes/footer.php'; ?>