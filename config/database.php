<?php
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (string)$_SERVER['SERVER_PORT'] === '443');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

$dbHost = '127.0.0.1';
$dbPort = '3306'; // Modifiez si votre MySQL utilise un autre port (ex. 3307)
$dbName = 'gestion_impression';
$dbUser = 'root';
$dbPass = '';

try {
    $pdo = new PDO(
        "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4",
        $dbUser,
        $dbPass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    die('Erreur de connexion MySQL : ' . htmlspecialchars($e->getMessage()));
}

/**
 * Construit une URL valide même si le projet est dans un sous-dossier.
 */
function urlApp(string $cheminRelatif): string
{
    $cheminNettoye = ltrim($cheminRelatif, '/');
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';

    if (preg_match('#^(.*?)/(auth|demandeur|imprimeur|admin|config)/#', $scriptName, $matches)) {
        $base = $matches[1];
        return ($base === '' ? '' : $base) . '/' . $cheminNettoye;
    }

    return '/' . $cheminNettoye;
}

/**
 * Options de finition/impression de la page de garde (séparée du document).
 */
function tarifsPageDeGarde(): array
{
    return [
        'aucune'     => ['label' => 'Sans page de garde séparée', 'prix' => 0.000, 'temps_h' => 0.00],
        'laser'      => ['label' => 'Page de garde — Impression Laser', 'prix' => 0.250, 'temps_h' => 0.05],
        'encre'      => ['label' => 'Page de garde — Impression Jet d\'encre', 'prix' => 0.200, 'temps_h' => 0.08],
        'photo'      => ['label' => 'Page de garde — Papier Photo', 'prix' => 0.650, 'temps_h' => 0.10],
        'plastifiee' => ['label' => 'Page de garde — Plastifiée', 'prix' => 0.900, 'temps_h' => 0.12],
    ];
}

function calculerDevisImpression(
    array $typeRow,
    string $modeCouleur,
    bool $rectoVerso,
    int $nbPages,
    int $nbExemplaires,
    bool $avecPageGarde = false,
    string $modeGarde = 'aucune'
): array {
    $nbPages = max(1, $nbPages);
    $nbExemplaires = max(1, $nbExemplaires);
    $gardes = tarifsPageDeGarde();

    if (!$avecPageGarde || !isset($gardes[$modeGarde]) || $modeGarde === 'aucune') {
        $modeGarde = 'aucune';
        $pagesGarde = 0;
        $pagesInterieures = $nbPages;
    } else {
        $pagesGarde = 1;
        $pagesInterieures = max(0, $nbPages - 1);
    }

    $prixUnitairePage = ($modeCouleur === 'couleur')
        ? (float)$typeRow['prix_couleur_page']
        : (float)$typeRow['prix_nb_page'];

    if ($rectoVerso) {
        $prixUnitairePage *= 0.90;
    }

    $totalPagesInterieures = $pagesInterieures * $nbExemplaires;
    $totalPagesGarde = $pagesGarde * $nbExemplaires;

    $coutInterieur = $totalPagesInterieures * $prixUnitairePage;
    $coutGarde = $totalPagesGarde * (float)$gardes[$modeGarde]['prix'];
    $fraisFinitionTotal = (float)$typeRow['frais_finition'] * $nbExemplaires;

    $coutEstime = round($coutInterieur + $coutGarde + $fraisFinitionTotal, 3);

    $vitesse = max(1, (int)$typeRow['vitesse_par_heure']);
    $delaiBase = (float)$typeRow['delai_base_heures'];
    $tempsGarde = $totalPagesGarde * (float)$gardes[$modeGarde]['temps_h'];
    $delaiEstimeHeures = round($delaiBase + ($totalPagesInterieures / $vitesse) + $tempsGarde, 2);

    return [
        'cout_estime' => $coutEstime,
        'cout_interieur' => round($coutInterieur, 3),
        'cout_garde' => round($coutGarde, 3),
        'delai_estime_heures' => $delaiEstimeHeures,
        'pages_interieures' => $pagesInterieures,
        'pages_garde' => $pagesGarde,
        'total_pages' => $totalPagesInterieures + $totalPagesGarde,
    ];
}