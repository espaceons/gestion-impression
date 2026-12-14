<?php
require_once __DIR__ . '/../auth/guard.php';
exigerImprimeur();

$estConnecte = !empty($_SESSION['user_id']) && !empty($_SESSION['role']);
$roleActuel  = (string)($_SESSION['role'] ?? '');
$estAdmin    = $estConnecte && ($roleActuel === 'admin');

$message = (string)($_SESSION['flash_message'] ?? '');
$error = (string)($_SESSION['flash_error'] ?? '');
unset($_SESSION['flash_message'], $_SESSION['flash_error']);

$statutsAutorises = ['toutes', 'en_attente', 'acceptee', 'imprimee', 'refusee'];
$filtreStatut = (string)($_GET['statut'] ?? 'toutes');
if (!in_array($filtreStatut, $statutsAutorises, true)) {
    $filtreStatut = 'toutes';
}

$sql = "
    SELECT d.*, t.nom AS type_nom, u.nom AS demandeur_nom, u.email AS demandeur_email
    FROM demandes_impression d
    JOIN types_impression t ON t.code = d.type_code
    JOIN users u ON u.id = d.demandeur_id
";
$params = [];

if ($filtreStatut !== 'toutes') {
    $sql .= " WHERE d.statut = :statut";
    $params[':statut'] = $filtreStatut;
}

$sql .= " ORDER BY d.date_creation DESC";
$stmtList = $pdo->prepare($sql);
$stmtList->execute($params);
$demandes = $stmtList->fetchAll();

$libellesStatut = [
    'en_attente' => 'En attente',
    'acceptee'   => 'Acceptée',
    'refusee'    => 'Refusée',
    'imprimee'   => 'Imprimée',
];

$gardesOptions = function_exists('tarifsPageDeGarde') ? tarifsPageDeGarde() : [];

// Données pour l'espace d'estimation réservé à l'administrateur
$typesAdmin = [];
if ($estAdmin) {
    $stmtTypesAdmin = $pdo->query("SELECT * FROM types_impression ORDER BY id ASC");
    $typesAdmin = $stmtTypesAdmin->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <title>Espace Imprimeur — Tableau de bord</title>
    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('assets/css/app.css')) ?>">
    <?php if ($estAdmin): ?>
        <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('assets/css/vitrine.css')) ?>">
    <?php endif; ?>
</head>

<body>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>
    <main class="container">
        <h2>Espace Imprimeur — Gestion des demandes</h2>
        <?php if ($estAdmin): ?>
            <div style="margin-bottom: 16px;">
                <a href="<?= htmlspecialchars(urlApp('imprimeur/documents_simules.php')) ?>" class="btn btn-primary">
                    Page de récupération des documents simulés (Admin)
                </a>
            </div>
        <?php endif; ?>
        <?php if ($message !== ''): ?>
            <div class="alert-ok"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="alert-err"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($estAdmin): ?>
            <!-- ESPACE ESTIMATION — RECUPERATION FICHIER ESTIME (ADMIN UNIQUEMENT) -->
            <section class="quick-sim-card" id="admin-sim-recup"
                data-tarifs="<?= htmlspecialchars(json_encode($typesAdmin, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>"
                data-gardes="<?= htmlspecialchars(json_encode($gardesOptions, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>">

                <div class="section-header" style="margin-top:0;">
                    <div>
                        <h2>Espace estimation — recuperation fichier estime</h2>
                        <p>Réservé à l'administrateur : importez un document pour vérifier le nombre de pages et estimer le
                            coût.</p>
                    </div>
                </div>

                <div class="quick-sim-grid">
                    <div class="group sim-full-row" style="margin-bottom:0;">
                        <label for="a_fichier">Document à analyser / récupérer (PDF, DOCX, JPG, PNG)</label>
                        <input type="file" id="a_fichier" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,application/pdf,image/*">
                        <small id="a_fichier_info" class="sim-file-info">
                            Aucun fichier chargé — estimation basée sur les paramètres saisis.
                        </small>
                    </div>

                    <div class="group" style="margin-bottom:0;">
                        <label for="a_type">Format de papier</label>
                        <select id="a_type">
                            <?php foreach ($typesAdmin as $t): ?>
                                <option value="<?= htmlspecialchars((string)$t['code']) ?>">
                                    <?= htmlspecialchars((string)$t['nom']) ?> (<?= htmlspecialchars((string)$t['code']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="group" style="margin-bottom:0;">
                        <label for="a_pages">
                            Pages intérieures / ex.
                            <span id="a_auto_badge" class="sim-auto-badge"></span>
                        </label>
                        <input type="number" id="a_pages" min="1" max="50000" value="20">
                    </div>

                    <div class="group" style="margin-bottom:0;">
                        <label for="a_exemplaires">Exemplaires</label>
                        <input type="number" id="a_exemplaires" min="1" max="10000" value="1">
                    </div>

                    <div class="group" style="margin-bottom:0;">
                        <label for="a_couleur">Couleur intérieur</label>
                        <select id="a_couleur">
                            <option value="nb">Noir &amp; Blanc</option>
                            <option value="couleur">Couleur</option>
                        </select>
                    </div>

                    <div class="group" style="margin-bottom:0;">
                        <label for="a_garde">Page de garde séparée</label>
                        <select id="a_garde">
                            <?php foreach ($gardesOptions as $codeG => $optG): ?>
                                <option value="<?= htmlspecialchars((string)$codeG) ?>">
                                    <?= htmlspecialchars((string)$optG['label']) ?>
                                    <?= $codeG !== 'aucune' ? ' (+' . number_format((float)$optG['prix'], 3) . ' DT)' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="sim-options-bar">
                    <label class="sim-checkbox-label">
                        <input type="checkbox" id="a_rv"> Recto-Verso (-10 % intérieur)
                    </label>
                </div>

                <div class="sim-recup-box" id="a_recap_fichier">
                    <div class="sim-recup-header">
                        <h3>Détails du fichier récupéré (Admin)</h3>
                        <span class="sim-recup-badge" id="a_recap_statut">En attente</span>
                    </div>
                    <div class="sim-recup-grid">
                        <div>
                            <span>Nom du fichier</span>
                            <strong id="a_recap_nom">Aucun fichier</strong>
                        </div>
                        <div>
                            <span>Format &amp; Taille</span>
                            <strong id="a_recap_meta">—</strong>
                        </div>
                        <div>
                            <span>Pages intérieures totales</span>
                            <strong id="a_recap_pages">20 p.</strong>
                        </div>
                        <div>
                            <span>Coût estimé</span>
                            <strong id="a_recap_cout">0.000 DT</strong>
                        </div>
                    </div>
                    <div id="a_apercu_zone" class="sim-apercu-zone" style="display:none;"></div>
                </div>
            </section>
        <?php endif; ?>

        <div class="filtres">
            <?php foreach ($libellesStatut as $code => $label): ?>
                <a href="?statut=<?= htmlspecialchars($code) ?>" class="<?= $filtreStatut === $code ? 'actif' : '' ?>">
                    <?= htmlspecialchars($label) ?>
                </a>
            <?php endforeach; ?>
            <a href="?statut=toutes" class="<?= $filtreStatut === 'toutes' ? 'actif' : '' ?>">Toutes</a>
        </div>

        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Demandeur</th>
                    <th>Format &amp; Options</th>
                    <th>Pages intérieures &amp; Page de garde</th>
                    <th>Devis &amp; Délai</th>
                    <th>Statut</th>
                    <th>Actions &amp; Documents</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($demandes)): ?>
                    <tr>
                        <td colspan="7">Aucune demande trouvée pour ce filtre.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($demandes as $d): ?>
                        <?php
                        $avecGarde = (int)($d['avec_page_garde'] ?? 0) === 1;
                        $modeGarde = (string)($d['mode_garde'] ?? 'aucune');
                        $labelGarde = $gardesOptions[$modeGarde]['label'] ?? ucfirst($modeGarde);
                        $fichierGardeNom = (string)($d['fichier_garde_nom_original'] ?? '');
                        $aFichierGarde = $avecGarde && !empty($d['fichier_garde_stocke']);

                        $nbPagesTotal = (int)($d['nb_pages'] ?? 1);
                        $pagesInterieures = isset($d['pages_interieures'])
                            ? (int)$d['pages_interieures']
                            : $nbPagesTotal;
                        $nbExemplaires = max(1, (int)($d['nb_exemplaires'] ?? 1));
                        $peutTelecharger = in_array($d['statut'], ['acceptee', 'imprimee'], true);
                        ?>
                        <tr>
                            <td><?= (int)$d['id'] ?><br><small><?= htmlspecialchars(date('d/m/Y H:i', strtotime((string)$d['date_creation']))) ?></small>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars((string)$d['demandeur_nom']) ?></strong><br>
                                <small><?= htmlspecialchars((string)$d['demandeur_email']) ?></small>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars((string)$d['type_nom']) ?></strong><br>
                                <?= $d['mode_couleur'] === 'couleur' ? 'Couleur' : 'Noir &amp; Blanc' ?>
                                — <?= (int)$d['recto_verso'] === 1 ? 'Recto-Verso' : 'Recto simple' ?>
                            </td>
                            <td>
                                <strong>Intérieur :</strong> <?= $pagesInterieures ?> p. &times; <?= $nbExemplaires ?> ex.<br>
                                <?php if ($avecGarde): ?>
                                    <strong>Page de garde :</strong> séparée<br>
                                    <small>Finition : <strong><?= htmlspecialchars($labelGarde) ?></strong></small>
                                    <?php if ($fichierGardeNom !== ''): ?>
                                        <br><small>Fichier : <?= htmlspecialchars($fichierGardeNom) ?></small>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <strong>Page de garde :</strong> non séparée
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?= number_format((float)$d['cout_estime'], 3) ?> DT</strong><br>
                                Délai : ~<?= htmlspecialchars((string)$d['delai_estime_heures']) ?> h
                            </td>
                            <td>
                                <span class="badge s-<?= htmlspecialchars((string)$d['statut']) ?>">
                                    <?= htmlspecialchars($libellesStatut[$d['statut']] ?? (string)$d['statut']) ?>
                                </span>
                                <?php if ($d['statut'] === 'refusee' && !empty($d['commentaire_imprimeur'])): ?>
                                    <br><small>Motif : <?= htmlspecialchars((string)$d['commentaire_imprimeur']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($d['statut'] === 'en_attente'): ?>
                                    <div style="margin-bottom: 8px;">
                                        <a href="<?= htmlspecialchars(urlApp('imprimeur/telecharger.php?id=' . (int)$d['id'] . '&type=document&mode=apercevoir')) ?>"
                                            target="_blank" rel="noopener" class="btn btn-dl" style="background:#0284c7;">
                                            Voir le document (<?= htmlspecialchars((string)$d['fichier_nom_original']) ?>)
                                        </a>
                                        <?php if ($aFichierGarde): ?>
                                            <br>
                                            <a href="<?= htmlspecialchars(urlApp('imprimeur/telecharger.php?id=' . (int)$d['id'] . '&type=garde&mode=apercevoir')) ?>"
                                                target="_blank" rel="noopener" class="btn btn-dl" style="background:#4f46e5;">
                                                Voir page de garde
                                                (<?= htmlspecialchars($fichierGardeNom !== '' ? $fichierGardeNom : 'fichier_garde') ?>)
                                            </a>
                                        <?php endif; ?>
                                    </div>

                                    <form method="POST" action="<?= htmlspecialchars(urlApp('imprimeur/action_demande.php')) ?>"
                                        class="inline-form">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
                                        <input type="hidden" name="demande_id" value="<?= (int)$d['id'] ?>">
                                        <button type="submit" name="action" value="accepter"
                                            class="btn btn-accept">Accepter</button>
                                    </form>

                                    <form method="POST" action="<?= htmlspecialchars(urlApp('imprimeur/action_demande.php')) ?>"
                                        class="refus-box">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
                                        <input type="hidden" name="demande_id" value="<?= (int)$d['id'] ?>">
                                        <input type="text" name="commentaire_imprimeur" placeholder="Motif du refus..." required>
                                        <button type="submit" name="action" value="refuser" class="btn btn-refuse">Refuser</button>
                                    </form>

                                <?php elseif ($peutTelecharger): ?>
                                    <a href="<?= htmlspecialchars(urlApp('imprimeur/telecharger.php?id=' . (int)$d['id'] . '&type=document')) ?>"
                                        class="btn btn-dl">
                                        Télécharger document (<?= htmlspecialchars((string)$d['fichier_nom_original']) ?>)
                                    </a>
                                    <?php if ($aFichierGarde): ?>
                                        <br>
                                        <a href="<?= htmlspecialchars(urlApp('imprimeur/telecharger.php?id=' . (int)$d['id'] . '&type=garde')) ?>"
                                            class="btn btn-dl" style="background:#4f46e5;">
                                            Télécharger page de garde
                                            (<?= htmlspecialchars($fichierGardeNom !== '' ? $fichierGardeNom : 'fichier_garde') ?>)
                                        </a>
                                    <?php endif; ?>

                                    <?php if ($d['statut'] === 'acceptee'): ?>
                                        <br>
                                        <form method="POST" action="<?= htmlspecialchars(urlApp('imprimeur/action_demande.php')) ?>"
                                            class="inline-form" data-confirm="Marquer cette demande comme imprimée ?">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
                                            <input type="hidden" name="demande_id" value="<?= (int)$d['id'] ?>">
                                            <button type="submit" name="action" value="marquer_imprimee" class="btn btn-done">
                                                Marquer impression terminée
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <small>Traitée</small>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </main>

    <?php if ($estAdmin): ?>
        <script>
            document.addEventListener("DOMContentLoaded", function() {
                const box = document.getElementById("admin-sim-recup");
                if (!box) return;

                const tarifs = JSON.parse(box.getAttribute("data-tarifs") || "[]");
                const gardes = JSON.parse(box.getAttribute("data-gardes") || "{}");

                const elFichier = document.getElementById("a_fichier");
                const elInfo = document.getElementById("a_fichier_info");
                const elBadge = document.getElementById("a_auto_badge");
                const elType = document.getElementById("a_type");
                const elPages = document.getElementById("a_pages");
                const elEx = document.getElementById("a_exemplaires");
                const elCouleur = document.getElementById("a_couleur");
                const elGarde = document.getElementById("a_garde");
                const elRv = document.getElementById("a_rv");

                const recapNom = document.getElementById("a_recap_nom");
                const recapMeta = document.getElementById("a_recap_meta");
                const recapStatut = document.getElementById("a_recap_statut");
                const recapPages = document.getElementById("a_recap_pages");
                const recapCout = document.getElementById("a_recap_cout");
                const apercuZone = document.getElementById("a_apercu_zone");

                let lastUrl = null;

                function compterPagesPdf(latinText) {
                    const matches = latinText.match(/\/Type\s*\/Page\b(?!s)/g);
                    if (matches && matches.length > 0) return matches.length;
                    const countMatch = latinText.match(/\/Type\s*\/Pages[\s\S]{0,600}?\/Count\s+(\d+)/);
                    if (countMatch && parseInt(countMatch[1], 10) > 0) return parseInt(countMatch[1], 10);
                    return null;
                }

                function majApercu(file) {
                    if (lastUrl) {
                        URL.revokeObjectURL(lastUrl);
                        lastUrl = null;
                    }
                    if (!file) {
                        if (recapNom) recapNom.textContent = "Aucun fichier";
                        if (recapMeta) recapMeta.textContent = "—";
                        if (recapStatut) recapStatut.textContent = "En attente";
                        if (apercuZone) {
                            apercuZone.style.display = "none";
                            apercuZone.innerHTML = "";
                        }
                        return;
                    }

                    const tailleMo = (file.size / (1024 * 1024)).toFixed(2);
                    const ext = (file.name.split(".").pop() || "").toUpperCase() || "FICHIER";
                    if (recapNom) recapNom.textContent = file.name;
                    if (recapMeta) recapMeta.textContent = ext + " · " + tailleMo + " Mo";
                    if (recapStatut) recapStatut.textContent = "Récupéré (Admin)";

                    const url = URL.createObjectURL(file);
                    lastUrl = url;
                    if (apercuZone) {
                        apercuZone.style.display = "block";
                        if (file.type.startsWith("image/")) {
                            apercuZone.innerHTML = '<img src="' + url + '" alt="Aperçu" class="sim-apercu-img">';
                        } else if (ext === "PDF" || file.type === "application/pdf") {
                            apercuZone.innerHTML = '<iframe src="' + url +
                                '" class="sim-apercu-pdf" title="Aperçu PDF"></iframe>';
                        } else {
                            apercuZone.innerHTML = '<p class="sim-apercu-note">Aperçu non intégré pour ' + ext +
                                ' — fichier récupéré : <strong>' + file.name + '</strong>.</p>';
                        }
                    }
                }

                if (elFichier) {
                    elFichier.addEventListener("change", function() {
                        const file = elFichier.files && elFichier.files[0];
                        majApercu(file || null);
                        if (!file) {
                            if (elInfo) elInfo.textContent =
                                "Aucun fichier chargé — estimation basée sur les paramètres saisis.";
                            if (elBadge) elBadge.textContent = "";
                            calculer();
                            return;
                        }

                        const tailleMo = (file.size / (1024 * 1024)).toFixed(2);
                        const ext = (file.name.split(".").pop() || "").toLowerCase();

                        if (ext === "pdf" || file.type === "application/pdf") {
                            const reader = new FileReader();
                            reader.onload = function(e) {
                                const bytes = new Uint8Array(e.target.result);
                                let latin = "";
                                for (let i = 0; i < bytes.length; i += 0x8000) {
                                    latin += String.fromCharCode.apply(null, bytes.subarray(i, i + 0x8000));
                                }
                                const nb = compterPagesPdf(latin);
                                if (nb && nb > 0 && elPages) {
                                    elPages.value = String(nb);
                                    if (elBadge) elBadge.textContent = "(auto : " + nb + " p.)";
                                    if (elInfo) elInfo.textContent = file.name + " (" + tailleMo +
                                        " Mo) — " + nb + " page(s) détectée(s).";
                                } else {
                                    if (elBadge) elBadge.textContent = "(à saisir)";
                                    if (elInfo) elInfo.textContent = file.name + " (" + tailleMo +
                                        " Mo) — saisissez le nombre de pages.";
                                }
                                calculer();
                            };
                            reader.readAsArrayBuffer(file);
                        } else if (["jpg", "jpeg", "png"].includes(ext) || file.type.startsWith("image/")) {
                            if (elPages) elPages.value = "1";
                            if (elBadge) elBadge.textContent = "(1 p.)";
                            if (elInfo) elInfo.textContent = file.name + " (" + tailleMo + " Mo) — 1 page.";
                            calculer();
                        } else {
                            if (elBadge) elBadge.textContent = "(à saisir)";
                            if (elInfo) elInfo.textContent = file.name + " (" + tailleMo +
                                " Mo) — saisissez le nombre de pages.";
                            calculer();
                        }
                    });
                }

                function calculer() {
                    if (!Array.isArray(tarifs) || tarifs.length === 0 || !elType) return;
                    const t = tarifs.find(item => String(item.code) === String(elType.value)) || tarifs[0];
                    if (!t) return;

                    const pages = Math.max(1, parseInt(elPages ? elPages.value : "1", 10) || 1);
                    const ex = Math.max(1, parseInt(elEx ? elEx.value : "1", 10) || 1);
                    let prixPage = (elCouleur && elCouleur.value === "couleur") ?
                        parseFloat(t.prix_couleur_page) :
                        parseFloat(t.prix_nb_page);
                    if (elRv && elRv.checked) prixPage *= 0.9;

                    const codeGarde = elGarde ? String(elGarde.value) : "aucune";
                    const infoGarde = gardes[codeGarde] || {
                        prix: 0
                    };
                    const pagesGarde = (codeGarde !== "aucune") ? ex : 0;

                    const totalPages = pages * ex;
                    const cout = (totalPages * (isNaN(prixPage) ? 0 : prixPage)) +
                        (pagesGarde * (parseFloat(infoGarde.prix) || 0)) +
                        ((parseFloat(t.frais_finition) || 0) * ex);

                    if (recapPages) recapPages.textContent = totalPages + " p.";
                    if (recapCout) recapCout.textContent = cout.toFixed(3) + " DT";
                }

                [elType, elPages, elEx, elCouleur, elGarde, elRv].forEach(el => {
                    if (el) {
                        el.addEventListener("change", calculer);
                        el.addEventListener("input", calculer);
                    }
                });

                calculer();
            });
        </script>
    <?php endif; ?>

    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
</body>

</html>