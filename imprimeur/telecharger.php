<?php
require_once __DIR__ . '/../auth/guard.php';
exigerImprimeur();

$demandeId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$demandeId) {
    http_response_code(400);
    exit('Identifiant de demande invalide.');
}

$typeFichier = ($_GET['type'] ?? 'document') === 'garde' ? 'garde' : 'document';
$modeAffichage = ($_GET['mode'] ?? 'telecharger') === 'apercevoir' ? 'inline' : 'attachment';

$stmt = $pdo->prepare("
    SELECT id, fichier_nom_original, fichier_stocke,
           fichier_garde_nom_original, fichier_garde_stocke, statut
    FROM demandes_impression
    WHERE id = :id
    LIMIT 1
");
$stmt->execute([':id' => $demandeId]);
$demande = $stmt->fetch();

if (!$demande) {
    http_response_code(404);
    exit('Demande introuvable.');
}

// Autoriser aussi 'en_attente' pour permettre la vérification avant acceptation/refus
if (!in_array($demande['statut'], ['en_attente', 'acceptee', 'imprimee'], true)) {
    http_response_code(403);
    exit('Accès refusé pour ce statut de demande.');
}

if ($typeFichier === 'garde') {
    $nomOriginal = (string)($demande['fichier_garde_nom_original'] ?? '');
    $nomStockeBrut = (string)($demande['fichier_garde_stocke'] ?? '');
} else {
    $nomOriginal = (string)($demande['fichier_nom_original'] ?? '');
    $nomStockeBrut = (string)($demande['fichier_stocke'] ?? '');
}

$uploadsDir = realpath(__DIR__ . '/../uploads');
$nomFichierStocke = basename($nomStockeBrut);
$cheminComplet = ($uploadsDir && $nomFichierStocke !== '')
    ? realpath($uploadsDir . DIRECTORY_SEPARATOR . $nomFichierStocke)
    : false;

if (
    $uploadsDir === false ||
    $cheminComplet === false ||
    strpos($cheminComplet, $uploadsDir . DIRECTORY_SEPARATOR) !== 0 ||
    !is_file($cheminComplet) ||
    !is_readable($cheminComplet)
) {
    http_response_code(404);
    exit('Fichier introuvable sur le serveur.');
}

$nomTelechargement = preg_replace('/[^\w.\- àâäéèêëîïôöùûüçÀÂÄÉÈÊËÎÏÔÖÙÛÜÇ]/u', '_', $nomOriginal);
if ($nomTelechargement === '' || $nomTelechargement === null) {
    $nomTelechargement = $nomFichierStocke;
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mimeType = $finfo->file($cheminComplet) ?: 'application/octet-stream';

if (ob_get_level() > 0) {
    ob_end_clean();
}

header('X-Content-Type-Options: nosniff');
header('Content-Type: ' . $mimeType);
header('Content-Disposition: ' . $modeAffichage . '; filename="' . str_replace('"', '', $nomTelechargement) . '"');
header('Content-Length: ' . (string)filesize($cheminComplet));
header('Cache-Control: private, max-age=0, must-revalidate');
header('Pragma: public');

readfile($cheminComplet);
exit;