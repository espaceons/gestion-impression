<!-- (Simulation coût/délai + Page de garde séparée + Envoi sécurisé) -->
<?php
require_once __DIR__ . '/../auth/guard.php';
exigerDemandeur();

$demandeurId = (int)$_SESSION['user_id'];
$message = '';
$erreur = '';

$stmtTypes = $pdo->query("SELECT * FROM types_impression ORDER BY id ASC");
$typesImpression = $stmtTypes->fetchAll();
$typesParCode = [];
foreach ($typesImpression as $row) {
    $typesParCode[(string)$row['code']] = $row;
}

$gardesDisponibles = tarifsPageDeGarde();

$codeSelectionne = $_POST['type_code'] ?? ($typesImpression[0]['code'] ?? 'A4');
$modeCouleur = $_POST['mode_couleur'] ?? 'nb';
$rectoVerso = !empty($_POST['recto_verso']);
$avecPageGarde = !empty($_POST['avec_page_garde']);
$modeGarde = $_POST['mode_garde'] ?? 'laser';
if (!isset($gardesDisponibles[$modeGarde]) || $modeGarde === 'aucune') {
    $modeGarde = 'laser';
}
$nbPages = max(1, (int)($_POST['nb_pages'] ?? 1));
$nbExemplaires = max(1, (int)($_POST['nb_exemplaires'] ?? 1));

function enregistrerFichierUpload(array $file, string $uploadsDir, array $extensionsAutorisees, array $mimesAutorises, string &$errOut): ?array
{
    $uploadErr = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($uploadErr !== UPLOAD_ERR_OK) {
        $errOut = 'Erreur lors du transfert du fichier (code ' . $uploadErr . ').';
        return null;
    }
    if ((int)$file['size'] <= 0 || (int)$file['size'] > 25 * 1024 * 1024) {
        $errOut = 'La taille du fichier doit être comprise entre 1 octet et 25 Mo.';
        return null;
    }

    $nomOriginal = basename((string)$file['name']);
    $ext = strtolower(pathinfo($nomOriginal, PATHINFO_EXTENSION));
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeReel = $finfo->file((string)$file['tmp_name']) ?: '';

    if (!in_array($ext, $extensionsAutorisees, true) || !in_array($mimeReel, $mimesAutorises, true)) {
        $errOut = 'Format de fichier non autorisé (PDF, DOC, DOCX, JPG, PNG uniquement).';
        return null;
    }

    $fichierStocke = bin2hex(random_bytes(16)) . '.' . $ext;
    $destination = $uploadsDir . DIRECTORY_SEPARATOR . $fichierStocke;

    if (!move_uploaded_file((string)$file['tmp_name'], $destination)) {
        $errOut = 'Impossible d\'enregistrer le fichier sur le serveur.';
        return null;
    }

    return [
        'nom_original' => $nomOriginal,
        'stocke' => $fichierStocke,
        'chemin' => $destination,
        'ext' => $ext,
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifierCsrf($_POST['csrf_token'] ?? null)) {
        $erreur = 'Jeton de sécurité invalide. Veuillez recharger la page.';
    } else {
        $codeSelectionne = (string)($_POST['type_code'] ?? '');
        $modeCouleur = in_array($_POST['mode_couleur'] ?? 'nb', ['nb', 'couleur'], true)
            ? (string)$_POST['mode_couleur']
            : 'nb';
        $rectoVerso = isset($_POST['recto_verso']);
        $avecPageGarde = isset($_POST['avec_page_garde']);
        $modeGarde = $avecPageGarde ? (string)($_POST['mode_garde'] ?? 'laser') : 'aucune';
        if (!isset($gardesDisponibles[$modeGarde])) {
            $modeGarde = $avecPageGarde ? 'laser' : 'aucune';
        }

        $nbPages = filter_input(INPUT_POST, 'nb_pages', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10000]]) ?: 0;
        $nbExemplaires = filter_input(INPUT_POST, 'nb_exemplaires', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10000]]) ?: 0;

        $uploadsDir = realpath(__DIR__ . '/../uploads');
        $extensionsAutorisees = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
        $mimesAutorises = [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'image/jpeg',
            'image/png',
        ];

        if (!isset($typesParCode[$codeSelectionne])) {
            $erreur = 'Type d\'impression invalide.';
        } elseif ($nbPages <= 0 || $nbExemplaires <= 0) {
            $erreur = 'Le nombre de pages et d\'exemplaires doit être supérieur ou égal à 1.';
        } elseif ($uploadsDir === false || !is_writable($uploadsDir)) {
            $erreur = 'Le dossier uploads/ est inaccessible en écriture.';
        } elseif (!isset($_FILES['document']) || !is_array($_FILES['document'])) {
            $erreur = 'Veuillez sélectionner le document principal à imprimer.';
        } elseif ($avecPageGarde && (!isset($_FILES['fichier_garde']) || (int)($_FILES['fichier_garde']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE)) {
            $erreur = 'Veuillez sélectionner le fichier séparé de la page de garde.';
        } else {
            $errDoc = '';
            $docInfo = enregistrerFichierUpload($_FILES['document'], $uploadsDir, $extensionsAutorisees, $mimesAutorises, $errDoc);

            if (!$docInfo) {
                $erreur = $errDoc;
            } else {
                $gardeInfo = null;
                if ($avecPageGarde) {
                    $errGarde = '';
                    $gardeInfo = enregistrerFichierUpload($_FILES['fichier_garde'], $uploadsDir, $extensionsAutorisees, $mimesAutorises, $errGarde);
                    if (!$gardeInfo) {
                        @unlink($docInfo['chemin']);
                        $erreur = 'Page de garde : ' . $errGarde;
                    }
                }

                if ($erreur === '') {
                    // Détection automatique du nombre de pages si le document principal est un PDF
                    if ($docInfo['ext'] === 'pdf') {
                        $contenuPdf = @file_get_contents($docInfo['chemin']);
                        if ($contenuPdf !== false) {
                            $pagesDetectees = 0;
                            if (preg_match_all('/\/Type\s*\/Pages\b[^>]*?\/Count\s+(\d+)/s', $contenuPdf, $counts) && !empty($counts[1])) {
                                $pagesDetectees = max(array_map('intval', $counts[1]));
                            }
                            if ($pagesDetectees <= 0 && preg_match_all('/\/Type\s*\/Page\b(?!s)/', $contenuPdf, $mPages)) {
                                $pagesDetectees = count($mPages[0]);
                            }
                            if ($pagesDetectees > 0) {
                                $nbPages = $pagesDetectees;
                            }
                        }
                    }

                    $devis = calculerDevisImpression(
                        $typesParCode[$codeSelectionne],
                        $modeCouleur,
                        $rectoVerso,
                        $nbPages,
                        $nbExemplaires,
                        $avecPageGarde,
                        $modeGarde
                    );

                    $stmtInsert = $pdo->prepare("
                        INSERT INTO demandes_impression (
                            demandeur_id, type_code, mode_couleur, recto_verso,
                            avec_page_garde, mode_garde, pages_interieures,
                            nb_pages, nb_exemplaires, cout_estime, delai_estime_heures,
                            fichier_nom_original, fichier_stocke,
                            fichier_garde_nom_original, fichier_garde_stocke, statut
                        ) VALUES (
                            :demandeur_id, :type_code, :mode_couleur, :recto_verso,
                            :avec_page_garde, :mode_garde, :pages_interieures,
                            :nb_pages, :nb_exemplaires, :cout_estime, :delai_estime_heures,
                            :fichier_nom_original, :fichier_stocke,
                            :fichier_garde_nom_original, :fichier_garde_stocke, 'en_attente'
                        )
                    ");
                    $stmtInsert->execute([
                        ':demandeur_id' => $demandeurId,
                        ':type_code' => $codeSelectionne,
                        ':mode_couleur' => $modeCouleur,
                        ':recto_verso' => $rectoVerso ? 1 : 0,
                        ':avec_page_garde' => $avecPageGarde ? 1 : 0,
                        ':mode_garde' => $modeGarde,
                        ':pages_interieures' => $devis['pages_interieures'],
                        ':nb_pages' => $nbPages,
                        ':nb_exemplaires' => $nbExemplaires,
                        ':cout_estime' => $devis['cout_estime'],
                        ':delai_estime_heures' => $devis['delai_estime_heures'],
                        ':fichier_nom_original' => $docInfo['nom_original'],
                        ':fichier_stocke' => $docInfo['stocke'],
                        ':fichier_garde_nom_original' => $gardeInfo ? $gardeInfo['nom_original'] : null,
                        ':fichier_garde_stocke' => $gardeInfo ? $gardeInfo['stocke'] : null,
                    ]);

                    $message = 'Demande envoyée avec succès ! ' . $nbPages . ' page(s) intérieure(s)'
                        . ($avecPageGarde ? ' + 1 page de garde séparée' : '')
                        . ' — Coût estimé : ' . number_format((float)$devis['cout_estime'], 3)
                        . ' DT — Délai estimé : ~' . $devis['delai_estime_heures'] . ' h.';
                }
            }
        }
    }
}

$extraScripts = [urlApp('assets/js/simulateur.js')];
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <title>Simulateur &amp; Demande d'impression</title>
    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('assets/css/app.css')) ?>">
</head>

<body>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>
    <main class="container" id="simulateur-app"
        data-tarifs="<?= htmlspecialchars(json_encode($typesImpression, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>"
        data-gardes="<?= htmlspecialchars(json_encode($gardesDisponibles, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>"
        data-url-comptage="<?= htmlspecialchars(urlApp('demandeur/compter_pages.php'), ENT_QUOTES, 'UTF-8') ?>">
        <div class="card">
            <h2>Simulateur automatique de coût &amp; délai et dépôt de document</h2>

            <?php if ($message !== ''): ?>
            <div class="alert-ok"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>

            <?php if ($erreur !== ''): ?>
            <div class="alert-err"><?= htmlspecialchars($erreur) ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">

                <div class="group">
                    <label for="document">Document principal à imprimer (PDF, DOC, DOCX, JPG, PNG — max 25 Mo)</label>
                    <input type="file" id="document" name="document" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" required>
                    <small id="info-pages-auto">Pour un PDF, le nombre total de pages s'affiche automatiquement dès la
                        sélection.</small>
                </div>

                <div class="group">
                    <label for="type_code">Type d'impression (document intérieur)</label>
                    <select id="type_code" name="type_code" required>
                        <?php foreach ($typesImpression as $t): ?>
                        <option value="<?= htmlspecialchars((string)$t['code']) ?>"
                            <?= $codeSelectionne === (string)$t['code'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars((string)$t['nom']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="group">
                    <label for="mode_couleur">Mode d'impression (document intérieur)</label>
                    <select id="mode_couleur" name="mode_couleur">
                        <option value="nb" <?= $modeCouleur === 'nb' ? 'selected' : '' ?>>Noir &amp; Blanc</option>
                        <option value="couleur" <?= $modeCouleur === 'couleur' ? 'selected' : '' ?>>Couleur</option>
                    </select>
                </div>

                <div class="group">
                    <label>
                        <input type="checkbox" id="recto_verso" name="recto_verso" value="1"
                            <?= $rectoVerso ? 'checked' : '' ?>>
                        Recto-Verso (-10% sur le tarif par page intérieure)
                    </label>
                </div>

                <div class="group">
                    <label>
                        <input type="checkbox" id="avec_page_garde" name="avec_page_garde" value="1"
                            <?= $avecPageGarde ? 'checked' : '' ?>>
                        Séparer la page de garde du reste du document
                    </label>
                </div>

                <div class="group" id="options-page-garde"
                    style="display:none;background:#f8fafc;padding:12px;border:1px solid #cbd5e1;border-radius:6px;">
                    <div class="group">
                        <label for="mode_garde">Impression / finition de la page de garde</label>
                        <select id="mode_garde" name="mode_garde">
                            <?php foreach ($gardesDisponibles as $codeG => $optG): ?>
                            <?php if ($codeG === 'aucune') continue; ?>
                            <option value="<?= htmlspecialchars($codeG) ?>"
                                <?= $modeGarde === $codeG ? 'selected' : '' ?>>
                                <?= htmlspecialchars($optG['label']) ?> (+<?= number_format((float)$optG['prix'], 3) ?>
                                DT / garde)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="group" style="margin-bottom:0;">
                        <label for="fichier_garde">Fichier séparé de la page de garde (PDF, DOC, DOCX, JPG, PNG)</label>
                        <input type="file" id="fichier_garde" name="fichier_garde"
                            accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                    </div>
                </div>

                <div class="group">
                    <label for="nb_pages">Nombre total de pages par exemplaire</label>
                    <input type="number" id="nb_pages" name="nb_pages" min="1" max="10000" value="<?= (int)$nbPages ?>"
                        required>
                </div>

                <div class="group">
                    <label for="nb_exemplaires">Nombre d'exemplaires</label>
                    <input type="number" id="nb_exemplaires" name="nb_exemplaires" min="1" max="10000"
                        value="<?= (int)$nbExemplaires ?>" required>
                </div>

                <div class="simu-box">
                    <strong>Simulation automatique :</strong><br>
                    Total unités : <span id="simu-total-pages">0</span> (<span id="simu-detail-pages">0</span>)<br>
                    Sous-total document intérieur : <span id="simu-cout-interieur">0.000</span> DT<br>
                    Sous-total page de garde : <span id="simu-cout-garde">0.000</span> DT<br>
                    Coût total estimé : <strong><span id="simu-cout">0.000</span> DT</strong><br>
                    Délai estimé : <strong>~<span id="simu-delai">0.00</span> h</strong>
                </div>

                <button type="submit" class="btn btn-primary">Envoyer la demande d'impression</button>
            </form>
        </div>
        <?php require_once __DIR__ . '/../includes/footer.php'; ?>