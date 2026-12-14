<?php
require_once __DIR__ . '/config/database.php';

// 1. Formats et tarifs depuis MySQL
$stmtTypes = $pdo->query("SELECT * FROM types_impression ORDER BY id ASC");
$typesVitrine = $stmtTypes->fetchAll();

// 2. Statistiques dynamiques
$nbCommandesImprimees = 0;
try {
    $stmtStats = $pdo->query("SELECT COUNT(*) FROM demandes_impression WHERE statut IN ('acceptee', 'imprimee')");
    $nbCommandesImprimees = (int)$stmtStats->fetchColumn();
} catch (PDOException $e) {
    $nbCommandesImprimees = 0;
}

// 3. Options de page de garde séparée
$gardesVitrine = function_exists('tarifsPageDeGarde') ? tarifsPageDeGarde() : [
    'aucune'    => ['label' => 'Sans page de garde séparée', 'prix' => 0.000, 'temps_h' => 0.0],
    'laser'     => ['label' => 'Impression Laser (carte / papier épais)', 'prix' => 0.350, 'temps_h' => 0.05],
    'encre'     => ['label' => 'Jet d\'encre haute résolution', 'prix' => 0.450, 'temps_h' => 0.08],
    'photo'     => ['label' => 'Papier photo glacé / satiné', 'prix' => 0.800, 'temps_h' => 0.10],
    'plastifie' => ['label' => 'Plastifiée à chaud', 'prix' => 1.100, 'temps_h' => 0.15],
];

// 4. Options de reliure
$optionsReliure = function_exists('optionsReliureImpression') ? optionsReliureImpression() : [
    'aucune'      => ['label' => 'Aucune reliure supplémentaire', 'prix' => 0.000, 'temps_h' => 0.00],
    'agrafee'     => ['label' => 'Piqûre à cheval / agrafage', 'prix' => 0.300, 'temps_h' => 0.10],
    'spirale'     => ['label' => 'Reliure spirale plastique / métal', 'prix' => 1.200, 'temps_h' => 0.25],
    'thermocolle' => ['label' => 'Dos carré collé (thermocolle)', 'prix' => 2.500, 'temps_h' => 0.50],
];

// 5. Options de délai / urgence
$optionsUrgence = function_exists('optionsDelaiImpression') ? optionsDelaiImpression() : [
    'normal'  => ['label' => 'Standard (cadence atelier)', 'facteur_delai' => 1.0, 'majoration_pct' => 0],
    'express' => ['label' => 'Express (+20 %, délai réduit)', 'facteur_delai' => 0.6, 'majoration_pct' => 20],
];

// 6. Session utilisateur
$estConnecte = !empty($_SESSION['user_id']) && !empty($_SESSION['role']);
$roleActuel = strtolower(trim((string)($_SESSION['role'] ?? '')));

// 7. Icônes formats
$iconesFormats = [
    'A4'        => '📄',
    'A5'        => '📑',
    'ENVELOPPE' => '✉️',
    'LIVRE'     => '📚',
    'CARNET'    => '📓',
];

// 8. Destination commande
$urlCommandeCible = urlApp(
    ($estConnecte && $roleActuel === 'demandeur')
        ? 'demandeur/simulateur.php'
        : 'auth/login.php'
);
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Studio Impression &amp; Devis Instantané</title>
    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('assets/css/app.css')) ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('assets/css/vitrine.css')) ?>">
    <style>
        .studio-banner {
            display: grid;
            grid-template-columns: 1.35fr 0.9fr;
            gap: 24px;
            align-items: center;
            background: linear-gradient(125deg, #0b132b 0%, #1c2541 55%, #1d4ed8 100%);
            color: #ffffff;
            border-radius: 20px;
            padding: 36px 32px;
            margin-bottom: 28px;
            box-shadow: 0 20px 40px rgba(11, 19, 43, 0.18);
        }

        .studio-banner h1 {
            margin: 10px 0 12px;
            font-size: clamp(24px, 3.2vw, 36px);
            line-height: 1.2;
        }

        .studio-banner p {
            margin: 0 0 20px;
            color: #dbeafe;
            font-size: 15px;
        }

        .studio-tag {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 999px;
            background: rgba(59, 130, 246, 0.25);
            border: 1px solid rgba(147, 197, 253, 0.45);
            font-size: 12px;
            font-weight: 700;
            color: #eff6ff;
        }

        .studio-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }

        .studio-highlight-box {
            background: rgba(255, 255, 255, 0.09);
            border: 1px solid rgba(255, 255, 255, 0.18);
            border-radius: 16px;
            padding: 20px;
            backdrop-filter: blur(6px);
        }

        .studio-highlight-box h2 {
            margin: 0 0 12px;
            font-size: 16px;
            color: #ffffff;
        }

        .studio-perk-list {
            list-style: none;
            padding: 0;
            margin: 0;
            display: grid;
            gap: 10px;
            font-size: 13.5px;
            color: #e2e8f0;
        }

        @media (max-width: 860px) {
            .studio-banner {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>
    <?php require_once __DIR__ . '/includes/navbar.php'; ?>

    <main class="container" id="vitrine-app"
        data-tarifs="<?= htmlspecialchars(json_encode($typesVitrine, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>"
        data-gardes="<?= htmlspecialchars(json_encode($gardesVitrine, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>"
        data-reliures="<?= htmlspecialchars(json_encode($optionsReliure, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>"
        data-urgences="<?= htmlspecialchars(json_encode($optionsUrgence, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>">

        <!-- EN-TÊTE STUDIO -->
        <section class="studio-banner">
            <div>
                <span class="studio-tag">ATELIER NUMÉRIQUE &amp; FINITIONS</span>
                <h1>Imprimez vos documents en quelques clics avec estimation claire en DT</h1>
                <p>
                    Déposez votre fichier PDF, Word ou image, ajustez le format, la couleur, la page de garde
                    séparée et la reliure, puis visualisez immédiatement le coût et le délai de fabrication.
                </p>
                <div class="studio-actions">
                    <?php if ($estConnecte && $roleActuel === 'demandeur'): ?>
                        <a href="<?= htmlspecialchars(urlApp('demandeur/simulateur.php')) ?>" class="btn-hero-primary">
                            Nouvelle demande d'impression
                        </a>
                        <a href="<?= htmlspecialchars(urlApp('demandeur/mes_demandes.php')) ?>" class="btn-hero-secondary">
                            Mes commandes
                        </a>
                    <?php elseif ($estConnecte && in_array($roleActuel, ['imprimeur', 'admin'], true)): ?>
                        <a href="<?= htmlspecialchars(urlApp('imprimeur/dashboard.php')) ?>" class="btn-hero-primary">
                            Tableau de bord atelier
                        </a>
                        <?php if ($roleActuel === 'admin'): ?>
                            <a href="<?= htmlspecialchars(urlApp('imprimeur/documents_simules.php')) ?>"
                                class="btn-hero-secondary">
                                Documents simulés
                            </a>
                        <?php endif; ?>
                    <?php else: ?>
                        <a href="#sim-complet" class="btn-hero-primary">
                            Tester le simulateur
                        </a>
                        <a href="<?= htmlspecialchars(urlApp('auth/login.php')) ?>" class="btn-hero-secondary">
                            Se connecter
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="studio-highlight-box">
                <h2>En un coup d'œil</h2>
                <ul class="studio-perk-list">
                    <li>📐 <strong><?= count($typesVitrine) ?> formats actifs</strong> dans la grille tarifaire</li>
                    <li>🔄 <strong>-10 %</strong> sur les pages intérieures en Recto-Verso</li>
                    <li>🛡️ <strong>4 finitions de garde</strong> : Laser, Encre, Photo, Plastifiée</li>
                    <li>📦
                        <strong><?= $nbCommandesImprimees > 0 ? $nbCommandesImprimees . ' commandes traitées' : 'Traitement direct' ?></strong>
                        en atelier
                    </li>
                </ul>
            </div>
        </section>

        <!-- SIMULATEUR EN DIRECT -->
        <section class="quick-sim-card" id="sim-complet">
            <div class="section-header" style="margin-top:0;">
                <div>
                    <h2>Simulateur de devis &amp; dépôt de fichier</h2>
                    <p>Comptage automatique des pages PDF et DOCX, calcul instantané et récupération anonyme du fichier
                        de simulation.</p>
                </div>
            </div>

            <div class="sim-presets-bar">
                <span class="sim-live-pill">⚡ Mode interactif</span>
                <button type="button" class="sim-preset-btn" data-preset="rapport">📘 Rapport A4 (30 p. ·
                    Spirale)</button>
                <button type="button" class="sim-preset-btn" data-preset="flyer">🎨 Brochure Couleur (10 ex.)</button>
                <button type="button" class="sim-preset-btn" data-preset="express">🚀 Commande Express</button>
            </div>

            <div class="quick-sim-grid">
                <div class="group sim-full-row" style="margin-bottom:0;">
                    <label for="v_fichier">Document à imprimer (PDF, DOC, DOCX, JPG, PNG — max 25 Mo)</label>
                    <input type="file" id="v_fichier" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,application/pdf,image/*">
                    <small id="v_fichier_info" class="sim-file-info">
                        Aucun fichier sélectionné — valeur par défaut utilisée (modifiable manuellement).
                    </small>
                    <div id="v_recup_visiteur_statut" style="margin-top:6px; font-size:13px; color:#334155;"></div>
                </div>

                <div class="group" style="margin-bottom:0;">
                    <label for="v_type">Format de papier</label>
                    <select id="v_type">
                        <?php if (empty($typesVitrine)): ?>
                            <option value="">Aucun format disponible</option>
                        <?php else: ?>
                            <?php foreach ($typesVitrine as $t): ?>
                                <option value="<?= htmlspecialchars((string)$t['code']) ?>">
                                    <?= htmlspecialchars((string)$t['nom']) ?> (<?= htmlspecialchars((string)$t['code']) ?>)
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="group" style="margin-bottom:0;">
                    <label for="v_pages">
                        Pages intérieures / ex.
                        <span id="v_auto_badge" class="sim-auto-badge"></span>
                    </label>
                    <input type="number" id="v_pages" min="1" max="50000" value="20">
                </div>

                <div class="group" style="margin-bottom:0;">
                    <label for="v_exemplaires">Nombre d'exemplaires</label>
                    <input type="number" id="v_exemplaires" min="1" max="10000" value="1">
                </div>

                <div class="group" style="margin-bottom:0;">
                    <label for="v_couleur">Couleur intérieur</label>
                    <select id="v_couleur">
                        <option value="nb">Noir &amp; Blanc</option>
                        <option value="couleur">Couleur</option>
                    </select>
                </div>

                <div class="group" style="margin-bottom:0;">
                    <label for="v_garde">Page de garde séparée</label>
                    <select id="v_garde">
                        <?php foreach ($gardesVitrine as $codeG => $optG): ?>
                            <option value="<?= htmlspecialchars((string)$codeG) ?>">
                                <?= htmlspecialchars((string)$optG['label']) ?>
                                <?= $codeG !== 'aucune' ? ' (+' . number_format((float)$optG['prix'], 3) . ' DT)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="group" style="margin-bottom:0;" id="v_garde_couleur_wrap">
                    <label for="v_garde_couleur">Couleur page de garde</label>
                    <select id="v_garde_couleur">
                        <option value="couleur">Couleur (+0.150 DT / garde)</option>
                        <option value="nb">Noir &amp; Blanc (0.000 DT suppl.)</option>
                    </select>
                </div>

                <div class="group" style="margin-bottom:0;" id="v_garde_pages_wrap">
                    <label for="v_garde_pages">Pages de garde / ex.</label>
                    <input type="number" id="v_garde_pages" min="0" max="50" value="1">
                </div>

                <div class="group" style="margin-bottom:0;">
                    <label for="v_reliure">Reliure / Finition</label>
                    <select id="v_reliure">
                        <?php foreach ($optionsReliure as $codeR => $optR): ?>
                            <option value="<?= htmlspecialchars((string)$codeR) ?>">
                                <?= htmlspecialchars((string)$optR['label']) ?>
                                <?= (float)$optR['prix'] > 0 ? ' (+' . number_format((float)$optR['prix'], 3) . ' DT/ex.)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="group" style="margin-bottom:0;">
                    <label for="v_urgence">Délai / Traitement</label>
                    <select id="v_urgence">
                        <?php foreach ($optionsUrgence as $codeU => $optU): ?>
                            <option value="<?= htmlspecialchars((string)$codeU) ?>">
                                <?= htmlspecialchars((string)$optU['label']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="sim-options-bar">
                <label class="sim-checkbox-label">
                    <input type="checkbox" id="v_rv">
                    Recto-Verso (-10 % sur le tarif unitaire des pages intérieures)
                </label>
            </div>

            <div class="sim-breakdown" id="v_breakdown">
                <span>Détail :</span>
                <strong id="v_detail_int">0.000 DT</strong> (intérieur) ·
                <strong id="v_detail_garde">0.000 DT</strong> (garde) ·
                <strong id="v_detail_finition">0.000 DT</strong> (finitions &amp; reliure)
            </div>

            <div class="quick-sim-result">
                <div class="quick-sim-numbers">
                    <div>
                        <span>Coût total estimé</span>
                        <strong><span id="v_out_cout">0.000</span> DT</strong>
                    </div>
                    <div>
                        <span>Délai de fabrication</span>
                        <strong>~<span id="v_out_delai">0.00</span> h</strong>
                    </div>
                    <div>
                        <span>Pages intérieures totales</span>
                        <strong><span id="v_out_pages_int">0</span> p.</strong>
                    </div>
                    <div>
                        <span>Pages de garde totales</span>
                        <strong><span id="v_out_pages_garde">0</span> p.</strong>
                    </div>
                </div>

                <div>
                    <a id="v_btn_continuer" href="<?= htmlspecialchars($urlCommandeCible) ?>" class="btn btn-primary">
                        Continuer vers la commande &rarr;
                    </a>
                </div>
            </div>
        </section>

        <!-- FORMATS & TARIFS -->
        <div class="section-header">
            <div>
                <h2>Formats &amp; grilles tarifaires</h2>
                <p>Tarifs synchronisés avec la base de données.</p>
            </div>
        </div>

        <section class="formats-grid">
            <?php if (empty($typesVitrine)): ?>
                <article class="format-card">
                    <p>Aucun format d'impression n'est configuré pour le moment.</p>
                </article>
            <?php else: ?>
                <?php foreach ($typesVitrine as $t): ?>
                    <?php
                    $code = (string)$t['code'];
                    $icone = $iconesFormats[$code] ?? '🖨️';
                    ?>
                    <article class="format-card">
                        <div>
                            <div class="format-top">
                                <div class="format-icon"><?= $icone ?></div>
                                <span class="format-code"><?= htmlspecialchars($code) ?></span>
                            </div>
                            <h3><?= htmlspecialchars((string)$t['nom']) ?></h3>
                            <div class="format-prices">
                                <div>
                                    <span>Noir &amp; Blanc / page</span>
                                    <strong><?= number_format((float)$t['prix_nb_page'], 3) ?> DT</strong>
                                </div>
                                <div>
                                    <span>Couleur / page</span>
                                    <strong><?= number_format((float)$t['prix_couleur_page'], 3) ?> DT</strong>
                                </div>
                                <div>
                                    <span>Finition / exemplaire</span>
                                    <strong><?= number_format((float)$t['frais_finition'], 3) ?> DT</strong>
                                </div>
                            </div>
                        </div>
                        <div class="format-meta">
                            <span>Cadence : <?= (int)$t['vitesse_par_heure'] ?> p./h</span>
                            <span>Base : ~<?= htmlspecialchars((string)$t['delai_base_heures']) ?> h</span>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <!-- FINITIONS PAGE DE GARDE -->
        <?php if (!empty($gardesVitrine)): ?>
            <div class="section-header">
                <div>
                    <h2>Finitions de page de garde séparée</h2>
                    <p>Choisissez une couverture dédiée adaptée à votre document.</p>
                </div>
            </div>

            <section class="formats-grid">
                <?php foreach ($gardesVitrine as $codeG => $optG): ?>
                    <?php if ($codeG === 'aucune') continue; ?>
                    <article class="format-card">
                        <div>
                            <div class="format-top">
                                <div class="format-icon">✨</div>
                                <span class="format-code"><?= htmlspecialchars(strtoupper((string)$codeG)) ?></span>
                            </div>
                            <h3><?= htmlspecialchars((string)$optG['label']) ?></h3>
                            <div class="format-prices">
                                <div>
                                    <span>Tarif par page de garde</span>
                                    <strong>+<?= number_format((float)$optG['prix'], 3) ?> DT</strong>
                                </div>
                            </div>
                        </div>
                        <div class="format-meta">
                            <span>Fichier séparé accepté</span>
                            <span>+<?= htmlspecialchars((string)$optG['temps_h']) ?> h / garde</span>
                        </div>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>

        <!-- ÉTAPES -->
        <div class="section-header">
            <div>
                <h2>Déroulement en 3 étapes</h2>
                <p>De la simulation jusqu'au suivi de fabrication.</p>
            </div>
        </div>

        <section class="steps-grid">
            <div class="step-card">
                <span class="step-num">1</span>
                <h3>Simulation &amp; fichier</h3>
                <p>Importez votre document, sélectionnez le format, la couleur, la garde et la reliure pour obtenir un
                    devis immédiat.</p>
            </div>
            <div class="step-card">
                <span class="step-num">2</span>
                <h3>Validation atelier</h3>
                <p>L'équipe vérifie les paramètres d'impression et valide ou précise les éventuels ajustements.</p>
            </div>
            <div class="step-card">
                <span class="step-num">3</span>
                <h3>Production &amp; retrait</h3>
                <p>Suivez l'avancement de votre commande jusqu'à l'impression finale.</p>
            </div>
        </section>

        <!-- FAQ -->
        <div class="section-header">
            <div>
                <h2>Questions fréquentes</h2>
            </div>
        </div>

        <section class="faq-list" style="margin-bottom: 24px;">
            <details>
                <summary>Quels formats de fichiers sont acceptés ?</summary>
                <p>PDF, DOC, DOCX, JPG et PNG jusqu'à 25 Mo. Le comptage des pages est automatique sur PDF et estimé ou
                    modifiable sur DOCX/images.</p>
            </details>
            <details>
                <summary>Puis-je tester une simulation sans être connecté ?</summary>
                <p>Oui, le simulateur fonctionne directement sur la vitrine et transmet votre document de simulation au
                    serveur sans exiger de connexion.</p>
            </details>
            <details>
                <summary>Comment fonctionne la remise Recto-Verso ?</summary>
                <p>L'option Recto-Verso applique automatiquement une remise de 10 % sur le tarif unitaire des pages
                    intérieures.</p>
            </details>
        </section>
    </main>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const app = document.getElementById("vitrine-app");
            if (!app) return;

            const tarifs = JSON.parse(app.getAttribute("data-tarifs") || "[]");
            const gardes = JSON.parse(app.getAttribute("data-gardes") || "{}");
            const reliures = JSON.parse(app.getAttribute("data-reliures") || "{}");
            const urgences = JSON.parse(app.getAttribute("data-urgences") || "{}");

            const elFichier = document.getElementById("v_fichier");
            const elFichierInfo = document.getElementById("v_fichier_info");
            const elRecupVisiteurStatut = document.getElementById("v_recup_visiteur_statut");
            const elAutoBadge = document.getElementById("v_auto_badge");

            const elType = document.getElementById("v_type");
            const elPages = document.getElementById("v_pages");
            const elEx = document.getElementById("v_exemplaires");
            const elCouleur = document.getElementById("v_couleur");
            const elRv = document.getElementById("v_rv");

            const elGarde = document.getElementById("v_garde");
            const elGardeCouleurWrap = document.getElementById("v_garde_couleur_wrap");
            const elGardeCouleur = document.getElementById("v_garde_couleur");
            const elGardePagesWrap = document.getElementById("v_garde_pages_wrap");
            const elGardePages = document.getElementById("v_garde_pages");

            const elReliure = document.getElementById("v_reliure");
            const elUrgence = document.getElementById("v_urgence");

            const detailInt = document.getElementById("v_detail_int");
            const detailGarde = document.getElementById("v_detail_garde");
            const detailFinition = document.getElementById("v_detail_finition");

            const outCout = document.getElementById("v_out_cout");
            const outDelai = document.getElementById("v_out_delai");
            const outPagesInt = document.getElementById("v_out_pages_int");
            const outPagesGarde = document.getElementById("v_out_pages_garde");
            const btnContinuer = document.getElementById("v_btn_continuer");

            const presets = {
                rapport: {
                    pages: 30,
                    ex: 1,
                    couleur: "nb",
                    rv: true,
                    garde: "plastifie",
                    reliure: "spirale",
                    urgence: "normal"
                },
                flyer: {
                    pages: 4,
                    ex: 10,
                    couleur: "couleur",
                    rv: false,
                    garde: "photo",
                    reliure: "agrafee",
                    urgence: "normal"
                },
                express: {
                    pages: 15,
                    ex: 3,
                    couleur: "couleur",
                    rv: true,
                    garde: "laser",
                    reliure: "spirale",
                    urgence: "express"
                }
            };

            document.querySelectorAll(".sim-preset-btn").forEach(function(btn) {
                btn.addEventListener("click", function() {
                    const p = presets[btn.getAttribute("data-preset")];
                    if (!p) return;
                    if (elPages) elPages.value = String(p.pages);
                    if (elEx) elEx.value = String(p.ex);
                    if (elCouleur) elCouleur.value = p.couleur;
                    if (elRv) elRv.checked = Boolean(p.rv);
                    if (elGarde && Array.from(elGarde.options).some(o => o.value === p.garde))
                        elGarde.value = p.garde;
                    if (elReliure && Array.from(elReliure.options).some(o => o.value === p.reliure))
                        elReliure.value = p.reliure;
                    if (elUrgence && Array.from(elUrgence.options).some(o => o.value === p.urgence))
                        elUrgence.value = p.urgence;
                    calculerVitrine();
                });
            });

            function compterPagesPdfDepuisTexte(latinText) {
                const pageMatches = latinText.match(/\/Type\s*\/Page\b(?!s)/g);
                if (pageMatches && pageMatches.length > 0) {
                    return pageMatches.length;
                }
                const pagesCatalogMatch = latinText.match(/\/Type\s*\/Pages[\s\S]{0,600}?\/Count\s+(\d+)/);
                if (pagesCatalogMatch) {
                    const count = parseInt(pagesCatalogMatch[1], 10);
                    if (count > 0) return count;
                }
                return null;
            }

            async function extrairePagesDocxDepuisBuffer(arrayBuffer) {
                if (typeof DecompressionStream === "undefined") return null;
                try {
                    const bytes = new Uint8Array(arrayBuffer);
                    let offset = 0;
                    let appXmlText = "";
                    let docXmlText = "";

                    while (offset + 30 < bytes.length) {
                        if (bytes[offset] === 0x50 && bytes[offset + 1] === 0x4b && bytes[offset + 2] ===
                            0x03 && bytes[offset + 3] === 0x04) {
                            const compressionMethod = bytes[offset + 8] | (bytes[offset + 9] << 8);
                            const compressedSize =
                                (bytes[offset + 18]) |
                                (bytes[offset + 19] << 8) |
                                (bytes[offset + 20] << 16) |
                                (bytes[offset + 21] << 24);
                            const fileNameLen = bytes[offset + 26] | (bytes[offset + 27] << 8);
                            const extraFieldLen = bytes[offset + 28] | (bytes[offset + 29] << 8);

                            const nameStart = offset + 30;
                            const fileName = new TextDecoder("utf-8").decode(bytes.subarray(nameStart,
                                nameStart + fileNameLen));
                            const dataStart = nameStart + fileNameLen + extraFieldLen;
                            const dataEnd = dataStart + Math.max(0, compressedSize);

                            if (compressedSize > 0 && dataEnd <= bytes.length && (fileName ===
                                    "docProps/app.xml" || fileName === "word/document.xml")) {
                                const rawEntry = bytes.subarray(dataStart, dataEnd);
                                let textEntry = "";
                                if (compressionMethod === 0) {
                                    textEntry = new TextDecoder("utf-8").decode(rawEntry);
                                } else if (compressionMethod === 8) {
                                    const ds = new DecompressionStream("deflate-raw");
                                    const writer = ds.writable.getWriter();
                                    writer.write(rawEntry);
                                    writer.close();
                                    const decompressedBuffer = await new Response(ds.readable).arrayBuffer();
                                    textEntry = new TextDecoder("utf-8").decode(decompressedBuffer);
                                }
                                if (fileName === "docProps/app.xml") appXmlText = textEntry;
                                if (fileName === "word/document.xml") docXmlText = textEntry;
                            }
                            offset = compressedSize > 0 ? dataEnd : offset + 4;
                        } else {
                            offset++;
                        }
                    }

                    if (appXmlText) {
                        const mPages = appXmlText.match(/<Pages>\s*(\d+)\s*<\/Pages>/i);
                        if (mPages && parseInt(mPages[1], 10) > 0) {
                            return {
                                pages: parseInt(mPages[1], 10),
                                exact: true,
                                source: "propriétés Word"
                            };
                        }
                    }
                    if (docXmlText) {
                        const textePropre = docXmlText.replace(/<[^>]+>/g, " ").replace(/\s+/g, " ").trim();
                        if (textePropre.length > 0) {
                            return {
                                pages: Math.max(1, Math.ceil(textePropre.length / 2000)),
                                exact: false,
                                source: "estimation texte (~2000 car./page)"
                            };
                        }
                    }
                } catch (err) {
                    // Repli vers saisie manuelle
                }
                return null;
            }

            async function recupererFichierSimulationVisiteur(file) {
                if (!file) {
                    if (elRecupVisiteurStatut) elRecupVisiteurStatut.textContent = "";
                    return;
                }

                const fd = new FormData();
                fd.append("document", file);
                fd.append("format", elType ? String(elType.value || "A4") : "A4");
                fd.append("pages", String(Math.max(1, parseInt(elPages ? elPages.value : "1", 10) || 1)));
                fd.append("exemplaires", String(Math.max(1, parseInt(elEx ? elEx.value : "1", 10) || 1)));
                fd.append("cout_estime", outCout ? String(outCout.textContent || "0.000") : "0.000");

                if (elRecupVisiteurStatut) {
                    elRecupVisiteurStatut.textContent = "Récupération du document de simulation en cours...";
                }

                try {
                    const resp = await fetch(
                        "<?= htmlspecialchars(urlApp('imprimeur/api_simulation_doc.php')) ?>", {
                            method: "POST",
                            body: fd
                        });
                    const data = await resp.json();
                    if (!resp.ok || !data.ok) {
                        if (elRecupVisiteurStatut) {
                            elRecupVisiteurStatut.textContent = "Simulation locale prête (" + (data.error ||
                                "envoi non enregistré") + ").";
                        }
                        return;
                    }
                    if (elRecupVisiteurStatut) {
                        elRecupVisiteurStatut.textContent = "Document récupéré pour estimation (" + file.name +
                            ").";
                    }
                } catch (err) {
                    if (elRecupVisiteurStatut) {
                        elRecupVisiteurStatut.textContent = "Estimation calculée localement.";
                    }
                }
            }

            if (elFichier) {
                elFichier.addEventListener("change", async function() {
                    const file = elFichier.files && elFichier.files[0];
                    if (!file) {
                        if (elFichierInfo) elFichierInfo.textContent =
                            "Aucun fichier sélectionné — valeur par défaut utilisée (modifiable manuellement).";
                        if (elAutoBadge) elAutoBadge.textContent = "";
                        if (elRecupVisiteurStatut) elRecupVisiteurStatut.textContent = "";
                        calculerVitrine();
                        return;
                    }

                    const tailleMo = (file.size / (1024 * 1024)).toFixed(2);
                    const ext = (file.name.split(".").pop() || "").toLowerCase();

                    if (ext === "pdf" || file.type === "application/pdf") {
                        const reader = new FileReader();
                        reader.onload = async function(e) {
                            const bytes = new Uint8Array(e.target.result);
                            let latin = "";
                            const chunkSize = 0x8000;
                            for (let i = 0; i < bytes.length; i += chunkSize) {
                                latin += String.fromCharCode.apply(null, bytes.subarray(i, i +
                                    chunkSize));
                            }
                            const nbPagesDetectees = compterPagesPdfDepuisTexte(latin);
                            if (nbPagesDetectees && nbPagesDetectees > 0 && elPages) {
                                elPages.value = String(nbPagesDetectees);
                                if (elAutoBadge) elAutoBadge.textContent = "(auto : " +
                                    nbPagesDetectees + " p.)";
                                if (elFichierInfo) elFichierInfo.textContent = "Fichier : " +
                                    file.name + " (" + tailleMo + " Mo) — " + nbPagesDetectees +
                                    " page(s) détectée(s).";
                            } else {
                                if (elAutoBadge) elAutoBadge.textContent = "(à saisir)";
                                if (elFichierInfo) elFichierInfo.textContent = "Fichier : " +
                                    file.name + " (" + tailleMo +
                                    " Mo) — saisissez le nombre de pages.";
                            }
                            calculerVitrine();
                            await recupererFichierSimulationVisiteur(file);
                        };
                        reader.readAsArrayBuffer(file);
                    } else if (ext === "docx") {
                        const buffer = await file.arrayBuffer();
                        const resDocx = await extrairePagesDocxDepuisBuffer(buffer);
                        if (resDocx && resDocx.pages > 0 && elPages) {
                            elPages.value = String(resDocx.pages);
                            if (elAutoBadge) elAutoBadge.textContent = resDocx.exact ? "(Word : " +
                                resDocx.pages + " p.)" : "(estimé ~" + resDocx.pages + " p.)";
                            if (elFichierInfo) elFichierInfo.textContent = "Fichier DOCX : " + file
                                .name + " (" + tailleMo + " Mo) — " + resDocx.pages + " page(s) via " +
                                resDocx.source + ".";
                        } else {
                            if (elAutoBadge) elAutoBadge.textContent = "(Word : à saisir)";
                            if (elFichierInfo) elFichierInfo.textContent = "Fichier DOCX : " + file
                                .name + " (" + tailleMo + " Mo) — saisissez le nombre de pages.";
                        }
                        calculerVitrine();
                        await recupererFichierSimulationVisiteur(file);
                    } else if (["jpg", "jpeg", "png"].includes(ext) || file.type.startsWith("image/")) {
                        if (elPages) elPages.value = "1";
                        if (elAutoBadge) elAutoBadge.textContent = "(image : 1 p.)";
                        if (elFichierInfo) elFichierInfo.textContent = "Image : " + file.name + " (" +
                            tailleMo + " Mo) — réglé sur 1 page.";
                        calculerVitrine();
                        await recupererFichierSimulationVisiteur(file);
                    } else {
                        if (elAutoBadge) elAutoBadge.textContent = "(à saisir)";
                        if (elFichierInfo) elFichierInfo.textContent = "Document : " + file.name +
                            " (" + tailleMo + " Mo) — saisissez le nombre de pages.";
                        calculerVitrine();
                        await recupererFichierSimulationVisiteur(file);
                    }
                });
            }

            function mettreAJourVisibiliteGarde() {
                const gardeActive = elGarde && elGarde.value !== "aucune";
                if (elGardeCouleurWrap) elGardeCouleurWrap.style.display = gardeActive ? "" : "none";
                if (elGardePagesWrap) elGardePagesWrap.style.display = gardeActive ? "" : "none";
                if (gardeActive && elGardePages && (parseInt(elGardePages.value || "0", 10) < 1)) {
                    elGardePages.value = "1";
                }
            }

            function calculerVitrine() {
                mettreAJourVisibiliteGarde();
                if (!Array.isArray(tarifs) || tarifs.length === 0 || !elType) return;

                const t = tarifs.find(item => String(item.code) === String(elType.value)) || tarifs[0];
                if (!t) return;

                const pagesInt = Math.max(1, parseInt(elPages ? elPages.value : "1", 10) || 1);
                const ex = Math.max(1, parseInt(elEx ? elEx.value : "1", 10) || 1);

                let prixPageInt = (elCouleur && elCouleur.value === "couleur") ?
                    parseFloat(t.prix_couleur_page) :
                    parseFloat(t.prix_nb_page);

                if (elRv && elRv.checked) prixPageInt *= 0.9;

                const codeGarde = elGarde ? String(elGarde.value) : "aucune";
                const infoGarde = gardes[codeGarde] || {
                    prix: 0,
                    temps_h: 0
                };
                const pagesGardeParEx = (codeGarde !== "aucune") ?
                    Math.max(1, parseInt(elGardePages ? elGardePages.value : "1", 10) || 1) :
                    0;

                const supplCouleurGarde = (codeGarde !== "aucune" && elGardeCouleur && elGardeCouleur.value ===
                    "couleur") ? 0.150 : 0;

                const codeReliure = elReliure ? String(elReliure.value) : "aucune";
                const infoReliure = reliures[codeReliure] || {
                    prix: 0,
                    temps_h: 0
                };

                const codeUrgence = elUrgence ? String(elUrgence.value) : "normal";
                const infoUrgence = urgences[codeUrgence] || {
                    facteur_delai: 1.0,
                    majoration_pct: 0
                };

                const totalInt = pagesInt * ex;
                const totalGarde = pagesGardeParEx * ex;

                const coutInt = totalInt * (isNaN(prixPageInt) ? 0 : prixPageInt);
                const coutGarde = totalGarde * ((parseFloat(infoGarde.prix) || 0) + supplCouleurGarde);
                const coutFinitions = ((parseFloat(t.frais_finition) || 0) + (parseFloat(infoReliure.prix) || 0)) *
                    ex;

                let coutTotal = coutInt + coutGarde + coutFinitions;
                const majorationPct = parseFloat(infoUrgence.majoration_pct) || 0;
                if (majorationPct > 0) coutTotal *= (1 + majorationPct / 100);

                const vitesse = Math.max(1, parseInt(t.vitesse_par_heure, 10) || 500);
                let delaiTotal = (parseFloat(t.delai_base_heures) || 0) +
                    (totalInt / vitesse) +
                    (totalGarde * (parseFloat(infoGarde.temps_h) || 0)) +
                    ((parseFloat(infoReliure.temps_h) || 0) * ex);

                const facteurDelai = parseFloat(infoUrgence.facteur_delai);
                if (!isNaN(facteurDelai) && facteurDelai > 0) delaiTotal *= facteurDelai;

                if (detailInt) detailInt.textContent = coutInt.toFixed(3) + " DT";
                if (detailGarde) detailGarde.textContent = coutGarde.toFixed(3) + " DT";
                if (detailFinition) detailFinition.textContent = coutFinitions.toFixed(3) + " DT";

                if (outCout) outCout.textContent = coutTotal.toFixed(3);
                if (outDelai) outDelai.textContent = delaiTotal.toFixed(2);
                if (outPagesInt) outPagesInt.textContent = String(totalInt);
                if (outPagesGarde) outPagesGarde.textContent = String(totalGarde);

                if (btnContinuer) {
                    const baseHref = (btnContinuer.getAttribute("href") || "").split("?")[0];
                    const params = new URLSearchParams({
                        format: String(t.code || ""),
                        pages: String(pagesInt),
                        exemplaires: String(ex),
                        couleur: elCouleur ? elCouleur.value : "nb",
                        rv: (elRv && elRv.checked) ? "1" : "0",
                        garde: codeGarde,
                        garde_couleur: elGardeCouleur ? elGardeCouleur.value : "couleur",
                        garde_pages: String(pagesGardeParEx),
                        reliure: codeReliure,
                        urgence: codeUrgence
                    });
                    btnContinuer.setAttribute("href", baseHref + "?" + params.toString());
                }
            }

            [
                elType, elPages, elEx, elCouleur, elRv,
                elGarde, elGardeCouleur, elGardePages,
                elReliure, elUrgence
            ].forEach(el => {
                if (el) {
                    el.addEventListener("change", calculerVitrine);
                    el.addEventListener("input", calculerVitrine);
                }
            });

            calculerVitrine();
        });
    </script>

    <?php require_once __DIR__ . '/includes/footer.php'; ?>
</body>

</html>