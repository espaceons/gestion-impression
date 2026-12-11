<?php
require_once __DIR__ . '/../auth/guard.php';
exigerDemandeur();

header('Content-Type: application/json; charset=utf-8');

function compterPagesPdf(string $cheminFichier): int
{
    $contenu = @file_get_contents($cheminFichier);
    if ($contenu === false || $contenu === '') {
        return 0;
    }

    // Méthode 1 : entrée /Count dans le catalogue /Pages
    if (preg_match_all('/\/Type\s*\/Pages\b[^>]*?\/Count\s+(\d+)/s', $contenu, $counts) && !empty($counts[1])) {
        $maxCount = max(array_map('intval', $counts[1]));
        if ($maxCount > 0) {
            return $maxCount;
        }
    }

    // Méthode 2 : comptage des objets /Page individuels (hors /Pages)
    preg_match_all('/\/Type\s*\/Page\b(?!s)/', $contenu, $matches);
    if (!empty($matches[0])) {
        return count($matches[0]);
    }

    preg_match_all('/\/Page\b(?!s)/', $contenu, $fallback);
    return count($fallback[0]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifierCsrf($_POST['csrf_token'] ?? null)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Requête invalide.']);
    exit;
}

if (!isset($_FILES['document']) || (int)($_FILES['document']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    echo json_encode(['ok' => false, 'message' => 'Aucun fichier reçu.']);
    exit;
}

$tmpName = (string)$_FILES['document']['tmp_name'];
$ext = strtolower(pathinfo((string)$_FILES['document']['name'], PATHINFO_EXTENSION));
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($tmpName) ?: '';

if ($ext !== 'pdf' || ($mime !== 'application/pdf' && $mime !== 'application/octet-stream')) {
    echo json_encode([
        'ok' => false,
        'message' => 'Comptage automatique pour PDF ; saisissez le nombre de pages.',
    ]);
    exit;
}

$nbPages = compterPagesPdf($tmpName);
if ($nbPages <= 0) {
    echo json_encode([
        'ok' => false,
        'message' => 'PDF compressé ou non standard : saisissez le nombre de pages.',
    ]);
    exit;
}

echo json_encode([
    'ok' => true,
    'nb_pages' => $nbPages,
]);