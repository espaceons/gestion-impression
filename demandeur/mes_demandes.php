<?php
require_once __DIR__ . '/../auth/guard.php';
exigerDemandeur();

$demandeurId = (int)$_SESSION['user_id'];
$message = '';
$erreur = '';

// Annulation d'une demande encore en attente
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['demande_id'])) {
    if (!verifierCsrf($_POST['csrf_token'] ?? null)) {
        $erreur = 'Jeton de sécurité invalide. Veuillez recharger la page.';
    } elseif ($_POST['action'] === 'annuler') {
        $demandeId = (int)$_POST['demande_id'];
        if ($demandeId > 0) {
            $stmtSelect = $pdo->prepare("
                SELECT fichier_stocke, fichier_garde_stocke
                FROM demandes_impression
                WHERE id = :id AND demandeur_id = :demandeur_id AND statut = 'en_attente'
                LIMIT 1
            ");
            $stmtSelect->execute([
                ':id' => $demandeId,
                ':demandeur_id' => $demandeurId,
            ]);
            $row = $stmtSelect->fetch();

            if ($row) {
                $stmtDel = $pdo->prepare("
                    DELETE FROM demandes_impression
                    WHERE id = :id AND demandeur_id = :demandeur_id AND statut = 'en_attente'
                ");
                $stmtDel->execute([
                    ':id' => $demandeId,
                    ':demandeur_id' => $demandeurId,
                ]);

                $uploadsDir = realpath(__DIR__ . '/../uploads');
                if ($uploadsDir !== false) {
                    foreach (['fichier_stocke', 'fichier_garde_stocke'] as $colFichier) {
                        $fichier = basename((string)($row[$colFichier] ?? ''));
                        if ($fichier !== '') {
                            $chemin = realpath($uploadsDir . DIRECTORY_SEPARATOR . $fichier);
                            if (
                                $chemin !== false &&
                                strpos($chemin, $uploadsDir . DIRECTORY_SEPARATOR) === 0 &&
                                is_file($chemin)
                            ) {
                                @unlink($chemin);
                            }
                        }
                    }
                }
                $message = "Demande #{$demandeId} annulée.";
            } else {
                $erreur = "Impossible d'annuler cette demande (déjà traitée ou introuvable).";
            }
        }
    }
}

$stmt = $pdo->prepare("
    SELECT d.*, t.nom AS type_nom
    FROM demandes_impression d
    JOIN types_impression t ON t.code = d.type_code
    WHERE d.demandeur_id = :demandeur_id
    ORDER BY d.date_creation DESC
");
$stmt->execute([':demandeur_id' => $demandeurId]);
$demandes = $stmt->fetchAll();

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
    <title>Mes demandes d'impression</title>
    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('assets/css/app.css')) ?>">
</head>

<body>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>
    <main class="container">
        <h2>Mes demandes d'impression</h2>

        <?php if ($message !== ''): ?>
        <div class="alert-ok"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <?php if ($erreur !== ''): ?>
        <div class="alert-err"><?= htmlspecialchars($erreur) ?></div>
        <?php endif; ?>

        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Date</th>
                    <th>Document &amp; Format</th>
                    <th>Pages intérieures &amp; Page de garde</th>
                    <th>Coût &amp; Délai</th>
                    <th>Statut &amp; Motif de refus</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($demandes)): ?>
                <tr>
                    <td colspan="7">
                        Aucune demande envoyée pour le moment.
                        <a href="<?= htmlspecialchars(urlApp('demandeur/simulateur.php')) ?>">Créer une demande</a>
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($demandes as $d): ?>
                <?php
                    $avecGarde = (int)($d['avec_page_garde'] ?? 0) === 1;
                    $modeGarde = (string)($d['mode_garde'] ?? 'aucune');
                    $labelGarde = $gardesOptions[$modeGarde]['label'] ?? ucfirst($modeGarde);

                    $nbPagesTotal = (int)($d['nb_pages'] ?? 1);
                    $pagesInterieures = isset($d['pages_interieures'])
                        ? (int)$d['pages_interieures']
                        : ($avecGarde ? max(0, $nbPagesTotal - 1) : $nbPagesTotal);
                    $nbExemplaires = max(1, (int)($d['nb_exemplaires'] ?? 1));
                    ?>
                <tr>
                    <td><?= (int)$d['id'] ?></td>
                    <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime((string)$d['date_creation']))) ?></td>
                    <td>
                        <strong><?= htmlspecialchars((string)$d['fichier_nom_original']) ?></strong><br>
                        <?= htmlspecialchars((string)$d['type_nom']) ?> —
                        <?= $d['mode_couleur'] === 'couleur' ? 'Couleur' : 'Noir &amp; Blanc' ?> —
                        <?= (int)$d['recto_verso'] === 1 ? 'Recto-Verso' : 'Recto simple' ?>
                    </td>
                    <td>
                        <strong>Pages intérieures :</strong> <?= $pagesInterieures ?> p.
                        (total saisi : <?= $nbPagesTotal ?> p.) &times; <?= $nbExemplaires ?> ex.<br>
                        <?php if ($avecGarde): ?>
                        <strong>Page de garde :</strong> séparée — <?= htmlspecialchars($labelGarde) ?>
                        <?php if (!empty($d['fichier_garde_nom_original'])): ?>
                        <br><small>Fichier garde :
                            <?= htmlspecialchars((string)$d['fichier_garde_nom_original']) ?></small>
                        <?php endif; ?>
                        <?php else: ?>
                        <strong>Page de garde :</strong> non séparée
                        <?php endif; ?>
                    </td>
                    <td>
                        <strong><?= number_format((float)$d['cout_estime'], 3) ?> DT</strong><br>
                        ~<?= htmlspecialchars((string)$d['delai_estime_heures']) ?> h
                    </td>
                    <td>
                        <span class="badge s-<?= htmlspecialchars((string)$d['statut']) ?>">
                            <?= htmlspecialchars($libellesStatut[$d['statut']] ?? (string)$d['statut']) ?>
                        </span>
                        <?php if ($d['statut'] === 'refusee'): ?>
                        <div class="alert-err" style="margin-top:8px;margin-bottom:0;padding:8px 10px;font-size:13px;">
                            <strong>Motif de refus :</strong>
                            <?= htmlspecialchars((string)($d['commentaire_imprimeur'] ?? 'Aucun motif précisé.')) ?>
                        </div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($d['statut'] === 'en_attente'): ?>
                        <form method="POST" data-confirm="Voulez-vous vraiment annuler cette demande ?">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
                            <input type="hidden" name="demande_id" value="<?= (int)$d['id'] ?>">
                            <button type="submit" name="action" value="annuler" class="btn btn-refuse">Annuler</button>
                        </form>
                        <?php else: ?>
                        <small>—</small>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
        <?php require_once __DIR__ . '/../includes/footer.php'; ?>