<?php
require_once __DIR__ . '/../auth/guard.php';

if (empty($_SESSION['user_id']) || (string)($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Accès refusé : réservé à l\'administrateur.');
}

$id = preg_replace('/[^a-f0-9]/', '', (string)($_GET['id'] ?? ''));
if ($id === '') {
    http_response_code(400);
    exit('Identifiant invalide.');
}

$dossierSimulations = realpath(__DIR__ . '/../storage/simulations');
$fichierIndex = $dossierSimulations ? $dossierSimulations . '/index.json' : '';

if (!$dossierSimulations || !file_exists($fichierIndex)) {
    http_response_code(404);
    exit('Aucun document disponible.');
}

$liste = json_decode((string)file_get_contents($fichierIndex), true);
$docTrouve = null;
if (is_array($liste)) {
    foreach ($liste as $item) {
        if (($item['id'] ?? '') === $id) {
            $docTrouve = $item;
            break;
        }
    }
}

if (!$docTrouve) {
    http_response_code(404);
    exit('Document introuvable.');
}

$cheminFichier = realpath($dossierSimulations . '/' . basename((string)$docTrouve['nom_stocke']));
if (!$cheminFichier || strpos($cheminFichier, $dossierSimulations) !== 0 || !file_exists($cheminFichier)) {
    http_response_code(404);
    exit('Fichier physique introuvable.');
}

$nomTelechargement = preg_replace('/[^A-Za-z0-9._-]/', '_', (string)($docTrouve['nom_original'] ?? 'document'));
header('Content-Description: File Transfer');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $nomTelechargement . '"');
header('Content-Length: ' . filesize($cheminFichier));
readfile($cheminFichier);
exit;