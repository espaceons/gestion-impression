<?php
require_once __DIR__ . '/config/database.php';

// Récupération dynamique des formats et tarifs depuis MySQL
$stmtTypes = $pdo->query("SELECT * FROM types_impression ORDER BY id ASC");
$typesVitrine = $stmtTypes->fetchAll();

// Statistiques dynamiques de la plateforme
$nbCommandesImprimees = 0;
try {
    $stmtStats = $pdo->query("SELECT COUNT(*) FROM demandes_impression WHERE statut IN ('acceptee', 'imprimee')");
    $nbCommandesImprimees = (int)$stmtStats->fetchColumn();
} catch (PDOException $e) {
    $nbCommandesImprimees = 0;
}

$gardesVitrine = function_exists('tarifsPageDeGarde') ? tarifsPageDeGarde() : [];
$estConnecte = !empty($_SESSION['user_id']) && !empty($_SESSION['role']);
$roleActuel = (string)($_SESSION['role'] ?? '');

// Icônes visuelles selon le code du format
$iconesFormats = [
    'A4'        => '📄',
    'A5'        => '📑',
    'ENVELOPPE' => '✉️',
    'LIVRE'     => '📚',
    'CARNET'    => '📓',
];
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accueil &amp; Tarifs — Service d'Impression Professionnel</title>
    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('assets/css/app.css')) ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('assets/css/vitrine.css')) ?>">
</head>

<body>
    <?php require_once __DIR__ . '/includes/navbar.php'; ?>

    <main class="container" id="vitrine-app"
        data-tarifs="<?= htmlspecialchars(json_encode($typesVitrine, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>"
        data-gardes="<?= htmlspecialchars(json_encode($gardesVitrine, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>">

        <!-- 1. HERO BANNER -->
        <section class="vitrine-hero">
            <span class="hero-badge">Impression numérique &amp; reliure à la demande</span>
            <h1>Vos documents imprimés avec précision, devis instantané et page de garde sur mesure</h1>
            <p>
                Déposez vos fichiers PDF, Word ou images, calculez automatiquement le coût et le délai
                de production, séparez votre page de garde (laser, jet d'encre, papier photo ou plastifiée)
                et suivez chaque étape jusqu'au retrait.
            </p>

            <div class="hero-actions">
                <?php if ($estConnecte && $roleActuel === 'demandeur'): ?>
                <a href="<?= htmlspecialchars(urlApp('demandeur/simulateur.php')) ?>" class="btn-hero-primary">
                    Lancer une demande d'impression
                </a>
                <a href="<?= htmlspecialchars(urlApp('demandeur/mes_demandes.php')) ?>" class="btn-hero-secondary">
                    Suivre mes commandes
                </a>
                <?php elseif ($estConnecte && in_array($roleActuel, ['imprimeur', 'admin'], true)): ?>
                <a href="<?= htmlspecialchars(urlApp('imprimeur/dashboard.php')) ?>" class="btn-hero-primary">
                    Ouvrir l'atelier imprimeur
                </a>
                <a href="<?= htmlspecialchars(urlApp('admin/tarifs.php')) ?>" class="btn-hero-secondary">
                    Configurer les tarifs
                </a>
                <?php else: ?>
                <a href="<?= htmlspecialchars(urlApp('auth/register.php')) ?>" class="btn-hero-primary">
                    Créer un compte gratuit
                </a>
                <a href="<?= htmlspecialchars(urlApp('auth/login.php')) ?>" class="btn-hero-secondary">
                    Se connecter
                </a>
                <?php endif; ?>
            </div>

            <div class="hero-kpis">
                <div class="kpi-item">
                    <strong><?= count($typesVitrine) ?> formats</strong>
                    <span>A4, A5, Enveloppes, Livres, Carnets</span>
                </div>
                <div class="kpi-item">
                    <strong>-10 %</strong>
                    <span>Remise automatique en Recto-Verso</span>
                </div>
                <div class="kpi-item">
                    <strong>4 finitions</strong>
                    <span>Pages de garde séparées au choix</span>
                </div>
                <div class="kpi-item">
                    <strong><?= $nbCommandesImprimees > 0 ? $nbCommandesImprimees . '+' : '100 %' ?></strong>
                    <span><?= $nbCommandesImprimees > 0 ? 'Commandes validées et traitées' : 'Devis transparents en DT' ?></span>
                </div>
            </div>
        </section>

        <!-- 2. MINI-SIMULATEUR EXPRESS EN DIRECT -->
        <section class="quick-sim-card">
            <div class="section-header" style="margin-top:0;">
                <div>
                    <h2>Estimateur express de coût &amp; délai</h2>
                    <p>Testez nos tarifs en temps réel avant de déposer vos documents.</p>
                </div>
            </div>

            <div class="quick-sim-grid">
                <div class="group" style="margin-bottom:0;">
                    <label for="v_type">Format d'impression</label>
                    <select id="v_type">
                        <?php foreach ($typesVitrine as $t): ?>
                        <option value="<?= htmlspecialchars((string)$t['code']) ?>">
                            <?= htmlspecialchars((string)$t['nom']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="group" style="margin-bottom:0;">
                    <label for="v_couleur">Couleur (intérieur)</label>
                    <select id="v_couleur">
                        <option value="nb">Noir &amp; Blanc</option>
                        <option value="couleur">Couleur</option>
                    </select>
                </div>

                <div class="group" style="margin-bottom:0;">
                    <label for="v_garde">Page de garde séparée</label>
                    <select id="v_garde">
                        <?php foreach ($gardesVitrine as $codeG => $optG): ?>
                        <option value="<?= htmlspecialchars($codeG) ?>">
                            <?= htmlspecialchars((string)$optG['label']) ?>
                            <?= $codeG !== 'aucune' ? ' (+' . number_format((float)$optG['prix'], 3) . ' DT)' : '' ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="group" style="margin-bottom:0;">
                    <label for="v_pages">Pages intérieures / ex.</label>
                    <input type="number" id="v_pages" min="1" max="10000" value="20">
                </div>

                <div class="group" style="margin-bottom:0;">
                    <label for="v_exemplaires">Exemplaires</label>
                    <input type="number" id="v_exemplaires" min="1" max="10000" value="1">
                </div>
            </div>

            <div style="margin-top: 12px;">
                <label style="font-weight: normal; cursor: pointer;">
                    <input type="checkbox" id="v_rv"> Appliquer l'impression Recto-Verso (-10 % sur les pages
                    intérieures)
                </label>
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
                        <span>Volume total</span>
                        <strong><span id="v_out_pages">0</span> unités</strong>
                    </div>
                </div>

                <div>
                    <a href="<?= htmlspecialchars(urlApp($estConnecte && $roleActuel === 'demandeur' ? 'demandeur/simulateur.php' : 'auth/login.php')) ?>"
                        class="btn btn-primary">
                        Déposer mon fichier &rarr;
                    </a>
                </div>
            </div>
        </section>

        <!-- 3. CARTES DYNAMIQUES DES FORMATS & TARIFS -->
        <div class="section-header">
            <div>
                <h2>Nos formats &amp; grilles tarifaires</h2>
                <p>Tarifs mis à jour automatiquement depuis notre catalogue atelier.</p>
            </div>
        </div>

        <section class="formats-grid">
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
        </section>

        <!-- 4. FINITIONS PAGE DE GARDE -->
        <?php if (!empty($gardesVitrine)): ?>
        <div class="section-header">
            <div>
                <h2>Options de page de garde séparée</h2>
                <p>Téléversez une couverture dédiée avec un support et une finition distincts du corps du document.</p>
            </div>
        </div>

        <section class="formats-grid">
            <?php foreach ($gardesVitrine as $codeG => $optG): ?>
            <?php if ($codeG === 'aucune') continue; ?>
            <article class="format-card">
                <div>
                    <div class="format-top">
                        <div class="format-icon">✨</div>
                        <span class="format-code"><?= htmlspecialchars(strtoupper($codeG)) ?></span>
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

        <!-- 5. COMMENT ÇA MARCHE -->
        <div class="section-header">
            <div>
                <h2>Comment fonctionne la commande en ligne ?</h2>
                <p>Un circuit simple en 3 étapes entre vous et l'atelier d'impression.</p>
            </div>
        </div>

        <section class="steps-grid">
            <div class="step-card">
                <span class="step-num">1</span>
                <h3>Importez et configurez</h3>
                <p>Sélectionnez votre document (PDF compté automatiquement), choisissez le format, le mode couleur et,
                    si besoin, une page de garde séparée.</p>
            </div>
            <div class="step-card">
                <span class="step-num">2</span>
                <h3>Contrôle avant validation</h3>
                <p>L'imprimeur vérifie vos fichiers et valide la demande ou vous indique un motif précis en cas
                    d'ajustement nécessaire.</p>
            </div>
            <div class="step-card">
                <span class="step-num">3</span>
                <h3>Impression &amp; suivi</h3>
                <p>Suivez le passage du statut de « Acceptée » à « Imprimée » en temps réel depuis votre espace
                    personnel.</p>
            </div>
        </section>

        <!-- 6. FAQ -->
        <div class="section-header">
            <div>
                <h2>Questions fréquentes</h2>
            </div>
        </div>

        <section class="faq-list" style="margin-bottom: 24px;">
            <details>
                <summary>Quels formats de fichiers sont acceptés ?</summary>
                <p>Vous pouvez déposer des fichiers PDF, DOC, DOCX, JPG et PNG jusqu'à 25 Mo. Pour les fichiers PDF, le
                    nombre total de pages est détecté automatiquement lors de la sélection.</p>
            </details>
            <details>
                <summary>Comment fonctionne la page de garde séparée ?</summary>
                <p>En cochant l'option « Séparer la page de garde du reste du document », vous joignez un second fichier
                    dédié à la couverture et choisissez sa finition (Laser, Jet d'encre, Papier Photo ou Plastifiée).
                </p>
            </details>
            <details>
                <summary>Puis-je annuler une demande après l'envoi ?</summary>
                <p>Oui, tant que votre demande est encore au statut « En attente », vous pouvez l'annuler en un clic
                    depuis la page « Mes demandes ».</p>
            </details>
        </section>
    </main>

    <script>
    document.addEventListener("DOMContentLoaded", function() {
        const app = document.getElementById("vitrine-app");
        if (!app) return;

        const tarifs = JSON.parse(app.getAttribute("data-tarifs") || "[]");
        const gardes = JSON.parse(app.getAttribute("data-gardes") || "{}");

        const elType = document.getElementById("v_type");
        const elCouleur = document.getElementById("v_couleur");
        const elGarde = document.getElementById("v_garde");
        const elPages = document.getElementById("v_pages");
        const elEx = document.getElementById("v_exemplaires");
        const elRv = document.getElementById("v_rv");

        const outCout = document.getElementById("v_out_cout");
        const outDelai = document.getElementById("v_out_delai");
        const outPages = document.getElementById("v_out_pages");

        function calculerVitrine() {
            const t = tarifs.find(item => item.code === elType.value);
            if (!t) return;

            const pagesInt = Math.max(1, parseInt(elPages.value || "1", 10) || 1);
            const ex = Math.max(1, parseInt(elEx.value || "1", 10) || 1);
            const codeGarde = elGarde.value || "aucune";
            const infoGarde = gardes[codeGarde] || {
                prix: 0,
                temps_h: 0
            };
            const pagesGarde = codeGarde !== "aucune" ? 1 : 0;

            let prixPage = elCouleur.value === "couleur" ?
                parseFloat(t.prix_couleur_page) :
                parseFloat(t.prix_nb_page);

            if (elRv.checked) {
                prixPage *= 0.9;
            }

            const totalInt = pagesInt * ex;
            const totalGarde = pagesGarde * ex;
            const cout = (totalInt * prixPage) +
                (totalGarde * (parseFloat(infoGarde.prix) || 0)) +
                ((parseFloat(t.frais_finition) || 0) * ex);

            const vitesse = Math.max(1, parseInt(t.vitesse_par_heure, 10) || 500);
            const delai = (parseFloat(t.delai_base_heures) || 0) +
                (totalInt / vitesse) +
                (totalGarde * (parseFloat(infoGarde.temps_h) || 0));

            outCout.textContent = cout.toFixed(3);
            outDelai.textContent = delai.toFixed(2);
            outPages.textContent = String(totalInt + totalGarde);
        }

        [elType, elCouleur, elGarde, elPages, elEx, elRv].forEach(el => {
            if (el) {
                el.addEventListener("change", calculerVitrine);
                el.addEventListener("input", calculerVitrine);
            }
        });

        calculerVitrine();
    });
    </script>

    <?php require_once __DIR__ . '/includes/footer.php'; ?>