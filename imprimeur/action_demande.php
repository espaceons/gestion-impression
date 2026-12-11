<!-- (Endpoint dédié aux actions POST de l'imprimeur) -->
<!-- Centralise les transitions accepter, refuser (avec motif obligatoire) et marquer_imprimee, puis redirige vers imprimeur/dashboard.php avec un message flash en session. -->


<?php
require_once __DIR__ . '/../auth/guard.php';
exigerImprimeur();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . urlApp('imprimeur/dashboard.php'));
    exit;
}

if (!verifierCsrf($_POST['csrf_token'] ?? null)) {
    $_SESSION['flash_error'] = 'Jeton de sécurité invalide. Veuillez recharger la page.';
    header('Location: ' . urlApp('imprimeur/dashboard.php'));
    exit;
}

$imprimeurId = (int)$_SESSION['user_id'];
$demandeId = filter_input(INPUT_POST, 'demande_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$action = (string)($_POST['action'] ?? '');

if ($demandeId <= 0) {
    $_SESSION['flash_error'] = 'Identifiant de demande invalide.';
    header('Location: ' . urlApp('imprimeur/dashboard.php'));
    exit;
}

if ($action === 'accepter') {
    $stmt = $pdo->prepare("
        UPDATE demandes_impression
        SET statut = 'acceptee',
            imprimeur_id = :imprimeur_id,
            date_traitement = NOW(),
            commentaire_imprimeur = NULL
        WHERE id = :id AND statut = 'en_attente'
    ");
    $stmt->execute([
        ':imprimeur_id' => $imprimeurId,
        ':id' => $demandeId,
    ]);
    $_SESSION['flash_message'] = $stmt->rowCount() > 0
        ? "Demande #{$demandeId} acceptée. Vous pouvez télécharger le document."
        : "Impossible d'accepter la demande #{$demandeId} (statut non en attente).";
} elseif ($action === 'refuser') {
    $motif = trim((string)($_POST['commentaire_imprimeur'] ?? ''));
    if ($motif === '') {
        $_SESSION['flash_error'] = "Veuillez saisir un motif de refus pour la demande #{$demandeId}.";
    } else {
        $stmt = $pdo->prepare("
            UPDATE demandes_impression
            SET statut = 'refusee',
                imprimeur_id = :imprimeur_id,
                date_traitement = NOW(),
                commentaire_imprimeur = :motif
            WHERE id = :id AND statut = 'en_attente'
        ");
        $stmt->execute([
            ':imprimeur_id' => $imprimeurId,
            ':motif' => $motif,
            ':id' => $demandeId,
        ]);
        $_SESSION['flash_message'] = $stmt->rowCount() > 0
            ? "Demande #{$demandeId} refusée."
            : "Impossible de refuser la demande #{$demandeId} (statut non en attente).";
    }
} elseif ($action === 'marquer_imprimee') {
    $stmt = $pdo->prepare("
        UPDATE demandes_impression
        SET statut = 'imprimee',
            imprimeur_id = :imprimeur_id,
            date_traitement = NOW()
        WHERE id = :id AND statut = 'acceptee'
    ");
    $stmt->execute([
        ':imprimeur_id' => $imprimeurId,
        ':id' => $demandeId,
    ]);
    $_SESSION['flash_message'] = $stmt->rowCount() > 0
        ? "Demande #{$demandeId} marquée comme imprimée."
        : "Impossible de marquer la demande #{$demandeId} comme imprimée.";
} else {
    $_SESSION['flash_error'] = 'Action non reconnue.';
}

header('Location: ' . urlApp('imprimeur/dashboard.php'));
exit;