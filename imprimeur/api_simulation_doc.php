<?php
require_once __DIR__ . '/../config/database.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

$estAdmin = !empty($_SESSION['user_id']) && (strtolower(trim((string)($_SESSION['role'] ?? ''))) === 'admin');

$dossierSimulations = __DIR__ . '/../storage/simulations';
if (!is_dir($dossierSimulations)) {
    mkdir($dossierSimulations, 0750, true);
}

$fichierIndex = $dossierSimulations . '/index.json';
if (!file_exists($fichierIndex)) {
    file_put_contents($fichierIndex, json_encode([], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

// Lecture réservée à l'administrateur uniquement
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (!$estAdmin) {
        http_response_code(403);
        echo json_encode(['error' => 'Accès réservé à l\'administrateur.']);
        exit;
    }

    $liste = json_decode((string)file_get_contents($fichierIndex), true);
    echo json_encode(['documents' => is_array($liste) ? $liste : []], JSON_UNESCAPED_UNICODE);
    exit;
}

// Dépôt / récupération d'un document de simulation : accessible au visiteur non connecté
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_FILES['document']) || (int)$_FILES['document']['error'] !== UPLOAD_ERR_OK) {
        http_response_code(400);
        echo json_encode(['error' => 'Aucun fichier valide reçu.']);
        exit;
    }

    $maxTaille = 25 * 1024 * 1024; // 25 Mo
    if ((int)$_FILES['document']['size'] > $maxTaille) {
        http_response_code(400);
        echo json_encode(['error' => 'Fichier trop volumineux (max 25 Mo).']);
        exit;
    }

    $nomOriginal = basename((string)$_FILES['document']['name']);
    $ext = strtolower(pathinfo($nomOriginal, PATHINFO_EXTENSION));
    $extensionsAutorisees = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];

    if (!in_array($ext, $extensionsAutorisees, true)) {
        http_response_code(400);
        echo json_encode(['error' => 'Format de fichier non autorisé.']);
        exit;
    }

    $idDoc = bin2hex(random_bytes(8));
    $nomStocke = $idDoc . '.' . $ext;
    $cheminCible = $dossierSimulations . '/' . $nomStocke;

    if (!move_uploaded_file($_FILES['document']['tmp_name'], $cheminCible)) {
        http_response_code(500);
        echo json_encode(['error' => 'Impossible d\'enregistrer le document.']);
        exit;
    }

    $liste = json_decode((string)file_get_contents($fichierIndex), true);
    if (!is_array($liste)) {
        $liste = [];
    }

    $entry = [
        'id'            => $idDoc,
        'nom_original'  => $nomOriginal,
        'nom_stocke'    => $nomStocke,
        'taille_octets' => (int)$_FILES['document']['size'],
        'format'        => preg_replace('/[^A-Za-z0-9_-]/', '', (string)($_POST['format'] ?? 'A4')) ?: 'A4',
        'pages'         => max(1, (int)($_POST['pages'] ?? 1)),
        'exemplaires'   => max(1, (int)($_POST['exemplaires'] ?? 1)),
        'cout_estime'   => preg_replace('/[^0-9.,]/', '', (string)($_POST['cout_estime'] ?? '0.000')) ?: '0.000',
        'origine'       => $estAdmin ? 'admin' : 'visiteur_anonyme',
        'date_ajout'    => date('Y-m-d H:i:s'),
    ];

    array_unshift($liste, $entry);
    file_put_contents($fichierIndex, json_encode($liste, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

    echo json_encode([
        'ok'       => true,
        'document' => [
            'id'           => $entry['id'],
            'nom_original' => $entry['nom_original'],
            'format'       => $entry['format'],
            'pages'        => $entry['pages'],
            'exemplaires'  => $entry['exemplaires'],
            'cout_estime'  => $entry['cout_estime'],
            'date_ajout'   => $entry['date_ajout'],
        ],
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Méthode non autorisée.']);